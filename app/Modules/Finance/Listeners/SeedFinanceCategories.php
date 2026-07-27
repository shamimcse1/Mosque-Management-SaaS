<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Models\IncomeCategory;
use App\Modules\Tenancy\Events\TenantProvisioned;
use App\Modules\Tenancy\Support\TenantContext;

/**
 * Seeds default income & expense categories into a freshly-provisioned tenant.
 */
class SeedFinanceCategories
{
    public function __construct(protected TenantContext $context) {}

    public function handle(TenantProvisioned $event): void
    {
        $this->context->runAs($event->tenant, function () {
            foreach (array_values(config('finance.default_income_categories', [])) as $i => $name) {
                IncomeCategory::firstOrCreate(['name' => $name], ['sort_order' => $i + 1]);
            }

            foreach (array_values(config('finance.default_expense_categories', [])) as $i => $name) {
                ExpenseCategory::firstOrCreate(['name' => $name], ['sort_order' => $i + 1]);
            }
        });
    }
}
