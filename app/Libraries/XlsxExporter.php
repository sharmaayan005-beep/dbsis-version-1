<?php

namespace App\Libraries;

class XlsxExporter
{
    public static function safeString($value): string
    {
        $str = (string)($value ?? '');
        $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $str) ?? $str;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    public static function columnLetter(int $index): string
    {
        $col = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $col = chr(65 + $mod) . $col;
            $index = intdiv($index - 1, 26);
        }
        return $col;
    }

    public static function sanitizeSheetName(string $name, array &$used): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\:\[\]]/', ' ', $name) ?? 'Sheet';
        $clean = trim($clean, " \t\n\r\0\x0B'");
        if ($clean === '') {
            $clean = 'Sheet';
        }
        $base = mb_substr($clean, 0, 31);
        $cand = $base;
        $n = 2;
        while (isset($used[strtolower($cand)])) {
            $suffix = ' ' . $n++;
            $cand = mb_substr($base, 0, 31 - strlen($suffix)) . $suffix;
        }
        $used[strtolower($cand)] = true;
        return $cand;
    }

    /**
     * Build worksheet XML into a temporary stream (avoids holding large DOM/XML strings twice in RAM).
     *
     * @return resource
     */
    public static function buildWorksheetXmlStream(array $headers, array $rows)
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'dbsis_ws_');
        $xw = new \XMLWriter();
        if ($tempFile !== false && $xw->openUri($tempFile)) {
            $xw->startDocument('1.0', 'UTF-8', 'yes');
            $xw->startElement('worksheet');
            $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $xw->startElement('sheetData');

            $rowNum = 1;
            $xw->startElement('row');
            $xw->writeAttribute('r', (string)$rowNum);
            foreach (array_values($headers) as $cIdx => $h) {
                $ref = self::columnLetter($cIdx + 1) . $rowNum;
                $xw->startElement('c');
                $xw->writeAttribute('r', $ref);
                $xw->writeAttribute('t', 'inlineStr');
                $xw->writeAttribute('s', '1');
                $xw->startElement('is');
                $xw->writeElement('t', self::safeString($h));
                $xw->endElement();
                $xw->endElement();
            }
            $xw->endElement();

            $flushCount = 0;
            foreach ($rows as $row) {
                $rowNum++;
                $xw->startElement('row');
                $xw->writeAttribute('r', (string)$rowNum);
                foreach (array_values($row) as $cIdx => $val) {
                    $ref = self::columnLetter($cIdx + 1) . $rowNum;
                    $xw->startElement('c');
                    $xw->writeAttribute('r', $ref);
                    if (is_int($val) || is_float($val)) {
                        $xw->writeAttribute('s', '0');
                        $xw->writeElement('v', (string)$val);
                    } else {
                        $xw->writeAttribute('t', 'inlineStr');
                        $xw->writeAttribute('s', '0');
                        $xw->startElement('is');
                        $xw->writeElement('t', self::safeString($val));
                        $xw->endElement();
                    }
                    $xw->endElement();
                }
                $xw->endElement();
                if ((++$flushCount % 250) === 0) {
                    $xw->flush();
                }
            }

            $xw->endElement();
            $xw->endElement();
            $xw->endDocument();
            $xw->flush();
            unset($xw);

            $stream = fopen('php://temp', 'w+b');
            $src = fopen($tempFile, 'rb');
            if ($src !== false) {
                stream_copy_to_stream($src, $stream);
                fclose($src);
            }
            @unlink($tempFile);
            rewind($stream);
            return $stream;
        }

        if ($tempFile !== false) {
            @unlink($tempFile);
        }
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, self::buildWorksheetXml($headers, $rows));
        rewind($stream);
        return $stream;
    }

    public static function buildWorksheetXml(array $headers, array $rows): string
    {
        $xw = new \XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');
        $xw->startElement('worksheet');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->startElement('sheetData');

        $rowNum = 1;
        $xw->startElement('row');
        $xw->writeAttribute('r', (string)$rowNum);
        foreach (array_values($headers) as $cIdx => $h) {
            $ref = self::columnLetter($cIdx + 1) . $rowNum;
            $xw->startElement('c');
            $xw->writeAttribute('r', $ref);
            $xw->writeAttribute('t', 'inlineStr');
            $xw->writeAttribute('s', '1');
            $xw->startElement('is');
            $xw->writeElement('t', self::safeString($h));
            $xw->endElement();
            $xw->endElement();
        }
        $xw->endElement();

        foreach ($rows as $row) {
            $rowNum++;
            $xw->startElement('row');
            $xw->writeAttribute('r', (string)$rowNum);
            foreach (array_values($row) as $cIdx => $val) {
                $ref = self::columnLetter($cIdx + 1) . $rowNum;
                $xw->startElement('c');
                $xw->writeAttribute('r', $ref);
                if (is_int($val) || is_float($val)) {
                    $xw->writeAttribute('s', '0');
                    $xw->writeElement('v', (string)$val);
                } else {
                    $xw->writeAttribute('t', 'inlineStr');
                    $xw->writeAttribute('s', '0');
                    $xw->startElement('is');
                    $xw->writeElement('t', self::safeString($val));
                    $xw->endElement();
                }
                $xw->endElement();
            }
            $xw->endElement();
        }

        $xw->endElement();
        $xw->endElement();
        $xw->endDocument();
        return $xw->outputMemory();
    }

    public static function packZip(array $files): string
    {
        $zipStream = fopen('php://temp', 'w+b');
        $centralDir = '';
        $offset = 0;

        $dosTime = ((int)date('H') << 11) | ((int)date('i') << 5) | intdiv((int)date('s'), 2);
        $dosDate = (((max(1980, (int)date('Y')) - 1980) << 9) | ((int)date('n') << 5) | (int)date('j'));

        foreach ($files as $name => $contentOrStream) {
            if (is_resource($contentOrStream)) {
                rewind($contentOrStream);
                $content = stream_get_contents($contentOrStream) ?: '';
                fclose($contentOrStream);
            } else {
                $content = (string)$contentOrStream;
            }
            $nameBytes = str_replace('\\', '/', (string)$name);
            $uncompSize = strlen($content);
            $crc = (int)hexdec(hash('crc32b', $content));
            $compressed = gzdeflate($content, 6);
            unset($content);
            $method = ($compressed !== false) ? 8 : 0;
            $payload = ($compressed !== false) ? $compressed : '';
            $compSize = strlen($payload);
            $nameLen = strlen($nameBytes);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compSize,
                $uncompSize,
                $nameLen,
                0
            );
            fwrite($zipStream, $localHeader);
            fwrite($zipStream, $nameBytes);
            fwrite($zipStream, $payload);
            unset($payload, $compressed);

            $cdEntry = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compSize,
                $uncompSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            );
            $centralDir .= $cdEntry . $nameBytes;
            $offset += strlen($localHeader) + $nameLen + $compSize;
        }

        $cdSize = strlen($centralDir);
        $count = count($files);
        $eocd = pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, $cdSize, $offset, 0);
        fwrite($zipStream, $centralDir);
        fwrite($zipStream, $eocd);
        rewind($zipStream);
        $bin = stream_get_contents($zipStream) ?: '';
        fclose($zipStream);
        return $bin;
    }

    /**
     * @param array<int, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}> $sheets
     */
    public static function generateWorkbookBinary(array $sheets): string
    {
        if (!$sheets) {
            $sheets = [['title' => 'Sheet1', 'headers' => ['No Data'], 'rows' => []]];
        }

        $usedNames = [];
        $preparedSheets = [];
        foreach ($sheets as $i => $s) {
            $preparedSheets[] = [
                'id'     => $i + 1,
                'title'  => self::sanitizeSheetName((string)($s['title'] ?? ('Sheet' . ($i + 1))), $usedNames),
                'stream' => self::buildWorksheetXmlStream($s['headers'] ?? [], $s['rows'] ?? []),
            ];
        }

        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        foreach ($preparedSheets as $ps) {
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $ps['id'] . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $ct .= '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>';
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        foreach ($preparedSheets as $ps) {
            $rId = 'rIdSheet' . $ps['id'];
            $escapedTitle = htmlspecialchars($ps['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $wb .= '<sheet name="' . $escapedTitle . '" sheetId="' . $ps['id'] . '" r:id="' . $rId . '"/>';
            $wbRels .= '<Relationship Id="' . $rId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $ps['id'] . '.xml"/>';
        }
        $wb .= '</sheets></workbook>';
        $wbRels .= '</Relationships>';

        $zipFiles = [
            '[Content_Types].xml' => $ct,
            '_rels/.rels' => $rootRels,
            'xl/workbook.xml' => $wb,
            'xl/_rels/workbook.xml.rels' => $wbRels,
            'xl/styles.xml' => $styles,
        ];
        foreach ($preparedSheets as $ps) {
            $zipFiles['xl/worksheets/sheet' . $ps['id'] . '.xml'] = $ps['stream'];
        }

        return self::packZip($zipFiles);
    }
}
