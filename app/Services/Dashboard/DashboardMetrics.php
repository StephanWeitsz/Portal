<?php

namespace App\Services\Dashboard;

use Packages\Finance\Models\BillingAccount;
use Packages\Finance\Models\BillingCharge;
use Packages\Finance\Models\BillingInvoice;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\Payment;
use Packages\Finance\Models\PaymentImport;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Packages\Compliance\Models\ComplianceCase;
use Packages\Events\Models\CommunityEvent;
use Packages\Households\Models\Household;
use Packages\Posts\Enums\ModerationStatus;
use Packages\Posts\Enums\PostType;
use Packages\Posts\Models\CommunityPost;
use Packages\Properties\Models\Property;
use Packages\Queries\Models\QueryTicket;

class DashboardMetrics
{
    public function resident(User $user): array
    {
        $account = $this->residentBillingAccount($user);

        return [
            'summaryCards' => [
                ['label' => 'Balance', 'value' => $this->money($this->accountBalance($account)), 'description' => $account?->account_number ? 'Account '.$account->account_number : 'No billing account linked'],
                ['label' => 'Notices', 'value' => $this->countPosts(PostType::Notice), 'description' => 'Current approved notices'],
                ['label' => 'Events', 'value' => $this->upcomingEventsQuery()->count(), 'description' => 'Upcoming community events'],
                ['label' => 'Tickets', 'value' => $this->residentTicketsQuery($user)->where('state', '!=', 'closed')->count(), 'description' => 'Open resident tickets'],
            ],
            'payments' => $this->residentPayments($user, $account),
            'notices' => $this->posts(PostType::Notice, 4),
            'events' => $this->upcomingEventsQuery()->limit(4)->get(),
            'tickets' => $this->residentTicketsQuery($user)->latest()->limit(5)->get(),
            'ads' => $this->posts(PostType::MarketplaceAd, 4),
            'paymentChart' => $this->monthlyPaymentsChart($user),
        ];
    }

    public function hoaAdmin(): array
    {
        return [
            'summaryCards' => [
                ['label' => 'Incidents', 'value' => $this->countPosts(PostType::Incident), 'description' => 'Approved incident posts'],
                ['label' => 'Violations', 'value' => $this->complianceCasesQuery()->where('type', ComplianceCase::TYPE_VIOLATION)->where('state', '!=', 'resolved')->count(), 'description' => 'Active violation cases'],
                ['label' => 'Approvals', 'value' => $this->pendingApprovalsCount(), 'description' => 'Posts, events, and compliance items'],
                ['label' => 'Tickets', 'value' => $this->ticketsQuery()->where('state', '!=', 'closed')->count(), 'description' => 'Open resident tickets'],
            ],
            'incidents' => $this->posts(PostType::Incident, 5),
            'violations' => $this->complianceCasesQuery()->where('type', ComplianceCase::TYPE_VIOLATION)->with('resident')->latest()->limit(5)->get(),
            'approvals' => $this->approvalRows(),
            'stats' => [
                ['label' => 'Residents', 'value' => $this->tableCount(User::class, 'users')],
                ['label' => 'Properties', 'value' => $this->tableCount(Property::class, 'properties')],
                ['label' => 'Households', 'value' => $this->tableCount(Household::class, 'households')],
                ['label' => 'Published events', 'value' => $this->eventsQuery()->where('is_published', true)->count()],
                ['label' => 'Community posts', 'value' => $this->postsQuery()->count()],
                ['label' => 'Compliance cases', 'value' => $this->complianceCasesQuery()->count()],
            ],
            'communityChart' => $this->communityStatsChart(),
        ];
    }

    public function managingAgent(): array
    {
        $collections = $this->paymentsQuery()->where('status', Payment::STATUS_PAID)->sum('amount') + $this->billingPaymentsQuery()->sum('amount');
        $arrears = $this->openBalance();

        return [
            'summaryCards' => [
                ['label' => 'Collections', 'value' => $this->money($collections), 'description' => 'Recorded paid collections'],
                ['label' => 'Arrears', 'value' => $this->money($arrears), 'description' => 'Open invoices and charges'],
                ['label' => 'Imports', 'value' => $this->paymentImportsQuery()->count(), 'description' => 'Payment import batches'],
                ['label' => 'Reconciliations', 'value' => $this->paymentsQuery()->whereIn('status', [Payment::STATUS_UNALLOCATED, Payment::STATUS_PARTIALLY_ALLOCATED])->count(), 'description' => 'Payments needing allocation'],
            ],
            'collectionsChart' => $this->collectionsChart(),
            'aging' => $this->agingReport(),
            'imports' => $this->paymentImportsQuery()->latest()->limit(5)->get(),
            'reconciliations' => $this->paymentsQuery()->with('user')->whereIn('status', [Payment::STATUS_UNALLOCATED, Payment::STATUS_PARTIALLY_ALLOCATED, Payment::STATUS_PENDING])->latest()->limit(6)->get(),
        ];
    }

    public function money(float|int|string|null $amount): string
    {
        return 'R '.number_format((float) $amount, 2, '.', ' ');
    }

    private function residentBillingAccount(User $user): ?BillingAccount
    {
        if (! $this->hasTable('billing_accounts')) {
            return null;
        }

        return BillingAccount::query()->where('owner_user_id', $user->id)->orWhere('owner_email', $user->email)->first();
    }

    private function accountBalance(?BillingAccount $account): float
    {
        if (! $account) {
            return 0.0;
        }

        $opening = (float) $account->opening_balance;
        $charges = $this->hasTable('billing_charges') ? (float) $account->charges()->sum('balance') : 0.0;
        $invoices = $this->hasTable('billing_invoices') ? (float) $account->invoices()->sum('balance') : 0.0;
        $payments = $this->hasTable('billing_payments') ? (float) $account->payments()->sum('amount') : 0.0;

        return max(0.0, $opening + $charges + $invoices - $payments);
    }

    private function residentPayments(User $user, ?BillingAccount $account): Collection
    {
        $payments = collect();

        if ($this->hasTable('payments')) {
            $payments = $payments->merge(Payment::query()->where('user_id', $user->id)->latest('paid_at')->latest()->limit(5)->get()->map(fn (Payment $payment): array => [
                'date' => $payment->paid_at ?? $payment->created_at,
                'reference' => $payment->reference,
                'amount' => $payment->amount,
                'status' => str($payment->status)->headline()->toString(),
            ]));
        }

        if ($account && $this->hasTable('billing_payments')) {
            $payments = $payments->merge($account->payments()->latest('payment_date')->limit(5)->get()->map(fn (BillingPayment $payment): array => [
                'date' => $payment->payment_date,
                'reference' => $payment->reference ?? 'Billing payment #'.$payment->id,
                'amount' => $payment->amount,
                'status' => 'Allocated',
            ]));
        }

        return $payments->sortByDesc(fn (array $payment) => $payment['date'])->take(5)->values();
    }

    private function posts(PostType $type, int $limit): Collection
    {
        return $this->postsQuery()
            ->where('type', $type->value)
            ->where('moderation_status', ModerationStatus::Approved->value)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('published_at')
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function countPosts(PostType $type): int
    {
        return $this->postsQuery()
            ->where('type', $type->value)
            ->where('moderation_status', ModerationStatus::Approved->value)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();
    }

    private function approvalRows(): Collection
    {
        $rows = collect();
        $rows = $rows->merge($this->postsQuery()->where('moderation_status', ModerationStatus::Pending->value)->latest()->limit(4)->get()->map(fn (CommunityPost $post): array => [
            'type' => str($post->type->value ?? $post->type)->headline()->toString(),
            'title' => $post->title,
            'meta' => 'Community post',
            'date' => $post->created_at,
        ]));
        $rows = $rows->merge($this->eventsQuery()->where('is_published', false)->latest()->limit(4)->get()->map(fn (CommunityEvent $event): array => [
            'type' => 'Event',
            'title' => $event->title,
            'meta' => $event->starts_at?->format('d M Y') ?? 'Date pending',
            'date' => $event->created_at,
        ]));
        $rows = $rows->merge($this->complianceCasesQuery()->whereIn('state', ['open', 'under_review'])->latest()->limit(4)->get()->map(fn (ComplianceCase $case): array => [
            'type' => $case->typeLabel(),
            'title' => $case->title,
            'meta' => str($case->state::getMorphClass())->headline()->toString(),
            'date' => $case->created_at,
        ]));

        return $rows->sortByDesc('date')->take(6)->values();
    }

    private function pendingApprovalsCount(): int
    {
        return $this->postsQuery()->where('moderation_status', ModerationStatus::Pending->value)->count()
            + $this->eventsQuery()->where('is_published', false)->count()
            + $this->complianceCasesQuery()->whereIn('state', ['open', 'under_review'])->count();
    }

    private function monthlyPaymentsChart(?User $user = null): array
    {
        return $this->monthBuckets(fn (CarbonInterface $start, CarbonInterface $end): float => (float) $this->paymentsQuery()->when($user, fn (Builder $query) => $query->where('user_id', $user->id))->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$start, $end])->sum('amount'));
    }

    private function collectionsChart(): array
    {
        return $this->monthBuckets(fn (CarbonInterface $start, CarbonInterface $end): float => (float) $this->paymentsQuery()->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$start, $end])->sum('amount') + (float) $this->billingPaymentsQuery()->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])->sum('amount'));
    }

    private function communityStatsChart(): array
    {
        return [
            ['label' => 'Residents', 'value' => $this->tableCount(User::class, 'users')],
            ['label' => 'Properties', 'value' => $this->tableCount(Property::class, 'properties')],
            ['label' => 'Households', 'value' => $this->tableCount(Household::class, 'households')],
            ['label' => 'Open tickets', 'value' => $this->ticketsQuery()->where('state', '!=', 'closed')->count()],
        ];
    }

    private function agingReport(): array
    {
        $today = now()->startOfDay();

        return [
            ['label' => 'Current', 'value' => $this->balanceDueBetween(null, $today)],
            ['label' => '1-30', 'value' => $this->balanceDueBetween($today->copy()->subDays(30), $today->copy()->subDay())],
            ['label' => '31-60', 'value' => $this->balanceDueBetween($today->copy()->subDays(60), $today->copy()->subDays(31))],
            ['label' => '60+', 'value' => $this->balanceDueBefore($today->copy()->subDays(61))],
        ];
    }

    private function balanceDueBetween(?CarbonInterface $from, CarbonInterface $to): float
    {
        $invoiceBalance = $this->billingInvoicesQuery()
            ->when($from, fn (Builder $query) => $query->whereDate('due_date', '>=', $from->toDateString()), fn (Builder $query) => $query->whereDate('due_date', '>=', $to->toDateString()))
            ->whereDate('due_date', '<=', $to->toDateString())
            ->sum('balance');
        $chargeBalance = $this->billingChargesQuery()
            ->when($from, fn (Builder $query) => $query->whereDate('due_date', '>=', $from->toDateString()), fn (Builder $query) => $query->whereDate('due_date', '>=', $to->toDateString()))
            ->whereDate('due_date', '<=', $to->toDateString())
            ->sum('balance');

        return (float) $invoiceBalance + (float) $chargeBalance;
    }

    private function balanceDueBefore(CarbonInterface $date): float
    {
        return (float) $this->billingInvoicesQuery()->whereDate('due_date', '<=', $date->toDateString())->sum('balance')
            + (float) $this->billingChargesQuery()->whereDate('due_date', '<=', $date->toDateString())->sum('balance');
    }

    private function openBalance(): float
    {
        return (float) $this->billingInvoicesQuery()->sum('balance') + (float) $this->billingChargesQuery()->sum('balance');
    }

    private function monthBuckets(callable $sum): array
    {
        return collect(range(5, 0))->map(function (int $monthsAgo) use ($sum): array {
            $start = now()->startOfMonth()->subMonths($monthsAgo);
            $end = $start->copy()->endOfMonth();

            return ['label' => $start->format('M'), 'value' => (float) $sum($start, $end)];
        })->all();
    }

    private function residentTicketsQuery(User $user): Builder
    {
        return $this->ticketsQuery()->where('resident_id', $user->id);
    }

    private function upcomingEventsQuery(): Builder
    {
        return $this->eventsQuery()->where('is_published', true)->where('starts_at', '>=', now())->orderBy('starts_at');
    }

    private function postsQuery(): Builder
    {
        return $this->hasTable('community_posts') ? CommunityPost::query() : $this->emptyQuery(CommunityPost::class, 'community_posts', ['id', 'type', 'moderation_status', 'expires_at', 'published_at', 'created_at', 'title', 'body']);
    }

    private function eventsQuery(): Builder
    {
        return $this->hasTable('community_events') ? CommunityEvent::query() : $this->emptyQuery(CommunityEvent::class, 'community_events', ['id', 'is_published', 'starts_at', 'created_at', 'title', 'location']);
    }

    private function ticketsQuery(): Builder
    {
        return $this->hasTable('query_tickets') ? QueryTicket::query() : $this->emptyQuery(QueryTicket::class, 'query_tickets', ['id', 'resident_id', 'assigned_to_id', 'state', 'created_at', 'subject', 'category']);
    }

    private function complianceCasesQuery(): Builder
    {
        return $this->hasTable('compliance_cases') ? ComplianceCase::query() : $this->emptyQuery(ComplianceCase::class, 'compliance_cases', ['id', 'resident_id', 'type', 'state', 'created_at', 'title', 'rule_reference']);
    }

    private function paymentsQuery(): Builder
    {
        return $this->hasTable('payments') ? Payment::query() : $this->emptyQuery(Payment::class, 'payments', ['id', 'user_id', 'status', 'amount', 'paid_at', 'created_at', 'reference']);
    }

    private function billingPaymentsQuery(): Builder
    {
        return $this->hasTable('billing_payments') ? BillingPayment::query() : $this->emptyQuery(BillingPayment::class, 'billing_payments', ['id', 'amount', 'payment_date', 'created_at']);
    }

    private function billingInvoicesQuery(): Builder
    {
        return $this->hasTable('billing_invoices') ? BillingInvoice::query() : $this->emptyQuery(BillingInvoice::class, 'billing_invoices', ['id', 'balance', 'due_date', 'created_at']);
    }

    private function billingChargesQuery(): Builder
    {
        return $this->hasTable('billing_charges') ? BillingCharge::query() : $this->emptyQuery(BillingCharge::class, 'billing_charges', ['id', 'balance', 'due_date', 'created_at']);
    }

    private function paymentImportsQuery(): Builder
    {
        return $this->hasTable('payment_imports') ? PaymentImport::query() : $this->emptyQuery(PaymentImport::class, 'payment_imports', ['id', 'source', 'status', 'matched_rows', 'failed_rows', 'created_at']);
    }

    private function tableCount(string $model, string $table): int
    {
        return $this->hasTable($table) ? $model::query()->count() : 0;
    }

    private function emptyQuery(string $model, string $table, array $columns): Builder
    {
        $select = collect($columns)
            ->map(fn (string $column): string => match ($column) {
                'amount', 'balance', 'matched_rows', 'failed_rows' => '0 as `'.$column.'`',
                default => 'null as `'.$column.'`',
            })
            ->implode(', ');

        return $model::query()->fromRaw('(select '.$select.' where 0 = 1) as `'.$table.'`');
    }

    private function hasTable(string $table): bool
    {
        return Schema::hasTable($table);
    }
}
