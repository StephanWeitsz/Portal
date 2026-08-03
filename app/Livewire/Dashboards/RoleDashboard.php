<?php

namespace App\Livewire\Dashboards;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class RoleDashboard extends Component
{
    public function dashboard(): string
    {
        $user = auth()->user();

        if ($user?->hasAnyRole(['super-admin', 'managing-agent'])) {
            return 'managing-agent';
        }

        if ($user?->hasRole('hoa-admin')) {
            return 'hoa-admin';
        }

        return 'resident';
    }

    public function render(): View
    {
        return view('livewire.dashboards.role-dashboard', [
            'dashboard' => $this->dashboard(),
        ]);
    }
}
