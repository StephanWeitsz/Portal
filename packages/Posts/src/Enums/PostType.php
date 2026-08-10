<?php

namespace Packages\Posts\Enums;

enum PostType: string
{
    case General = 'general';
    case Announcement = 'announcement';
    case Event = 'event';
    case Alert = 'alert';
    case Incident = 'incident';
    case MarketplaceAd = 'marketplace_ad';
    case Poll = 'poll';
    case Notice = 'notice';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General post',
            self::Announcement => 'Announcement',
            self::Event => 'Event',
            self::Alert => 'Alert',
            self::Incident => 'Incident',
            self::MarketplaceAd => 'Marketplace Ad',
            self::Poll => 'Poll',
            self::Notice => 'Notice',
        };
    }

    public function committeeOnly(): bool
    {
        return in_array($this, [
            self::Announcement,
            self::Alert,
            self::Incident,
            self::Notice,
        ], true);
    }
}
