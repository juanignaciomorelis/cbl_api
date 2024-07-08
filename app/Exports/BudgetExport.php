<?php 

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
//use Maatwebsite\Excel\Concerns\WithHeadings;

class BudgetExport implements FromCollection
{
    protected $data;

    public function __construct($data)
    {
        dd($data);
        $this->data = $data;
    }

    public function collection()
    {
        return collect($this->data);
    }  
}