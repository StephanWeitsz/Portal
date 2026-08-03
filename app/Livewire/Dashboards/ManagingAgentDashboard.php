<?php

namespace App\Livewire\Dashboards;

use App\Services\Dashboard\DashboardMetrics;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ManagingAgentDashboard extends Component
{
    public function render(): View
    {
        $metrics = app(DashboardMetrics::class);

        return view('livewire.dashboards.managing-agent-dashboard', [
            'dashboard' => $metrics->managingAgent(),
            'metrics' => $metrics,
        ]);
    }
}
