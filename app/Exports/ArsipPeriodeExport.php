<?php

namespace App\Exports;

use Generator;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

/** FR-65, BR-69: arsip periode = lembar "Data pendaftaran" + lembar "Ringkasan" (A-61: .xlsx saja). */
class ArsipPeriodeExport implements Export, WithMultipleSheets
{
    /**
     * @param  list<string>  $kolom
     * @param  list<list<string|int>>  $ringkasan
     */
    public function __construct(private Generator $baris, private array $kolom, private array $ringkasan) {}

    /** @return list<object> */
    public function sheets(): array
    {
        $ringkasan = $this->ringkasan;

        return [
            new DataPendaftaranExport($this->baris, $this->kolom),
            new class($ringkasan) implements FromArray, WithTitle
            {
                /** @param  list<list<string|int>>  $isi */
                public function __construct(private array $isi) {}

                /** @return list<list<string|int>> */
                public function array(): array
                {
                    return $this->isi;
                }

                public function title(): string
                {
                    return 'Ringkasan';
                }
            },
        ];
    }
}
