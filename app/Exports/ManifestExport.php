<?php

namespace App\Exports;

use App\Models\Booking;
use App\Models\Tour;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** Manifest peserta satu keberangkatan: satu baris per peserta. */
class ManifestExport implements FromCollection, WithHeadings, ShouldAutoSize, WithTitle
{
    /** @param Collection<int, Booking> $bookings */
    public function __construct(private Tour $tour, private Collection $bookings)
    {
    }

    public function collection(): Collection
    {
        $rows = collect();
        $no = 1;

        foreach ($this->bookings as $b) {
            $people = $b->participants->count()
                ? $b->participants
                : collect([(object) ['name' => $b->user->name ?? '-', 'id_number' => null, 'type' => 'adult']]);

            foreach ($people as $p) {
                $rows->push([
                    $no++,
                    $p->name,
                    $p->type === 'child' ? 'Anak' : 'Dewasa',
                    $p->id_number ?: '-',
                    $b->invoice_no,
                    $b->user->name ?? '-',
                    $b->user->phone ?? '-',
                    $b->user->email ?? '-',
                    $b->statusLabel(),
                    (int) round($b->balance()),
                ]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['No', 'Nama Peserta', 'Kategori', 'NIK / Paspor', 'Invoice', 'Pemesan', 'Telepon', 'Email', 'Status', 'Sisa Tagihan'];
    }

    public function title(): string
    {
        return mb_substr('Manifest ' . $this->tour->tour_start_date, 0, 31);
    }
}
