<?php

namespace App\Http\Controllers;

use App\Models\FreelanceSales;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrderService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->string('status', 'all')->toString();
        $search = trim($request->string('q', '')->toString());
        $warehouseId = $user->isOwner() ? $request->integer('warehouse_id') : (int) $user->warehouse_id;

        $orders = Order::query()
            ->with(['warehouse', 'customer', 'freelanceSales', 'examiner', 'facetWorker', 'items'])
            ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($status !== 'all', fn ($q) => $q->where('order_status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => Order::query()->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))->count(),
            'facet_process' => Order::query()->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))->where('order_status', 'facet_process')->count(),
            'ready' => Order::query()->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))->where('order_status', 'ready')->count(),
            'lab_order' => Order::query()->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))->where('order_status', 'lab_order')->count(),
        ];

        $salesList = FreelanceSales::query()->where('is_active', true)->orderBy('name')->get();
        $staffList = User::query()->where('is_active', true)->orderBy('name')->get();

        return view('orders.index', compact('orders', 'status', 'search', 'counts', 'salesList', 'staffList'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $defaultWarehouseId = $user->warehouse_id ?? $warehouses->firstWhere('type', 'branch')?->id;

        $frames = Product::query()->where('category', 'frame')->where('is_active', true)->orderBy('name')->get();
        $lenses = Product::query()->whereIn('category', ['lens_stock', 'lens_order'])->where('is_active', true)->orderBy('name')->get();
        $others = Product::query()->whereIn('category', ['softlens', 'liquid', 'accessory'])->where('is_active', true)->orderBy('name')->get();
        $staffList = User::query()->where('is_active', true)->orderBy('name')->get();
        $salesList = FreelanceSales::query()->where('is_active', true)->orderBy('name')->get();
        $examFee = (int) Setting::getValue('commission_exam', 5000);
        $facetFee = (int) Setting::getValue('commission_facet', 5000);

        return view('orders.create', compact(
            'warehouses', 'defaultWarehouseId', 'frames', 'lenses', 'others',
            'staffList', 'salesList', 'examFee', 'facetFee'
        ));
    }

    public function store(Request $request, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:300'],
            'freelance_sales_id' => ['nullable', 'exists:freelance_sales,id'],
            'examiner_id' => ['nullable', 'exists:users,id'],
            'facet_worker_id' => ['nullable', 'exists:users,id'],
            'order_status' => ['required', 'in:lab_order,facet_process,ready,completed'],
            'payment_scheme' => ['required', 'in:full,dp,installment_special'],
            'payment_method' => ['required', 'in:cash,qris,transfer'],
            'paid_amount' => ['required', 'integer', 'min:0'],
            'discount_type' => ['required', 'in:none,percent,nominal_rp,package'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'estimated_ready_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.item_name' => ['nullable', 'string', 'max:150'],
            'items.*.item_category' => ['nullable', 'string', 'max:30'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.patokan_price' => ['nullable', 'integer', 'min:0'],
            'items.*.deal_price' => ['required', 'integer', 'min:0'],
            'has_prescription' => ['nullable', 'boolean'],
            'od_sph' => ['nullable', 'string', 'max:16'],
            'od_cyl' => ['nullable', 'string', 'max:16'],
            'od_axis' => ['nullable', 'string', 'max:16'],
            'od_add' => ['nullable', 'string', 'max:16'],
            'os_sph' => ['nullable', 'string', 'max:16'],
            'os_cyl' => ['nullable', 'string', 'max:16'],
            'os_axis' => ['nullable', 'string', 'max:16'],
            'os_add' => ['nullable', 'string', 'max:16'],
            'pd' => ['nullable', 'string', 'max:24'],
            'prisma' => ['nullable', 'string', 'max:32'],
            'send_wa' => ['nullable', 'boolean'],
        ]);

        $validated['has_prescription'] = $request->boolean('has_prescription', true);
        $validated['send_wa'] = $request->boolean('send_wa', true);

        $order = $orderService->createOrder($validated);

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Transaksi #{$order->invoice_no} berhasil disimpan!");
    }

    public function show(Order $order, WhatsAppService $whatsapp): View
    {
        $order->load(['warehouse', 'customer', 'cashier', 'examiner', 'facetWorker', 'freelanceSales', 'items', 'prescription', 'payments.receiver']);
        $salesList = FreelanceSales::query()->where('is_active', true)->orderBy('name')->get();
        $waInvoiceUrl = $whatsapp->buildWaMeUrl($order->customer->phone, $whatsapp->buildInvoiceMessage($order));
        $waReadyUrl = $whatsapp->buildWaMeUrl($order->customer->phone, $whatsapp->buildReadyMessage($order));

        return view('orders.show', compact('order', 'salesList', 'waInvoiceUrl', 'waReadyUrl'));
    }

    public function updateStatus(Request $request, Order $order, WhatsAppService $whatsapp): RedirectResponse
    {
        $data = $request->validate([
            'order_status' => ['required', 'in:lab_order,facet_process,ready,completed,cancelled'],
            'notify_wa' => ['nullable', 'boolean'],
        ]);

        $order->update([
            'order_status' => $data['order_status'],
            'completed_at' => $data['order_status'] === 'completed' ? now() : $order->completed_at,
        ]);

        if ($data['order_status'] === 'ready' && $request->boolean('notify_wa', true)) {
            $whatsapp->sendImmediate(
                'customer',
                $order->customer_id,
                $order->customer->phone,
                'ready',
                $whatsapp->buildReadyMessage($order)
            );
        }

        return back()->with('success', "Status nota #{$order->invoice_no} diperbarui.");
    }

    public function addPayment(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1000'],
            'method' => ['required', 'in:cash,qris,transfer'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $orderService->addPayment($order, (int) $data['amount'], $data['method'], $data['note'] ?? null);

        return back()->with('success', "Pembayaran nota #{$order->invoice_no} berhasil dicatat.");
    }

    public function reassignSales(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $data = $request->validate([
            'freelance_sales_id' => ['nullable', 'exists:freelance_sales,id'],
            'reason' => ['required', 'string', 'max:250'],
        ]);

        $orderService->reassignSales(
            $order,
            ! empty($data['freelance_sales_id']) ? (int) $data['freelance_sales_id'] : null,
            $data['reason']
        );

        return back()->with('success', "Sales nota #{$order->invoice_no} diperbarui & tercatat di Audit Log.");
    }
}
