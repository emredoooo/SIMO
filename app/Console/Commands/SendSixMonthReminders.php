<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class SendSixMonthReminders extends Command
{
    protected $signature = 'simo:send-reminders';

    protected $description = 'Kirim pengingat kontrol mata otomatis 6 bulan setelah transaksi terakhir via Baileys WA Bot';

    public function handle(WhatsAppService $whatsapp): int
    {
        $cutoff = now()->subMonths(6);

        $customers = Customer::query()
            ->whereNotNull('last_transaction_at')
            ->where('last_transaction_at', '<=', $cutoff)
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('last_reminded_at')
                    ->orWhere('last_reminded_at', '<=', $cutoff);
            })
            ->limit(30)
            ->get();

        if ($customers->isEmpty()) {
            $this->info('Tidak ada pelanggan yang jatuh tempo pengingat 6 bulan hari ini.');

            return self::SUCCESS;
        }

        $count = $whatsapp->sendBulkReminders($customers);
        $this->info("Berhasil mengantrikan {$count} pengingat kontrol 6 bulan ke Bot WA.");

        return self::SUCCESS;
    }
}
