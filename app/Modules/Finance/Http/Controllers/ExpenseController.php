<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Http\Requests\ExpenseRequest;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(Request $request): View
    {
        $query = Expense::query()->with('category')
            ->when($request->integer('category'), fn ($q, $id) => $q->where('expense_category_id', $id));

        return view('finance.expenses.index', [
            'expenses'   => $query->latest('spent_at')->paginate(15)->withQueryString(),
            'total'      => (clone $query)->sum('amount'),
            'categories' => $this->categories(),
        ]);
    }

    public function create(): View
    {
        return view('finance.expenses.create', [
            'expense'    => new Expense(['spent_at' => now(), 'method' => 'cash']),
            'categories' => $this->categories(),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        Expense::create($request->validated() + ['currency' => $this->context->get()?->currency ?? 'BDT']);

        return redirect()->route('finance.expenses.index')->with('status', 'Expense recorded.');
    }

    public function edit(Expense $expense): View
    {
        return view('finance.expenses.edit', ['expense' => $expense, 'categories' => $this->categories()]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return redirect()->route('finance.expenses.index')->with('status', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('finance.expenses.index')->with('status', 'Expense removed.');
    }

    protected function categories()
    {
        return ExpenseCategory::where('is_active', true)->orderBy('sort_order')->get();
    }
}
