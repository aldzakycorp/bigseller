<?php

namespace App\Console\Commands;

use App\Services\OrderCalculator;
use Illuminate\Console\Command;

class OrdersRecalculate extends Command
{
    protected $signature   = 'orders:recalculate';
    protected $description = 'Hitung ulang seluruh kolom R–AB (model, size, HPP, omset) untuk semua baris pesanan';

    public function __construct(private readonly OrderCalculator $calculator)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Menghitung ulang seluruh pesanan...');

        $this->calculator->recalculate();

        $this->info('✔ Kalkulasi selesai.');

        return Command::SUCCESS;
    }
}
