<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(Request $request, WhatsAppService $whatsapp): View
    {
        $user = $request->user();
        $period = $request->string('period', 'month')->toString();
        $warehouseId = $user->isOwner()
            ? $request->integer('warehouse_id')
            : (int) $user->warehouse_id;

        [$startDate, $endDate, $periodLabel] = $this->resolvePeriod($period);

        $ordersQuery = Order::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('order_status', '!=', 'cancelled')
            ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $orders = (clone $ordersQuery)->get();
        $omzet = (int) $orders->sum('total_deal');
        $totalHpp = (int) $orders->sum('total_hpp');
        $salesCommission = (int) $orders->where('payment_status', 'paid')->sum('sales_commission_amount');
        $staffCommission = (int) $orders->sum('exam_commission_amount') + (int) $orders->sum('facet_commission_amount');
        $negoSurplus = (int) $orders->sum('nego_surplus');
        $orderCount = $orders->count();
        $paidCount = $orders->where('payment_status', 'paid')->count();

        $cashIn = (int) OrderPayment::query()
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->when($warehouseId > 0, fn ($q) => $q->whereHas('order', fn ($oq) => $oq->where('warehouse_id', $warehouseId)))
            ->sum('amount');

        $expensesTotal = (int) Expense::query()
            ->whereBetween('expense_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->sum('amount');

        $brokenLensLoss = (int) StockMovement::query()
            ->where('type', 'broken_lens')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($warehouseId > 0, fn ($q) => $q->where('from_warehouse_id', $warehouseId))
            ->sum('loss_amount');

        $netProfit = $omzet - $totalHpp - $expensesTotal - $salesCommission - $staffCommission - $brokenLensLoss;

        $receivables = (int) Order::query()
            ->where('payment_status', '!=', 'paid')
            ->where('order_status', '!=', 'cancelled')
            ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->sum(DB::raw('total_deal - paid_amount'));

        $branches = Warehouse::query()->where('type', 'branch')->get()->map(function (Warehouse $w) use ($startDate, $endDate) {
            $bOrders = Order::query()
                ->where('warehouse_id', $w->id)
                ->where('order_status', '!=', 'cancelled')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->get();
            $bOmzet = (int) $bOrders->sum('total_deal');
            $target = max(1, (int) $w->monthly_target);

            return [
                'id' => $w->id,
                'name' => $w->name,
                'omzet' => $bOmzet,
                'target' => $target,
                'pct' => min(100, (int) round($bOmzet / $target * 100)),
                'nego_surplus' => (int) $bOrders->sum('nego_surplus'),
            ];
        });

        $lowStockCount = WarehouseStock::query()
            ->join('products', 'products.id', '=', 'warehouse_stocks.product_id')
            ->whereColumn('warehouse_stocks.quantity', '<=', 'products.min_stock')
            ->where('products.category', '!=', 'lens_order')
            ->count();

        $dueReminderCount = Customer::query()
            ->whereNotNull('last_transaction_at')
            ->where('last_transaction_at', '<=', now()->subMonths(6))
            ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', now()->subMonths(6)))
            ->count();

        $recentOrders = Order::query()
            ->with(['warehouse', 'customer', 'freelanceSales', 'examiner', 'facetWorker'])
            ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest()
            ->limit(6)
            ->get();

        $recentAudits = AuditLog::query()->with('user')->latest()->limit(4)->get();
        $warehouses = Warehouse::query()->get();
        $botStatus = $whatsapp->getBotStatus();

        // 6-month trend data
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $mStart = $m->copy()->startOfMonth();
            $mEnd = $m->copy()->endOfMonth();
            $mOrders = Order::query()
                ->whereBetween('created_at', [$mStart, $mEnd])
                ->where('order_status', '!=', 'cancelled')
                ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))
                ->get();
            $mOmzet = (int) $mOrders->sum('total_deal');
            $mHpp = (int) $mOrders->sum('total_hpp');
            $mKom = (int) $mOrders->sum('sales_commission_amount') + (int) $mOrders->sum('exam_commission_amount') + (int) $mOrders->sum('facet_commission_amount');
            $trend[] = [
                'label' => $m->translatedFormat('M'),
                'omzet' => $mOmzet,
                'profit' => max(0, $mOmzet - $mHpp - $mKom),
            ];
        }

        return view('dashboard.index', compact(
            'user', 'period', 'periodLabel', 'warehouseId', 'warehouses',
            'omzet', 'totalHpp', 'salesCommission', 'staffCommission', 'negoSurplus',
            'orderCount', 'paidCount', 'cashIn', 'expensesTotal', 'brokenLensLoss',
            'netProfit', 'receivables', 'branches', 'lowStockCount', 'dueReminderCount',
            'recentOrders', 'recentAudits', 'botStatus', 'trend'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $warehouseId = $user->isOwner() ? $request->integer('warehouse_id') : (int) $user->warehouse_id;
        [$startDate, $endDate] = $this->resolvePeriod($request->string('period', 'month')->toString());

        $orders = Order::query()
            ->with(['warehouse', 'customer', 'freelanceSales'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($warehouseId > 0, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest()
            ->get();

        $filename = 'laporan-simo-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($orders, $user) {
            $out = fopen('php://output', 'w');
            $headers = ['Nota', 'Tanggal', 'Cabang', 'Pelanggan', 'No WA', 'Sales', 'Total Deal', 'Sudah Bayar', 'Status Bayar', 'Status Order', 'Komisi Sales'];
            if ($user->isOwner()) {
                $headers[] = 'HPP';
                $headers[] = 'Selisih Nego';
            }
            fputcsv($out, $headers);

            foreach ($orders as $o) {
                $row = [
                    $o->invoice_no,
                    $o->created_at?->format('Y-m-d H:i'),
                    $o->warehouse?->name,
                    $o->customer?->name,
                    $o->customer?->phone,
                    $o->freelanceSales?->name ?? 'Datang Sendiri',
                    $o->total_deal,
                    $o->paid_amount,
                    $o->payment_status,
                    $o->order_status,
                    $o->sales_commission_amount,
                ];
                if ($user->isOwner()) {
                    $row[] = $o->total_hpp;
                    $row[] = $o->nego_surplus;
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function resolvePeriod(string $period): array
    {
        return match ($period) {
            'today' => [Carbon::today()->startOfDay(), Carbon::today()->endOfDay(), 'Hari Ini'],
            'week' => [now()->startOfWeek(), now()->endOfWeek(), 'Minggu Ini'],
            'year' => [now()->startOfYear(), now()->endOfYear(), 'Tahun '.now()->year],
            default => [now()->startOfMonth(), now()->endOfMonth(), now()->translatedFormat('F Y')],
        };
    }
}
