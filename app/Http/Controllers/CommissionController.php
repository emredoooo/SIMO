<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CommissionPayout;
use App\Models\FreelanceSales;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->string('month', now()->format('Y-m'))->toString();
        $tab = $request->string('tab', 'sales')->toString();

        [$year, $mon] = explode('-', $month);

        $salesList = FreelanceSales::query()->where('is_active', true)->get()->map(function (FreelanceSales $s) use ($year, $mon, $month) {
            $paidOrders = Order::query()
                ->where('freelance_sales_id', $s->id)
                ->where('payment_status', 'paid')
                ->whereYear('paid_at', $year)
                ->whereMonth('paid_at', $mon)
                ->get();

            $payout = CommissionPayout::query()
                ->where('recipient_type', 'freelance_sales')
                ->where('recipient_id', $s->id)
                ->where('period_month', $month)
                ->first();

            return [
                'model' => $s,
                'paid_count' => $paidOrders->count(),
                'omzet' => (int) $paidOrders->sum('total_deal'),
                'commission' => (int) $paidOrders->sum('sales_commission_amount'),
                'payout' => $payout,
            ];
        });

        $staffList = User::query()->with('warehouse')->whereIn('role', ['kepala_toko', 'staff'])->where('is_active', true)->get()->map(function (User $u) use ($year, $mon, $month) {
            $examOrders = Order::query()
                ->where('examiner_id', $u->id)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $mon)
                ->where('order_status', '!=', 'cancelled');

            $facetOrders = Order::query()
                ->where('facet_worker_id', $u->id)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $mon)
                ->where('order_status', '!=', 'cancelled');

            $penalties = (int) StockMovement::query()
                ->where('type', 'broken_lens')
                ->where('responsible_user_id', $u->id)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $mon)
                ->sum('penalty_amount');

            $examTotal = (int) $examOrders->sum('exam_commission_amount');
            $facetTotal = (int) $facetOrders->sum('facet_commission_amount');

            $payout = CommissionPayout::query()
                ->where('recipient_type', 'staff')
                ->where('recipient_id', $u->id)
                ->where('period_month', $month)
                ->first();

            return [
                'model' => $u,
                'exam_count' => (clone $examOrders)->count(),
                'facet_count' => (clone $facetOrders)->count(),
                'commission_total' => $examTotal + $facetTotal,
                'penalties' => $penalties,
                'payout' => $payout,
            ];
        });

        $totalSalesCommission = $salesList->sum('commission');
        $totalSalesOmzet = $salesList->sum('omzet');
        $totalStaffCommission = $staffList->sum('commission_total');

        $salesAudits = AuditLog::query()
            ->with('user')
            ->where('action', 'reassign_sales')
            ->latest()
            ->limit(10)
            ->get();

        return view('commissions.index', compact(
            'month', 'tab', 'salesList', 'staffList',
            'totalSalesCommission', 'totalSalesOmzet', 'totalStaffCommission', 'salesAudits'
        ));
    }

    public function storeSales(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        FreelanceSales::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account' => $data['bank_account'] ?? null,
            'commission_pct' => $data['commission_pct'] ?? 10,
        ]);

        return back()->with('success', "Sales freelance {$data['name']} berhasil didaftarkan.");
    }

    public function payout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient_type' => ['required', 'in:freelance_sales,staff'],
            'recipient_id' => ['required', 'integer'],
            'period_month' => ['required', 'string', 'size:7'],
            'gross_amount' => ['required', 'integer', 'min:0'],
            'bonus_amount' => ['nullable', 'integer', 'min:0'],
            'deduction_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $bonus = (int) ($data['bonus_amount'] ?? 0);
        $deduction = (int) ($data['deduction_amount'] ?? 0);
        $net = max(0, (int) $data['gross_amount'] + $bonus - $deduction);

        CommissionPayout::updateOrCreate(
            [
                'recipient_type' => $data['recipient_type'],
                'recipient_id' => $data['recipient_id'],
                'period_month' => $data['period_month'],
            ],
            [
                'gross_amount' => $data['gross_amount'],
                'bonus_amount' => $bonus,
                'deduction_amount' => $deduction,
                'net_paid' => $net,
                'paid_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
                'paid_at' => now(),
            ]
        );

        return back()->with('success', 'Pencairan tutup buku berhasil dicatat.');
    }
}
