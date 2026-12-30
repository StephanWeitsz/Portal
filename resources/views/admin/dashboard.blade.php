<x-layouts::app :title="__('Admin')">
    @php($heading = __('Admin'))
    @php($subheading = __('Manage the VRP HOA portal, members, properties, posts, and communications.'))
    @include('admin.partials.header')

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['Users', $usersCount, route('admin.users.index'), 'Create members and assign roles.'],
            ['RBAC', $rolesCount, route('admin.roles.index'), 'Review role permissions.'],
            ['Properties', $propertiesCount, route('admin.properties.index'), 'Maintain erf and unit records.'],
            ['Households', $householdsCount, route('admin.households.index'), 'Link households, properties, and members.'],
            ['Resident registrations', $residentApplicationsPendingCount, route('admin.resident-applications.index', ['status' => 'pending']), 'Verify new resident registrations.'],
            ['Vehicles', $vehiclesPendingCount, route('admin.vehicles.index'), 'Approve and reject household-linked vehicle tags.'],
            ['Posts', $postsCount, route('admin.posts.index'), 'Manage notices and post content.'],
            ['Public notices', $publicPostsCount, route('admin.communications.index'), 'Control what non-members can see.'],
            ['Queries', $queriesCount, route('queries.index'), 'Track resident tickets and responses.'],
            ['Incidents', $incidentsCount, route('incidents.index'), 'Review the operational incident register.'],
        ] as [$label, $count, $href, $description])
            <a href="{{ $href }}" class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-zinc-500">
                <div class="text-3xl font-semibold">{{ $count }}</div>
                <div class="mt-2 text-lg font-medium">{{ $label }}</div>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
            </a>
        @endforeach
    </div>
    <h2 class="mt-8 mb-3 text-lg font-semibold">Household overview</h2>
    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($residencyStats as $label => $value)
            <div class="rounded-lg border p-4">
                <dt class="text-sm">{{ $label }}</dt>
                <dd class="text-2xl font-semibold">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="mt-3 text-sm">Review unclassified records in <a class="underline" href="{{ route('admin.occupancy.index') }}">Residents</a> before assigning household management.</p>
</x-layouts::app>
