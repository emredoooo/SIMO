<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\WaLog;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function buildWaMeUrl(string $phone, string $message): string
    {
        $normalized = $this->normalizePhone($phone);

        return 'https://wa.me/'.$normalized.'?text='.rawurlencode($message);
    }

    public function getBotStatus(): array
    {
        try {
            $res = Http::timeout(3)
                ->withHeaders(['X-API-Key' => config('services.wa_bot.api_key')])
                ->get(rtrim((string) config('services.wa_bot.url'), '/').'/status');

            if ($res->successful()) {
                return $res->json();
            }
        } catch (\Throwable $e) {
            // Bot tidak terjangkau — kembalikan status offline agar UI tetap jalan dengan fallback wa.me
        }

        return ['connected' => false, 'mode' => 'offline', 'qr' => null, 'phone' => null];
    }

    public function sendImmediate(
        string $recipientType,
        ?int $recipientId,
        string $phone,
        string $messageType,
        string $message
    ): WaLog {
        $log = WaLog::create([
            'recipient_type' => $recipientType,
            'recipient_id' => $recipientId,
            'phone' => $phone,
            'message_type' => $messageType,
            'message' => $message,
            'status' => 'queued',
        ]);

        try {
            $res = Http::timeout((int) config('services.wa_bot.timeout', 10))
                ->withHeaders(['X-API-Key' => config('services.wa_bot.api_key')])
                ->post(rtrim((string) config('services.wa_bot.url'), '/').'/send', [
                    'phone' => $this->normalizePhone($phone),
                    'message' => $message,
                ]);

            if ($res->successful()) {
                $log->update(['status' => 'sent', 'sent_at' => now()]);
            } else {
                $log->update(['status' => 'failed', 'error_message' => $res->body()]);
            }
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
        }

        return $log;
    }

    public function buildInvoiceMessage(Order $order): string
    {
        $order->loadMissing(['warehouse', 'customer', 'items', 'prescription']);
        $optikName = strtoupper((string) Setting::getValue('optik_name', 'ALFA OPTIK'));
        $cabang = strtoupper($order->warehouse->name ?? 'CABANG');
        $rx = $order->prescription;

        $lines = [
            "*{$optikName} — {$cabang}*",
            "Nota: *#{$order->invoice_no}*",
            "Pelanggan: {$order->customer->name}",
            '',
            '*Rincian Pesanan:*',
        ];
        foreach ($order->items as $item) {
            $lines[] = "- {$item->item_name} (Rp ".number_format($item->deal_price, 0, ',', '.').')';
        }
        if ($rx) {
            $lines[] = '';
            $lines[] = "*Resep:* OD ({$rx->od_sph}/{$rx->od_cyl} x{$rx->od_axis}) | OS ({$rx->os_sph}/{$rx->os_cyl} x{$rx->os_axis}) | PD {$rx->pd}";
        }
        if ($order->discount_amount > 0) {
            $lines[] = 'Potongan: -Rp '.number_format($order->discount_amount, 0, ',', '.');
        }
        $lines[] = '';
        $lines[] = '*Total Deal:* Rp '.number_format($order->total_deal, 0, ',', '.');
        $lines[] = '*Sudah Bayar:* Rp '.number_format($order->paid_amount, 0, ',', '.');
        $lines[] = '*Sisa Tagihan:* Rp '.number_format($order->remainingBalance(), 0, ',', '.');
        $lines[] = '';
        $lines[] = 'Terima kasih telah mempercayakan kesehatan mata Anda di '.Setting::getValue('optik_name', 'Alfa Optik').'. Kami kabari otomatis saat kacamata siap diambil!';

        return implode("\n", $lines);
    }

    public function buildReadyMessage(Order $order): string
    {
        $order->loadMissing(['warehouse', 'customer']);
        $optik = Setting::getValue('optik_name', 'Alfa Optik');
        $sisa = $order->remainingBalance();
        $sisaText = $sisa > 0
            ? 'Sisa pelunasan: *Rp '.number_format($sisa, 0, ',', '.').'*.'
            : 'Status pembayaran: *LUNAS*.';

        return "Halo *{$order->customer->name}*, kacamata Anda (*#{$order->invoice_no}*) di *{$optik} {$order->warehouse->name}* sudah *SELESAI & SIAP DIAMBIL*. {$sisaText} Ditunggu kedatangannya ya!";
    }

    public function buildSalesCommissionMessage(Order $order): string
    {
        $order->loadMissing(['warehouse', 'customer', 'freelanceSales']);
        $sales = $order->freelanceSales;
        $optik = Setting::getValue('optik_name', 'Alfa Optik');
        $deal = number_format($order->total_deal, 0, ',', '.');
        $komisi = number_format($order->sales_commission_amount, 0, ',', '.');

        return "Halo *{$sales->name}*! Pelanggan a/n *{$order->customer->name}* telah *LUNAS* Rp {$deal} di {$optik} {$order->warehouse->name} (#{$order->invoice_no}). Komisi Anda *Rp {$komisi}* masuk rekap tutup buku akhir bulan. Terima kasih!";
    }

    public function buildSixMonthReminderMessage(Customer $customer): string
    {
        $optik = Setting::getValue('optik_name', 'Alfa Optik');

        return "Halo *{$customer->name}*, sudah 6 bulan sejak pemeriksaan mata terakhir Anda di *{$optik}*. Yuk sempatkan periksa mata rutin gratis/cek kenyamanan kacamata Anda agar penglihatan tetap optimal. Sampai jumpa di cabang terdekat!";
    }

    public function sendBulkReminders(iterable $customers): int
    {
        $messages = [];
        $logs = [];

        foreach ($customers as $customer) {
            $text = $this->buildSixMonthReminderMessage($customer);
            $messages[] = [
                'phone' => $this->normalizePhone($customer->phone),
                'message' => $text,
            ];
            $logs[] = WaLog::create([
                'recipient_type' => 'customer',
                'recipient_id' => $customer->id,
                'phone' => $customer->phone,
                'message_type' => 'reminder_6m',
                'message' => $text,
                'status' => 'queued',
            ]);
            $customer->update(['last_reminded_at' => now()]);
        }

        if (empty($messages)) {
            return 0;
        }

        try {
            $res = Http::timeout(15)
                ->withHeaders(['X-API-Key' => config('services.wa_bot.api_key')])
                ->post(rtrim((string) config('services.wa_bot.url'), '/').'/send-bulk', [
                    'items' => $messages,
                ]);

            $status = $res->successful() ? 'sent' : 'failed';
            foreach ($logs as $log) {
                $log->update([
                    'status' => $status,
                    'sent_at' => $status === 'sent' ? now() : null,
                    'error_message' => $status === 'failed' ? $res->body() : null,
                ]);
            }
        } catch (\Throwable $e) {
            foreach ($logs as $log) {
                $log->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            }
        }

        return count($messages);
    }
}
