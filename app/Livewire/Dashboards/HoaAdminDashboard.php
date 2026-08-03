<?php

namespace App\Livewire\Dashboards;

use App\Services\Dashboard\DashboardMetrics;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class HoaAdminDashboard extends Component
{
    public function render(): View
    {
        $metrics = app(DashboardMetrics::class);

        return view('livewire.dashboards.hoa-admin-dashboard', [
            'dashboard' => $metrics->hoaAdmin(),
        ]);
    }
}
