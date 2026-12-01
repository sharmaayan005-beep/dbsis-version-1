<?php

declare(strict_types=1);

use App\Controllers\ExaminationController;
use App\Libraries\FeeService;
use App\Libraries\XlsxExporter;
use App\Models\LibraryIssueModel;
use PHPUnit\Framework\TestCase;

final class ErpDomainTest extends TestCase
{
    public function testSplitCourseFeeAcrossSemestersSumsExactly(): void
    {
        $parts = FeeService::splitCourseFeeAcrossSemesters(100000.00, 6);
        $this->assertCount(6, $parts);
        $this->assertSame(100000.00, round(array_sum($parts), 2));

        $paiseParts = FeeService::splitCourseFeeAcrossSemesters(1000.50, 3);
        $this->assertCount(3, $paiseParts);
        $this->assertSame(1000.50, round(array_sum($paiseParts), 2));
    }

    public function testFeeNetBalanceAndStatusCalculations(): void
    {
        $net = FeeService::calculateNetAmount(15000.0, 1000.0, 250.0);
        $this->assertSame(14250.00, $net);
        $this->assertSame(4250.00, FeeService::calculateBalance($net, 10000.0));
        $this->assertSame('Pending', FeeService::resolveInvoiceStatus($net, 0.0));
        $this->assertSame('Partial', FeeService::resolveInvoiceStatus($net, 5000.0));
        $this->assertSame('Paid', FeeService::resolveInvoiceStatus($net, 14250.0));
        $this->assertSame('Waived', FeeService::resolveInvoiceStatus($net, 0.0, 'Waived'));
    }

    public function testExaminationGradeComputation(): void
    {
        $this->assertSame(['AB', 'Absent'], ExaminationController::computeGrade(0.0, 100, 40, true));
        $this->assertSame(['F', 'Fail'], ExaminationController::computeGrade(39.5, 100, 40, false));
        $this->assertSame(['D', 'Pass'], ExaminationController::computeGrade(40.0, 100, 40, false));
        $this->assertSame(['A+', 'Pass'], ExaminationController::computeGrade(95.0, 100, 40, false));
    }

    public function testLibraryOverdueFineCalculation(): void
    {
        $onTime = LibraryIssueModel::calculateOverdueFine('2026-12-01', '2026-12-01');
        $this->assertSame(['days_late' => 0, 'fine_amount' => 0.0], $onTime);

        $late = LibraryIssueModel::calculateOverdueFine('2026-11-25', '2026-12-01');
        $this->assertSame(['days_late' => 6, 'fine_amount' => 30.0], $late);
    }

    public function testXlsxExporterSanitizationAndWorkbookBinary(): void
    {
        $this->assertSame("'=SUM(A1:A2)", XlsxExporter::safeString('=SUM(A1:A2)'));
        $this->assertSame("'+cmd", XlsxExporter::safeString('+cmd'));
        $this->assertSame('Normal Text', XlsxExporter::safeString('Normal Text'));

        $used = [];
        $s1 = XlsxExporter::sanitizeSheetName('Sem 1: [BCA/2026] Very Long Sheet Title Exceeding Limit', $used);
        $this->assertLessThanOrEqual(31, mb_strlen($s1));

        $bin = XlsxExporter::generateWorkbookBinary([
            ['title' => 'Summary', 'headers' => ['Admission No', 'Amount'], 'rows' => [['DBSIS-001', 12500.5]]],
        ]);
        $this->assertStringStartsWith("PK\x03\x04", $bin);
        $this->assertGreaterThan(200, strlen($bin));
    }
}
