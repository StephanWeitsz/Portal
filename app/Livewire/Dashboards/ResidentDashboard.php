<?php

namespace App\Livewire\Dashboards;

use App\Services\Dashboard\DashboardMetrics;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ResidentDashboard extends Component
{
    public function render(): View
    {
        $metrics = app(DashboardMetrics::class);

        return view('livewire.dashboards.resident-dashboard', [
            'dashboard' => $metrics->resident(auth()->user()),
            'metrics' => $metrics,
        ]);
    }
}
