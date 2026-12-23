<?php

namespace App\Console\Commands;

use App\Models\RestockNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalog:notify-restocked')]
#[Description('Kirim email notifikasi restock untuk produk yang stoknya sudah tersedia kembali')]
class NotifyRestockedProductsCommand extends Command
{
    public function handle(): int
    {
        $dispatched = RestockNotification::dispatchAvailableAlerts();

        $this->info("Berhasil mengirim {$dispatched} notifikasi email restock.");

        return self::SUCCESS;
    }
}
