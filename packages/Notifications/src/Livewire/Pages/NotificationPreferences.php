<?php

namespace Packages\Notifications\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Notifications\Contracts\NotificationsServiceContract;
use Packages\Notifications\DTOs\NotificationPreferencesData;

#[Title('Notification Preferences')]
class NotificationPreferences extends Component
{
    public array $preferences = [];

    public function mount(NotificationsServiceContract $notifications): void
    {
        $this->preferences = $notifications->preferencesFor(auth()->user());
    }

    public function render(): View
    {
        return view('notifications::livewire.pages.notification-preferences', [
            'categories' => config('notifications.categories', []),
            'channels' => config('notifications.channels', []),
        ]);
    }

    public function save(NotificationsServiceContract $notifications): void
    {
        $notifications->updatePreferences(auth()->user(), new NotificationPreferencesData($this->preferences));
        session()->flash('status', 'Notification preferences updated.');
    }
}
