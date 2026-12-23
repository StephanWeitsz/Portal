<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Packages\Marketplace\Models\MarketplaceFeePayment;
use Packages\Posts\Models\CommunitySetting;

class MarketplaceMembership extends Component
{
    use WithFileUploads, WithPagination;

    public $proof;

    public string $fee = '100.00';

    public string $instructions = '';

    private function settings(): array
    {
        return CommunitySetting::getValue('marketplace_membership', ['fee' => '100.00', 'instructions' => '']);
    }

    public function mount(): void
    {
        $settings = $this->settings();
        $this->fee = $settings['fee'];
        $this->instructions = $settings['instructions'] ?? '';
    }

    public function saveSettings(): void
    {
        abort_unless(MarketplaceFeePayment::canManage(auth()->user()), 403);
        $data = $this->validate([
            'fee' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ]);
        CommunitySetting::updateOrCreate(['key' => 'marketplace_membership'], ['value' => $data]);
        session()->flash('membershipStatus', 'Marketplace fee settings saved.');
    }

    public function requestAccess(): void
    {
        $user = auth()->user();
        abort_unless($user?->can('marketplace.create'), 403);

        DB::transaction(function () use ($user): void {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (MarketplaceFeePayment::canPost($user) || $this->pending()) {
                return;
            }
            MarketplaceFeePayment::create([
                'user_id' => $user->id,
                'amount' => $this->settings()['fee'],
                'reference' => 'MKT-'.Str::upper(Str::random(12)),
            ]);
        });
    }

    public function uploadProof(): void
    {
        abort_unless(auth()->user()?->can('marketplace.create'), 403);
        $this->validate(['proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120']]);

        DB::transaction(function (): void {
            $payment = $this->pending(lock: true);
            abort_unless($payment, 404);
            $oldPath = $payment->proof_path;
            $path = $this->proof->store('marketplace-fee-proofs', 'local');
            abort_unless($path, 500);
            $payment->update(['proof_path' => $path]);
            if ($oldPath) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($oldPath));
            }
        });
        $this->reset('proof');
        session()->flash('membershipStatus', 'Proof uploaded. An administrator will verify the payment.');
    }

    public function confirmPayment(int $id): void
    {
        abort_unless(MarketplaceFeePayment::canManage(auth()->user()), 403);
        $now = now();
        $updated = MarketplaceFeePayment::whereKey($id)->whereNull('confirmed_at')->whereNotNull('proof_path')->update([
            'confirmed_at' => $now,
            'confirmed_by' => auth()->id(),
            'expires_at' => $now->copy()->addYearNoOverflow(),
        ]);
        session()->flash('membershipStatus', $updated ? 'Payment confirmed and posting access activated.' : 'No pending payment with proof was found.');
    }

    private function pending(bool $lock = false): ?MarketplaceFeePayment
    {
        $query = MarketplaceFeePayment::where('user_id', auth()->id())->whereNull('confirmed_at');

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    public function render()
    {
        abort_unless(auth()->user()?->can('marketplace.view'), 403);
        $manage = MarketplaceFeePayment::canManage(auth()->user());

        return view('livewire.marketplace-membership', [
            'manage' => $manage,
            'settings' => $this->settings(),
            'pending' => $this->pending(),
            'active' => MarketplaceFeePayment::where('user_id', auth()->id())->whereNotNull('confirmed_at')->where('expires_at', '>', now())->latest('expires_at')->first(),
            'ledger' => $manage ? MarketplaceFeePayment::with(['user', 'verifier'])->latest('id')->paginate(15, pageName: 'marketplacePayments') : null,
        ]);
    }
}
