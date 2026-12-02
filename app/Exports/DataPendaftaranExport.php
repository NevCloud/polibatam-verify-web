<?php

namespace App\Exports;

use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Satu lembar Excel dari baris DataPendaftaranQuery::semua() / kolomEkspor() (FR-64 ekspor, FR-65 lembar Data arsip).
 * NIK sudah tersamar; tanpa rekening & berkas (BR-67).
 *
 * @implements WithMapping<array<string, string>>
 */
class DataPendaftaranExport implements FromGenerator, WithHeadings, WithMapping, WithTitle
{
    /** @param  list<string>  $kolom */
    public function __construct(private Generator $baris, private array $kolom, private string $judul = 'Data pendaftaran') {}

    public function generator(): Generator
    {
        return $this->baris;
    }

    /** @return list<string> */
    public function headings(): array
    {
        return $this->kolom;
    }

    /** @return list<mixed> */
    public function map($baris): array
    {
        return array_values($baris);
    }

    public function title(): string
    {
        return $this->judul;
    }
}
