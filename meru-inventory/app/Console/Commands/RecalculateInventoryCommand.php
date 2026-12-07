<?php

namespace App\Console\Commands;

use App\Services\CalcService;
use Illuminate\Console\Command;

class RecalculateInventoryCommand extends Command
{
    protected $signature = 'inventory:recalculate {bulan : Bulan format YYYY-MM}';

    protected $description = 'Hitung ulang Safety Stock dan Reorder Point untuk bulan tertentu';

    public function handle(): int
    {
        $bulan = (string) $this->argument('bulan');

        try {
            $count = CalcService::recalculate($bulan);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Perhitungan SS & ROP selesai untuk {$count} bahan kritis pada bulan {$bulan}.");

        return self::SUCCESS;
    }
}
