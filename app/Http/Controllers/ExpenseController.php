<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $expenses = Expense::query()->with(['warehouse', 'creator'])->latest('expense_date')->paginate(25);
        $warehouses = Warehouse::query()->get();
        $totalThisMonth = (int) Expense::query()
            ->whereYear('expense_date', now()->year)
            ->whereMonth('expense_date', now()->month)
            ->sum('amount');

        return view('expenses.index', compact('expenses', 'warehouses', 'totalThisMonth'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'category' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'integer', 'min:100'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        Expense::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('success', 'Pengeluaran dihapus.');
    }
}
