<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /** RefreshDatabase ikut menghapus VIEW laporan (02_view.sql) sebelum migrate:fresh. */
    protected $dropViews = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Pengaman: tes tidak pernah menyentuh basis data aplikasi.
        $db = config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with((string) $db, '_test')) {
            throw new \RuntimeException("Tes harus memakai basis data *_test, bukan [{$db}].");
        }

        // Koneksi laporan (pv_report → VIEW) diarahkan ke koneksi tes yang sama agar ikut transaksi RefreshDatabase.
        $this->app['db']->extend('mysql_report', fn () => $this->app['db']->connection(config('database.default')));

        // Arsip periode dibuat otomatis saat periode ditutup (P11): tes tidak menulis ke disk asli.
        Storage::fake('arsip');
        Storage::fake('ekspor');

        // Tes tidak bergantung pada hasil `npm run build`.
        $this->withoutVite();
    }
}
