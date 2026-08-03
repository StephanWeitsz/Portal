<?php

namespace Packages\Events\Console\Commands;

use Illuminate\Console\Command;
use Packages\Events\Jobs\SendEventReminders;

class SendEventRemindersCommand extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Queue due community event reminders.';

    public function handle(): int
    {
        SendEventReminders::dispatch();

        $this->info('Due event reminders have been queued.');

        return self::SUCCESS;
    }
}
