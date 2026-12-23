<?php

namespace Packages\Rules\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Packages\Rules\Models\HoaRule;

#[Title('HOA Rules')]
class ManageHoaRules extends Component
{
    use AuthorizesRequests, WithPagination;

    public string $search = '';

    public string $categoryFilter = 'all';

    public string $statusFilter = 'all';

    public ?int $selectedRuleId = null;

    public ?int $editingRuleId = null;

    public bool $showForm = false;

    public string $category = '';

    public string $title = '';

    public string $description = '';

    public ?string $effectiveDate = null;

    public function mount(): void
    {
        $this->authorize('viewAny', HoaRule::class);
        $this->selectedRuleId = request()->integer('rule') ?: null;
    }

    #[On('hoa-rules-imported')]
    public function refreshImportedRules(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', HoaRule::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $ruleId): void
    {
        $rule = HoaRule::query()->findOrFail($ruleId);
        $this->authorize('update', $rule);

        $this->editingRuleId = $rule->id;
        $this->showForm = true;
        $this->selectedRuleId = $rule->id;
        $this->category = $rule->category;
        $this->title = $rule->title;
        $this->description = $rule->description;
        $this->effectiveDate = $rule->effective_date?->format('Y-m-d');
    }

    public function save(): void
    {
        $rule = $this->editingRuleId !== null
            ? HoaRule::query()->findOrFail($this->editingRuleId)
            : new HoaRule;

        if ($rule->exists) {
            $this->authorize('update', $rule);
        } else {
            $this->authorize('create', HoaRule::class);
        }

        $data = $this->validate([
            'category' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:6000'],
            'effectiveDate' => ['nullable', 'date'],
        ]);

        $rule->fill([
            'category' => str($data['category'])->squish()->title()->toString(),
            'title' => str($data['title'])->squish()->toString(),
            'description' => trim($data['description']),
            'effective_date' => $data['effectiveDate'],
            'status' => HoaRule::STATUS_DRAFT,
            'updated_by_id' => auth()->id(),
        ]);

        if (! $rule->exists) {
            $rule->created_by_id = auth()->id();
        }

        $rule->save();
        $rule->recordVersion(auth()->user());

        activity('rules')
            ->causedBy(auth()->user())
            ->performedOn($rule)
            ->log($this->editingRuleId === null ? 'hoa rule created' : 'hoa rule updated');

        $this->selectedRuleId = $rule->id;
        $this->resetForm();
        $this->showForm = false;
        $this->resetPage();

        session()->flash('status', 'Rule saved.');
    }

    public function selectRule(int $ruleId): void
    {
        $rule = HoaRule::query()->findOrFail($ruleId);
        $this->authorize('view', $rule);

        $this->selectedRuleId = $rule->id;
    }

    public function delete(int $ruleId): void
    {
        $rule = HoaRule::query()->findOrFail($ruleId);
        $this->authorize('delete', $rule);

        $rule->delete();

        activity('rules')
            ->causedBy(auth()->user())
            ->performedOn($rule)
            ->log('hoa rule deleted');

        if ($this->selectedRuleId === $ruleId) {
            $this->selectedRuleId = null;
        }

        if ($this->editingRuleId === $ruleId) {
            $this->resetForm();
            $this->showForm = false;
        }

        session()->flash('status', 'Rule deleted.');
    }

    public function approve(int $ruleId): void
    {
        $this->transitionStatus($ruleId, HoaRule::STATUS_APPROVED, 'Rule approved.', 'hoa rule approved');
    }

    public function discard(int $ruleId): void
    {
        $this->transitionStatus($ruleId, HoaRule::STATUS_DISCARD, 'Rule discarded.', 'hoa rule discarded');
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    public function selectedRule(): ?HoaRule
    {
        if ($this->selectedRuleId === null) {
            return null;
        }

        return HoaRule::query()
            ->with(['versions.changedBy', 'creator', 'updater'])
            ->find($this->selectedRuleId);
    }

    public function render(): View
    {
        return view('rules::livewire.pages.manage-hoa-rules', [
            'rules' => $this->ruleQuery()->latest('effective_date')->latest()->paginate(12),
            'selectedRule' => $this->selectedRule(),
            'categories' => HoaRule::query()->select('category')->distinct()->orderBy('category')->pluck('category'),
            'statuses' => HoaRule::statuses(),
        ]);
    }

    private function ruleQuery()
    {
        return HoaRule::query()
            ->search($this->search)
            ->category($this->categoryFilter)
            ->status($this->statusFilter);
    }

    private function resetForm(): void
    {
        $this->editingRuleId = null;
        $this->category = '';
        $this->title = '';
        $this->description = '';
        $this->effectiveDate = now()->format('Y-m-d');
        $this->resetValidation();
    }

    private function transitionStatus(int $ruleId, string $status, string $message, string $activity): void
    {
        $rule = HoaRule::query()->findOrFail($ruleId);
        $this->authorize('approve', $rule);

        $rule->forceFill([
            'status' => $status,
            'updated_by_id' => auth()->id(),
        ])->save();

        $rule->recordVersion(auth()->user());

        activity('rules')
            ->causedBy(auth()->user())
            ->performedOn($rule)
            ->log($activity);

        $this->selectedRuleId = $rule->id;
        $this->resetPage();

        session()->flash('status', $message);
    }
}
