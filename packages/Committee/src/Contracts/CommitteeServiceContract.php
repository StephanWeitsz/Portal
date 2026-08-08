<?php

namespace Packages\Committee\Contracts;

use Packages\Committee\DTOs\CommitteeData;
use Packages\Committee\Models\CommitteeMemberProfile;
use Packages\Core\Services\ServiceResult;

interface CommitteeServiceContract
{
    public function moduleName(): string;

    public function assign(CommitteeData $data): ServiceResult;

    public function update(CommitteeMemberProfile $profile, CommitteeData $data): ServiceResult;

    public function remove(CommitteeMemberProfile $profile): ServiceResult;

    public function list(): ServiceResult;
}
