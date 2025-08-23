<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class MembersImport implements ToCollection
{
    public $rows;

    public function collection(Collection $collection)
    {
        $this->rows = $collection->toArray();
    }
}
