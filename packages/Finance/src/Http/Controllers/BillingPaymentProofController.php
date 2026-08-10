<?php

namespace Packages\Finance\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Packages\Finance\Models\BillingPayment;

class BillingPaymentProofController extends Controller
{
    public function __invoke(Request $request, BillingPayment $payment)
    {
        abort_unless($this->canView($request->user(), $payment), 403);
        abort_if(! $payment->proof_disk || ! $payment->proof_path, 404);
        abort_unless(Storage::disk($payment->proof_disk)->exists($payment->proof_path), 404);

        return Storage::disk($payment->proof_disk)->download(
            $payment->proof_path,
            $payment->proof_original_name ?: 'proof-of-payment'
        );
    }

    private function canView(?User $user, BillingPayment $payment): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent'])) {
            return true;
        }

        $account = $payment->account;

        return $account !== null
            && (
                $account->owner_user_id === $user->id
                || ($account->owner_email !== null && $account->owner_email === $user->email)
            );
    }
}
