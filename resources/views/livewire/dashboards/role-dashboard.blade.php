<div>
    @if ($dashboard === 'managing-agent')
        <livewire:dashboards.managing-agent-dashboard />
    @elseif ($dashboard === 'hoa-admin')
        <livewire:dashboards.hoa-admin-dashboard />
    @else
        <livewire:dashboards.resident-dashboard />
    @endif
</div>
