<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\FreelanceSales;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private StockService $stock,
        private AuditService $audit,
        private WhatsAppService $whatsapp
    ) {}

    public function createOrder(array $data): Order
    {
        $order = DB::transaction(function () use ($data) {
            $customer = Customer::updateOrCreate(
                ['phone' => trim($data['customer_phone'])],
                [
                    'name' => $data['customer_name'],
                    'age' => $data['customer_age'] ?? null,
                    'address' => $data['customer_address'] ?? null,
                    'last_transaction_at' => now(),
                ]
            );

            $subtotalPatokan = 0;
            $subtotalDeal = 0;
            $totalHpp = 0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $qty = max(1, (int) ($row['quantity'] ?? 1));
                $product = ! empty($row['product_id']) ? Product::find($row['product_id']) : null;
                $hpp = $product ? (int) $product->hpp_price : (int) ($row['hpp_price'] ?? 0);
                $patokan = $product ? (int) $product->patokan_price : (int) ($row['patokan_price'] ?? 0);
                $deal = (int) $row['deal_price'];

                $subtotalPatokan += $patokan * $qty;
                $subtotalDeal += $deal * $qty;
                $totalHpp += $hpp * $qty;

                $preparedItems[] = [
                    'product' => $product,
                    'item_name' => $product?->name ?? ($row['item_name'] ?? 'Item Custom'),
                    'item_category' => $product?->category ?? ($row['item_category'] ?? 'frame'),
                    'quantity' => $qty,
                    'hpp_price' => $hpp,
                    'patokan_price' => $patokan,
                    'deal_price' => $deal,
                    'nego_surplus' => ($deal - $patokan) * $qty,
                ];
            }

            $discountType = $data['discount_type'] ?? 'none';
            $discountInput = max(0, (int) ($data['discount_amount'] ?? 0));
            $discountAmount = $discountType === 'percent'
                ? (int) round($subtotalDeal * min(100, $discountInput) / 100)
                : ($discountType === 'none' ? 0 : $discountInput);

            $totalDeal = max(0, $subtotalDeal - $discountAmount);
            $negoSurplus = $totalDeal - $subtotalPatokan;
            $paidNow = min($totalDeal, max(0, (int) ($data['paid_amount'] ?? 0)));

            $paymentStatus = $paidNow >= $totalDeal && $totalDeal > 0
                ? 'paid'
                : ($paidNow > 0 ? 'partial' : 'unpaid');

            $salesId = ! empty($data['freelance_sales_id']) ? (int) $data['freelance_sales_id'] : null;
            $salesPct = (float) Setting::getValue('commission_sales_pct', 10);
            if ($salesId) {
                $salesObj = FreelanceSales::find($salesId);
                if ($salesObj) {
                    $salesPct = (float) $salesObj->commission_pct;
                }
            }
            $salesCommission = $salesId ? (int) round($totalDeal * $salesPct / 100) : 0;

            $examCommission = ! empty($data['examiner_id'])
                ? (int) Setting::getValue('commission_exam', 5000)
                : 0;
            $facetCommission = ! empty($data['facet_worker_id'])
                ? (int) Setting::getValue('commission_facet', 5000)
                : 0;

            $invoiceNo = 'AO-'.now()->format('ym').'-'.str_pad((string) (Order::max('id') + 1), 3, '0', STR_PAD_LEFT);

            $order = Order::create([
                'invoice_no' => $invoiceNo,
                'warehouse_id' => (int) $data['warehouse_id'],
                'customer_id' => $customer->id,
                'cashier_id' => auth()->id(),
                'examiner_id' => ! empty($data['examiner_id']) ? (int) $data['examiner_id'] : null,
                'facet_worker_id' => ! empty($data['facet_worker_id']) ? (int) $data['facet_worker_id'] : null,
                'freelance_sales_id' => $salesId,
                'order_status' => $data['order_status'] ?? 'facet_process',
                'payment_scheme' => $data['payment_scheme'] ?? 'dp',
                'payment_status' => $paymentStatus,
                'subtotal_patokan' => $subtotalPatokan,
                'subtotal_deal' => $subtotalDeal,
                'discount_type' => $discountType,
                'discount_amount' => $discountAmount,
                'total_deal' => $totalDeal,
                'total_hpp' => $totalHpp,
                'nego_surplus' => $negoSurplus,
                'paid_amount' => $paidNow,
                'sales_commission_amount' => $salesCommission,
                'exam_commission_amount' => $examCommission,
                'facet_commission_amount' => $facetCommission,
                'estimated_ready_date' => $data['estimated_ready_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_at' => $paymentStatus === 'paid' ? now() : null,
            ]);

            foreach ($preparedItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']?->id,
                    'item_name' => $item['item_name'],
                    'item_category' => $item['item_category'],
                    'quantity' => $item['quantity'],
                    'hpp_price' => $item['hpp_price'],
                    'patokan_price' => $item['patokan_price'],
                    'deal_price' => $item['deal_price'],
                    'nego_surplus' => $item['nego_surplus'],
                ]);

                if ($item['product'] && $item['product']->category !== 'lens_order') {
                    $this->stock->adjustStock(
                        $order->warehouse_id,
                        $item['product']->id,
                        -$item['quantity'],
                        'out_sale',
                        auth()->id(),
                        "Penjualan #{$order->invoice_no}"
                    );
                }
            }

            if (! empty($data['has_prescription'])) {
                Prescription::create([
                    'order_id' => $order->id,
                    'customer_id' => $customer->id,
                    'od_sph' => $data['od_sph'] ?? null,
                    'od_cyl' => $data['od_cyl'] ?? null,
                    'od_axis' => $data['od_axis'] ?? null,
                    'od_add' => $data['od_add'] ?? null,
                    'os_sph' => $data['os_sph'] ?? null,
                    'os_cyl' => $data['os_cyl'] ?? null,
                    'os_axis' => $data['os_axis'] ?? null,
                    'os_add' => $data['os_add'] ?? null,
                    'pd' => $data['pd'] ?? null,
                    'prisma' => $data['prisma'] ?? null,
                    'notes' => $data['rx_notes'] ?? null,
                ]);
            }

            if ($paidNow > 0) {
                OrderPayment::create([
                    'order_id' => $order->id,
                    'received_by' => auth()->id(),
                    'method' => $data['payment_method'] ?? 'cash',
                    'amount' => $paidNow,
                    'note' => $paymentStatus === 'paid' ? 'Pelunasan Awal' : 'DP / Angsuran Awal',
                    'paid_at' => now(),
                ]);
            }

            return $order;
        });

        // Kirim Nota WA otomatis ke pelanggan & notif sales jika langsung lunas
        if (! empty($data['send_wa'])) {
            $this->whatsapp->sendImmediate(
                'customer',
                $order->customer_id,
                $order->customer->phone,
                'invoice',
                $this->whatsapp->buildInvoiceMessage($order)
            );
        }

        $this->notifySalesIfPaid($order);

        return $order;
    }

    public function addPayment(Order $order, int $amount, string $method, ?string $note = null): Order
    {
        DB::transaction(function () use ($order, $amount, $method, $note) {
            OrderPayment::create([
                'order_id' => $order->id,
                'received_by' => auth()->id(),
                'method' => $method,
                'amount' => $amount,
                'note' => $note ?? 'Pembayaran / Pelunasan',
                'paid_at' => now(),
            ]);

            $newPaid = min($order->total_deal, $order->paid_amount + $amount);
            $isPaid = $newPaid >= $order->total_deal;

            $order->update([
                'paid_amount' => $newPaid,
                'payment_status' => $isPaid ? 'paid' : 'partial',
                'paid_at' => $isPaid ? now() : $order->paid_at,
            ]);
        });

        $order->refresh();
        $this->notifySalesIfPaid($order);

        return $order;
    }

    public function reassignSales(Order $order, ?int $newSalesId, string $reason): Order
    {
        $oldSalesId = $order->freelance_sales_id;
        $sales = $newSalesId ? FreelanceSales::find($newSalesId) : null;
        $pct = $sales ? (float) $sales->commission_pct : 0;
        $newCommission = $sales ? (int) round($order->total_deal * $pct / 100) : 0;

        $order->update([
            'freelance_sales_id' => $newSalesId,
            'sales_commission_amount' => $newCommission,
            'sales_notified_wa' => false,
        ]);

        $this->audit->log(
            'reassign_sales',
            'Order',
            $order->id,
            "Nota #{$order->invoice_no} diubah salesnya: ".($sales?->name ?? 'Tanpa Sales')." ({$reason})",
            ['freelance_sales_id' => $oldSalesId],
            ['freelance_sales_id' => $newSalesId, 'sales_commission_amount' => $newCommission]
        );

        $order->refresh();
        $this->notifySalesIfPaid($order);

        return $order;
    }

    public function notifySalesIfPaid(Order $order): void
    {
        if (
            $order->payment_status === 'paid' &&
            $order->freelance_sales_id &&
            ! $order->sales_notified_wa
        ) {
            $order->loadMissing('freelanceSales');
            if ($order->freelanceSales) {
                $this->whatsapp->sendImmediate(
                    'freelance_sales',
                    $order->freelance_sales_id,
                    $order->freelanceSales->phone,
                    'sales_commission',
                    $this->whatsapp->buildSalesCommissionMessage($order)
                );
                $order->update(['sales_notified_wa' => true]);
            }
        }
    }
}
