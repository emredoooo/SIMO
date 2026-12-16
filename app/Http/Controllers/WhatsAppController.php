<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\WaLog;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsAppController extends Controller
{
    public function index(WhatsAppService $whatsapp): View
    {
        $botStatus = $whatsapp->getBotStatus();
        $cutoff = now()->subMonths(6);

        $dueCustomers = Customer::query()
            ->whereNotNull('last_transaction_at')
            ->where('last_transaction_at', '<=', $cutoff)
            ->orderBy('last_transaction_at')
            ->get()
            ->map(function (Customer $c) use ($whatsapp) {
                $msg = $whatsapp->buildSixMonthReminderMessage($c);

                return [
                    'customer' => $c,
                    'fallback_url' => $whatsapp->buildWaMeUrl($c->phone, $msg),
                    'already_reminded' => $c->last_reminded_at && $c->last_reminded_at->gt(now()->subMonths(6)),
                ];
            });

        $logs = WaLog::query()->latest()->limit(20)->get();
        $sampleOrder = Order::query()->with(['warehouse', 'customer', 'items', 'prescription', 'freelanceSales'])->latest()->first();

        return view('whatsapp.index', compact('botStatus', 'dueCustomers', 'logs', 'sampleOrder'));
    }

    public function sendReminders(WhatsAppService $whatsapp): RedirectResponse
    {
        $cutoff = now()->subMonths(6);
        $customers = Customer::query()
            ->whereNotNull('last_transaction_at')
            ->where('last_transaction_at', '<=', $cutoff)
            ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', $cutoff))
            ->limit(25)
            ->get();

        $count = $whatsapp->sendBulkReminders($customers);

        return back()->with('success', "{$count} pengingat kontrol 6 bulan dimasukkan ke antrian anti-ban Baileys.");
    }

    public function sendOrderMessage(Request $request, Order $order, WhatsAppService $whatsapp): RedirectResponse
    {
        $type = $request->string('type', 'invoice')->toString();
        $message = $type === 'ready'
            ? $whatsapp->buildReadyMessage($order)
            : $whatsapp->buildInvoiceMessage($order);

        $log = $whatsapp->sendImmediate('customer', $order->customer_id, $order->customer->phone, $type, $message);

        $msg = $log->status === 'sent'
            ? 'Pesan WhatsApp berhasil dikirim via Bot Baileys.'
            : 'Bot WA sedang offline/gagal. Gunakan tombol Fallback wa.me untuk kirim manual.';

        return back()->with($log->status === 'sent' ? 'success' : 'warning', $msg);
    }
}
