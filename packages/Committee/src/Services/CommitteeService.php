<?php

namespace Packages\Committee\Services;

use App\Models\User;
use Packages\Committee\Actions\AssignCommitteePortfolio;
use Packages\Committee\Contracts\CommitteeServiceContract;
use Packages\Committee\DTOs\CommitteeData;
use Packages\Committee\Models\CommitteeMemberProfile;
use Packages\Core\Services\BaseService;
use Packages\Core\Services\ServiceResult;

class CommitteeService extends BaseService implements CommitteeServiceContract
{
    public function moduleName(): string
    {
        return 'Committee';
    }

    public function assign(CommitteeData $data): ServiceResult
    {
        $profile = app(AssignCommitteePortfolio::class)->handle(
            User::query()->findOrFail($data->user_id),
            (string) $data->portfolio,
            User::query()->findOrFail($data->assigned_by),
            $data->notes,
        );

        return $this->result($profile->load(['user', 'assignedBy']), 'Committee portfolio assigned.');
    }

    public function update(CommitteeMemberProfile $profile, CommitteeData $data): ServiceResult
    {
        $assignedBy = User::query()->findOrFail($data->assigned_by);

        $profile = app(AssignCommitteePortfolio::class)->handle(
            $profile->user,
            (string) $data->portfolio,
            $assignedBy,
            $data->notes,
        );

        return $this->result($profile->load(['user', 'assignedBy']), 'Committee portfolio updated.');
    }

    public function remove(CommitteeMemberProfile $profile): ServiceResult
    {
        $profile->delete();

        return $this->result(message: 'Committee assignment removed.');
    }

    public function list(): ServiceResult
    {
        return $this->result(
            CommitteeMemberProfile::query()
                ->with(['user', 'assignedBy'])
                ->orderBy('portfolio')
                ->get(),
        );
    }
}
