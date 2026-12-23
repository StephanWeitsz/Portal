<section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
    <flux:heading size="lg">Marketplace posting access</flux:heading>
    @if (session('membershipStatus'))
        <p role="status" class="text-sm">{{ session('membershipStatus') }}</p>
    @endif

    @if (auth()->user()->can('createType', [\Packages\Posts\Models\CommunityPost::class, \Packages\Posts\Enums\PostType::MarketplaceAd]))
        <flux:button :href="route('community.posts.create', ['type' => 'marketplace_ad'])" variant="primary">New ad</flux:button>
    @endif

    @if ($manage)
        <form wire:submit="saveSettings" class="space-y-3">
            <flux:input wire:model="fee" label="Annual admin fee (ZAR)" type="number" min="0.01" max="99999999.99" step="0.01" required />
            <flux:textarea wire:model="instructions" label="EFT instructions for residents" />
            <flux:button type="submit">Save fee settings</flux:button>
        </form>
        <h2 id="marketplace-fee-ledger" class="text-lg font-semibold">Marketplace fee ledger</h2>
        <p class="text-sm">Confirm only after matching the reference and full amount to a received EFT. Confirmed fees are kept separate from community payments and levy balances.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr><th>Resident</th><th>Reference</th><th>Fee</th><th>Status</th><th>Proof</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($ledger as $payment)
                        <tr wire:key="marketplace-payment-{{ $payment->id }}" class="border-t border-zinc-200 dark:border-zinc-700">
                            <td class="py-3 pr-3">{{ $payment->user?->name }}</td>
                            <td class="pr-3">{{ $payment->reference }}</td>
                            <td class="pr-3">R{{ $payment->amount }}</td>
                            <td class="pr-3">
                                @if ($payment->confirmed_at)
                                    Confirmed {{ $payment->confirmed_at->toDateString() }} by {{ $payment->verifier?->name ?? 'Administrator' }} · {{ $payment->expires_at->isFuture() ? 'Active until' : 'Expired' }} {{ $payment->expires_at->toDateString() }}
                                @else
                                    {{ $payment->proof_path ? 'Awaiting verification' : 'Awaiting proof' }}
                                @endif
                            </td>
                            <td class="pr-3">
                                @if ($payment->proof_path)
                                    <a class="underline" href="{{ route('marketplace.fee-payments.proof', $payment) }}">Download proof</a>
                                @endif
                            </td>
                            <td>
                                @if (!$payment->confirmed_at && $payment->proof_path)
                                    <flux:button wire:click="confirmPayment({{ $payment->id }})" wire:confirm="Confirm that this EFT was received in full?" size="sm">Confirm payment</flux:button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-3">No marketplace fee requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $ledger->links() }}
    @elseif ($active)
        <p class="text-sm">Your posting access is active until {{ $active->expires_at->format('j F Y') }}.</p>
    @elseif ($pending)
        <p class="text-sm">Annual fee: <strong>R{{ $pending->amount }}</strong>. EFT reference: <strong>{{ $pending->reference }}</strong>.</p>
        <p class="whitespace-pre-line text-sm">{{ $settings['instructions'] ?: 'Contact the managing agent for the marketplace EFT bank details.' }}</p>
        <p class="text-sm">{{ $pending->proof_path ? 'Awaiting payment verification. You can replace your proof below.' : 'Upload your proof after making the EFT.' }}</p>
        <form wire:submit="uploadProof" class="space-y-3">
            <flux:input wire:model="proof" type="file" label="EFT proof (PDF or image, up to 5 MB)" accept=".pdf,.jpg,.jpeg,.png,.webp" required />
            <flux:button type="submit" wire:loading.attr="disabled" wire:target="proof,uploadProof">Upload proof</flux:button>
        </form>
    @elseif (auth()->user()->can('marketplace.create'))
        <p class="text-sm">Browsing ads is free. Posting costs R{{ number_format((float) $settings['fee'], 2) }} for 12 months, paid by EFT. There is no automatic renewal.</p>
        <flux:button wire:click="requestAccess">Request posting access</flux:button>
    @endif
</section>
