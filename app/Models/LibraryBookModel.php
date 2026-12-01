<?php

namespace App\Models;

use CodeIgniter\Model;

class LibraryBookModel extends Model
{
    protected $table         = 'tbl_library_books';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'accession_code', 'isbn', 'title', 'author', 'publisher',
        'category', 'shelf_location', 'total_copies', 'available_copies', 'status',
    ];

    protected $validationRules = [
        'accession_code' => 'required|max_length[40]',
        'title'          => 'required|max_length[200]',
        'author'         => 'required|max_length[150]',
        'category'       => 'required|max_length[80]',
        'total_copies'   => 'required|is_natural_no_zero|less_than_equal_to[5000]',
        'status'         => 'in_list[Active,Archived]',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function searchCatalog(string $q = '', string $category = '', string $statusFilter = 'Active', string $availability = 'all', int $limit = 100): array
    {
        $builder = $this->db->table('tbl_library_books b')
            ->select('b.*, COALESCE(ic.active_loans, 0) AS active_loans')
            ->join("(SELECT book_id, COUNT(*) AS active_loans FROM tbl_library_issues WHERE status = 'Issued' GROUP BY book_id) ic", 'ic.book_id = b.id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('b.accession_code', $q)
                ->orLike('b.isbn', $q)
                ->orLike('b.title', $q)
                ->orLike('b.author', $q)
                ->orLike('b.publisher', $q)
                ->groupEnd();
        }
        if ($category !== '') {
            $builder->where('b.category', $category);
        }
        if ($statusFilter !== 'all') {
            $builder->where('b.status', $statusFilter);
        }
        if ($availability === 'available') {
            $builder->where('b.available_copies >', 0);
        } elseif ($availability === 'out') {
            $builder->where('b.available_copies', 0);
        }

        return $builder->orderBy('b.id', 'DESC')->limit($limit)->get()->getResultArray();
    }
}
