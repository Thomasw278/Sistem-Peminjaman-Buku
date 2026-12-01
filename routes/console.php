<?php

use App\Services\PeminjamanService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('peminjaman:sinkron', function (PeminjamanService $service) {
    $jumlah = $service->tandaiYangTidakDikembalikan();
    $this->info("{$jumlah} peminjaman ditandai tidak dikembalikan.");
})->purpose('Tandai peminjaman yang lewat batas sebagai tidak dikembalikan');

Schedule::command('peminjaman:sinkron')->dailyAt('00:10');
