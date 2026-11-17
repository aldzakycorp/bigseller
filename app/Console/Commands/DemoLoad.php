<?php

namespace App\Console\Commands;

use App\Services\DemoDataService;
use Illuminate\Console\Command;

class DemoLoad extends Command
{
    protected $signature   = 'demo:load';
    protected $description = 'Muat data demo: HPP default + 12 pesanan contoh + data iklan sample';

    public function __construct(private readonly DemoDataService $demo)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Memuat data demo...');

        $this->demo->load();

        $this->info('✔ Data demo berhasil dimuat.');
        $this->line('  - HPP default tersedia');
        $this->line('  - 12 baris pesanan contoh (termasuk cancelled, missing HPP, multi-order)');
        $this->line('  - 4 baris iklan sample (Collection & Clothes)');
        $this->line('  - Semua kalkulasi sudah dihitung ulang');

        return Command::SUCCESS;
    }
}
