<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Http\Requests\IncomeRequest;
use App\Modules\Finance\Models\Income;
use App\Modules\Finance\Models\IncomeCategory;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public function __construct(protected TenantContext $context) {}

    public function index(Request $request): View
    {
        $query = Income::query()->with('category')
            ->when($request->integer('category'), fn ($q, $id) => $q->where('income_category_id', $id));

        return view('finance.incomes.index', [
            'incomes'    => $query->latest('received_at')->paginate(15)->withQueryString(),
            'total'      => (clone $query)->sum('amount'),
            'categories' => $this->categories(),
        ]);
    }

    public function create(): View
    {
        return view('finance.incomes.create', [
            'income'     => new Income(['received_at' => now(), 'method' => 'cash']),
            'categories' => $this->categories(),
        ]);
    }

    public function store(IncomeRequest $request): RedirectResponse
    {
        Income::create($request->validated() + ['currency' => $this->context->get()?->currency ?? 'BDT']);

        return redirect()->route('finance.incomes.index')->with('status', 'Income recorded.');
    }

    public function edit(Income $income): View
    {
        return view('finance.incomes.edit', ['income' => $income, 'categories' => $this->categories()]);
    }

    public function update(IncomeRequest $request, Income $income): RedirectResponse
    {
        $income->update($request->validated());

        return redirect()->route('finance.incomes.index')->with('status', 'Income updated.');
    }

    public function destroy(Income $income): RedirectResponse
    {
        $income->delete();

        return redirect()->route('finance.incomes.index')->with('status', 'Income removed.');
    }

    protected function categories()
    {
        return IncomeCategory::where('is_active', true)->orderBy('sort_order')->get();
    }
}
