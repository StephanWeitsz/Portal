<div class="mb-6 flex flex-wrap gap-2 border-b border-zinc-200 pb-3 text-sm dark:border-zinc-700">
    @foreach ([
        'admin.dashboard' => 'Overview',
        'admin.users.*' => 'Users',
        'admin.roles.*' => 'RBAC',
        'admin.properties.*' => 'Properties',
        'admin.households.*' => 'Households',
        'admin.posts.*' => 'Posts',
        'admin.communications.*' => 'Communication',
        'admin.audit.*' => 'Audit',
    ] as $routePattern => $label)
        @php($routeName = str_replace('.*', '.index', $routePattern))
        @if ($routePattern === 'admin.dashboard')
            @php($routeName = 'admin.dashboard')
        @endif
        <a href="{{ route($routeName) }}" class="rounded-md px-3 py-2 {{ request()->routeIs($routePattern) ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-200 dark:hover:bg-zinc-800' }}">{{ $label }}</a>
    @endforeach
</div>
