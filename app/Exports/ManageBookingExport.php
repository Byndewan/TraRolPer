<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Export daftar Pemesanan sesuai filter yang sedang aktif di admin. */
class ManageBookingExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(protected Collection $rows)
    {
    }

    public function collection()
    {
        return $this->rows->map(fn ($b) => [
            $b->invoice_no,
            $b->created_at?->format('Y-m-d H:i'),
            $b->user->name ?? '-',
            $b->user->email ?? '-',
            $b->user->phone ?? '-',
            $b->package->name ?? '-',
            $b->tour->tour_start_date ?? '-',
            $b->tour->tour_end_date ?? '-',
            (int) ($b->adult_count ?: $b->total_person),
            (int) $b->child_count,
            (float) $b->subtotal ?: (float) $b->paid_amount,
            (float) $b->discount_amount,
            $b->voucher->code ?? '',
            (float) $b->paid_amount,
            $b->paymentMethodLabel(),
            $b->statusLabel(),
            $b->paid_at?->format('Y-m-d H:i') ?? '',
        ]);
    }

    public function headings(): array
    {
        return [
            'No Faktur', 'Tanggal Pesan', 'Nama Pemesan', 'Email', 'Telepon', 'Paket',
            'Tanggal Berangkat', 'Tanggal Selesai', 'Dewasa', 'Anak', 'Subtotal', 'Diskon',
            'Voucher', 'Total Bayar', 'Metode', 'Status', 'Dibayar Pada',
        ];
    }
}
