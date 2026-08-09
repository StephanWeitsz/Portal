<?php

namespace Packages\Marketplace\Console\Commands;

use Packages\Marketplace\Jobs\ExpireMarketplaceAds;
use Illuminate\Console\Command;

class ExpireMarketplaceAdsCommand extends Command
{
    protected $signature = 'community:expire-marketplace-ads';

    protected $description = 'Expire marketplace ads whose seven-day listing window has ended.';

    public function handle(): int
    {
        ExpireMarketplaceAds::dispatchSync();
        $this->info('Expired marketplace ads processed.');

        return self::SUCCESS;
    }
}
