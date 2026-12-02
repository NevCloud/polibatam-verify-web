<?php

namespace App\Listeners;

use App\Events\PeriodeDitutup;
use App\Jobs\BuatArsipPeriode;

/** FR-25(c), FR-65: setelah periode ditutup (Draf dibatalkan, commit) → arsip dibuat di latar belakang. */
class BuatArsipSaatPeriodeDitutup
{
    public function handle(PeriodeDitutup $event): void
    {
        BuatArsipPeriode::dispatch($event->periode->id);
    }
}
