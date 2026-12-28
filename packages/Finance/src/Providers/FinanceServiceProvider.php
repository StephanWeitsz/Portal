<?php

namespace Packages\Finance\Providers;

use Packages\Properties\Models\Property;
use Packages\Finance\Services\Billing\BillingAccountSync;
use Packages\Core\Support\AbstractModuleServiceProvider;
use Packages\Finance\Console\Commands\BillingApplyInterestCommand;
use Packages\Finance\Console\Commands\BillingApplyPenaltiesCommand;
use Packages\Finance\Console\Commands\BillingCreateSpecialLevyCommand;
use Packages\Finance\Console\Commands\BillingGenerateStatementsCommand;
use Packages\Finance\Console\Commands\BillingRunMonthlyCommand;
use Packages\Finance\Console\Commands\BillingSummaryCommand;
use Packages\Finance\Console\Commands\BillingSyncAccountsCommand;
use Packages\Finance\Console\Commands\ImportFinanceLedger;
use Packages\Finance\Contracts\FinanceServiceContract;
use Packages\Finance\Services\FinanceService;
use Packages\Finance\Services\Payments\ManualPaymentGateway;
use Packages\Finance\Services\Payments\PaymentGateway;

class FinanceServiceProvider extends AbstractModuleServiceProvider
{
    protected string $moduleName = 'Finance';

    protected string $modulePath = __DIR__.'/..';

    public function register(): void
    {
        $this->app->bind(FinanceServiceContract::class, FinanceService::class);
        $this->app->bind(PaymentGateway::class, ManualPaymentGateway::class);
    }

    public function boot(): void
    {
        parent::boot();

        Property::saved(fn (Property $property) => app(BillingAccountSync::class)->onActivation($property));

        if ($this->app->runningInConsole()) {
            $this->commands([
                BillingApplyInterestCommand::class,
                BillingApplyPenaltiesCommand::class,
                BillingCreateSpecialLevyCommand::class,
                BillingGenerateStatementsCommand::class,
                BillingRunMonthlyCommand::class,
                BillingSummaryCommand::class,
                BillingSyncAccountsCommand::class,
                ImportFinanceLedger::class,
            ]);
        }
    }
}
