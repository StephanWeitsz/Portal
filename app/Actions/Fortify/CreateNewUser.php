<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\ResidentApplication;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered resident application.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'phone' => ['nullable', 'string', 'max:80'],
            'id_number' => ['nullable', 'string', 'max:120'],
            'owner_residence' => ['exclude_unless:occupancy_type,owner', 'required', Rule::in(array_keys(ResidentApplication::RESIDENCE))],
            'occupancy_type' => ['required', 'string', Rule::in(array_keys(ResidentApplication::registrationOccupancyTypes()))],
            'application_notes' => ['nullable', 'string', 'max:2000'],
            'proof_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'access_status' => 'pending',
            ]);

            $proof = $input['proof_document'] ?? null;
            $proofPath = $proof instanceof UploadedFile
                ? $proof->store('resident-applications', 'public')
                : null;

            ResidentApplication::create([
                'user_id' => $user->id,
                'property_id' => $input['property_id'],
                'status' => 'pending',
                'applicant_name' => $input['name'],
                'applicant_email' => $input['email'],
                'phone' => $input['phone'] ?? null,
                'id_number' => $input['id_number'] ?? null,
                'relationship' => ResidentApplication::registrationOccupancyTypes()[$input['occupancy_type']],
                'owner_residence' => $input['occupancy_type'] === 'owner' ? $input['owner_residence'] : null,
                'occupancy_type' => $input['occupancy_type'],
                'application_notes' => $input['application_notes'] ?? null,
                'proof_disk' => $proofPath ? 'public' : null,
                'proof_path' => $proofPath,
                'proof_original_name' => $proof instanceof UploadedFile ? $proof->getClientOriginalName() : null,
                'submitted_at' => now(),
            ]);

            return $user;
        });
    }
}
