<?php

namespace Packages\Committee\Livewire\Pages;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Committee\Contracts\CommitteeServiceContract;
use Packages\Committee\DTOs\CommitteeData;
use Packages\Committee\Models\CommitteeMemberProfile;

#[Title('Committee')]
class CommitteeDirectory extends Component
{
    use AuthorizesRequests;

    public ?int $editingId = null;

    public ?int $user_id = null;

    public ?string $portfolio = null;

    public ?string $notes = null;

    public function mount(): void
    {
        $this->authorize('viewAny', CommitteeMemberProfile::class);
        $this->resetForm();
    }

    public function render(): View
    {
        return view('committee::livewire.pages.committee-directory', [
            'profiles' => CommitteeMemberProfile::query()
                ->with(['user', 'assignedBy'])
                ->orderBy('portfolio')
                ->get(),
            'portfolioOptions' => $this->portfolioOptions(),
            'committeeUsers' => $this->committeeUserQuery()->get(),
        ]);
    }

    public function save(): void
    {
        $this->authorize($this->editingId ? 'update' : 'create', CommitteeMemberProfile::class);

        $data = $this->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'portfolio' => ['required', 'string', Rule::in(array_keys($this->portfolioOptions()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $committeeData = new CommitteeData(
            user_id: (int) $data['user_id'],
            portfolio: $data['portfolio'],
            assigned_by: auth()->id(),
            notes: $data['notes'] ?? null,
        );

        $profile = $this->editingId
            ? CommitteeMemberProfile::query()->findOrFail($this->editingId)
            : null;

        $result = $profile
            ? app(CommitteeServiceContract::class)->update($profile, $committeeData)
            : app(CommitteeServiceContract::class)->assign($committeeData);

        $this->resetForm();
        session()->flash('status', $result->message);
    }

    public function edit(int $profileId): void
    {
        $profile = CommitteeMemberProfile::query()->findOrFail($profileId);

        $this->authorize('update', CommitteeMemberProfile::class);

        $this->editingId = $profile->id;
        $this->user_id = $profile->user_id;
        $this->portfolio = $profile->portfolio;
        $this->notes = $profile->notes;
    }

    public function remove(int $profileId): void
    {
        $profile = CommitteeMemberProfile::query()->findOrFail($profileId);

        $this->authorize('delete', CommitteeMemberProfile::class);

        $result = app(CommitteeServiceContract::class)->remove($profile);

        if ($this->editingId === $profileId) {
            $this->resetForm();
        }

        session()->flash('status', $result->message);
    }

    public function resetForm(): void
    {
        $this->resetValidation();

        $this->editingId = null;
        $this->user_id = null;
        $this->portfolio = array_key_first($this->portfolioOptions());
        $this->notes = null;
    }

    private function committeeUserQuery()
    {
        $query = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'committee-member'))
            ->orderBy('name');

        if ($this->editingId) {
            return $query;
        }

        return $query->whereDoesntHave('committeeProfile');
    }

    private function portfolioOptions(): array
    {
        return config('rbac.committee_portfolios', []);
    }
}
