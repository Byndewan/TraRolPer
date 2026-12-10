<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire', function (BookingService $bookings) {
    $this->info($bookings->expireOverdue() . ' booking ditandai kedaluwarsa.');
})->purpose('Tandai booking Pending yang melewati batas waktu bayar sebagai Expired dan lepas kursinya');

Artisan::command('bookings:remind {--days=3}', function (BookingService $bookings) {
    $this->info($bookings->sendReminders((int) $this->option('days')) . ' pengingat tur dikirim.');
    $this->info($bookings->sendBalanceReminders((int) $this->option('days')) . ' pengingat pelunasan DP dikirim.');
})->purpose('Kirim email pengingat tur H-n dan pengingat pelunasan DP');

// Jalankan `php artisan schedule:work` (development) atau cron `* * * * * php artisan schedule:run` (server)
Schedule::command('bookings:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('bookings:remind')->dailyAt('08:00')->withoutOverlapping();

Artisan::command('images:optimize {--dir=uploads : Folder di dalam public/} {--max-width=2000} {--dry-run : Hanya hitung penghematan tanpa mengubah file}', function () {
    $dir = public_path(trim((string) $this->option('dir'), '/'));
    if (!is_dir($dir)) {
        $this->error('Folder tidak ditemukan: ' . $dir);

        return 1;
    }

    $max = max(320, (int) $this->option('max-width'));
    $dry = (bool) $this->option('dry-run');
    $files = collect(\Illuminate\Support\Facades\File::allFiles($dir))
        ->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true));

    $before = $after = $changed = 0;
    $bar = $this->output->createProgressBar($files->count());
    foreach ($files as $file) {
        $result = \App\Support\ImageOptimizer::optimize($file->getPathname(), $max, $max, $dry);
        if ($result) {
            $before += $result['before'];
            $after += $result['after'];
            $changed += $result['changed'] ? 1 : 0;
        }
        $bar->advance();
    }
    $bar->finish();
    $this->newLine(2);

    $mb = fn ($b) => number_format($b / 1048576, 1, ',', '.') . ' MB';
    $this->info(($dry ? '[dry-run] ' : '') . $changed . ' dari ' . $files->count() . ' gambar ' . ($dry ? 'akan' : 'sudah') . ' dioptimasi: '
        . $mb($before) . ' -> ' . $mb($after) . ' (hemat ' . $mb($before - $after) . ').');
})->purpose('Perkecil & kompres ulang gambar yang sudah ada di public/uploads');
