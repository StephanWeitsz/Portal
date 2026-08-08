<?php

namespace Packages\Rules\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Rules\Models\HoaRule;

#[Title('HOA Rules')]
class ViewHoaRules extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public string $categoryFilter = 'all';

    public ?int $selectedRuleId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', HoaRule::class);
        $this->selectedRuleId = request()->integer('rule') ?: null;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function selectRule(int $ruleId): void
    {
        $rule = HoaRule::query()->approved()->findOrFail($ruleId);
        $this->authorize('view', $rule);

        $this->selectedRuleId = $rule->id;
    }

    public function selectedRule(): ?HoaRule
    {
        if ($this->selectedRuleId === null) {
            return null;
        }

        return HoaRule::query()
            ->approved()
            ->find($this->selectedRuleId);
    }

    public function render(): View
    {
        $query = HoaRule::query()
            ->approved()
            ->search($this->search)
            ->category($this->categoryFilter);

        return view('rules::livewire.pages.view-hoa-rules', [
            'rules' => $query->latest('effective_date')->latest()->paginate(12),
            'selectedRule' => $this->selectedRule(),
            'categories' => HoaRule::query()
                ->approved()
                ->select('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
        ]);
    }
}
