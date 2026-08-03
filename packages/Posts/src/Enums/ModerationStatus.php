<?php

namespace Packages\Posts\Enums;

enum ModerationStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Hidden = 'hidden';
    case Expired = 'expired';
}
