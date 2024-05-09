<?php 

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;

class CsvImport implements ToCollection, WithCustomCsvSettings
{
    public function collection(Collection $rows){
        return $rows;
    }

    public function getCsvSettings(): array
    {
        return [
            //'input_encoding' => 'ISO-8859-1',
            'delimiter' => ","
        ];
    }

}