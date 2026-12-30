<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="portal-shell min-h-screen antialiased">
        <flux:sidebar sticky collapsible="mobile" class="portal-sidebar border-e">
            <flux:sidebar.header>
                <a href="{{ route('dashboard') }}" class="portal-brand" wire:navigate>
                    <img src="{{ asset('images/logo/logo.png') }}" alt="" class="size-11 rounded-xl object-contain bg-white p-1" />
                    <span><strong>Riebeeck Village</strong><small>HOA COMMUNITY PORTAL</small></span>
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <a href="{{ route('home') }}" class="portal-back" wire:navigate>
                <flux:icon.arrow-left variant="micro" class="size-4" />
                {{ __('Back to village website') }}
            </a>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Your community')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>

                    @can('occupancy.view')
                        <flux:sidebar.item icon="users" :href="route('occupancy.index')" :current="request()->routeIs('occupancy.*')" wire:navigate>
                            {{ __('Residents') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('vehicles.view')
                        <flux:sidebar.item icon="truck" :href="route('vehicles.index')" :current="request()->routeIs('vehicles.*')" wire:navigate>
                            {{ __('Vehicle tags') }}
                        </flux:sidebar.item>
                    @endcan

                    {{--
                    @can('vehicles.approve')
                        @if (Route::has('admin.vehicles.index'))
                            <flux:sidebar.item icon="shield-check" :href="route('admin.vehicles.index')" :current="request()->routeIs('admin.vehicles.*')" wire:navigate>
                                {{ __('Vehicle approvals') }}
                            </flux:sidebar.item>
                        @endif
                    @endcan
                    --}}
                    {{--
                    @can('ownerships.view')
                        <flux:sidebar.item icon="home-modern" :href="route('ownerships.index')" :current="request()->routeIs('ownerships.*')" wire:navigate>
                            {{ __('Ownerships') }}
                        </flux:sidebar.item>
                    @endcan
                    --}}

                    {{-- message-square --}}
                    @can('queries.view')
                        <flux:sidebar.item icon="queue-list" :href="route('queries.index')" :current="request()->routeIs('queries.*')" wire:navigate>
                            {{ __('Queries') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('incidents.view')
                        <flux:sidebar.item icon="shield-exclamation" :href="route('incidents.index')" :current="request()->routeIs('incidents.*')" wire:navigate>
                            {{ __('Incidents') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('events.view')
                        <flux:sidebar.item icon="calendar-days" :href="route('events.index')" :current="request()->routeIs('events.*')" wire:navigate>
                            {{ __('Events') }}
                        </flux:sidebar.item>
                    @endcan

                    @if (Route::has('community.posts.index'))
                        <flux:sidebar.item icon="queue-list" :href="route('community.posts.index')" :current="request()->routeIs('community.posts.*')" wire:navigate>
                            {{ __('Community') }}
                        </flux:sidebar.item>
                    @endif

                    @can('marketplace.view')
                        <flux:sidebar.item icon="shopping-bag" :href="route('marketplace.index')" :current="request()->routeIs('marketplace.*')" wire:navigate>
                            {{ __('Marketplace') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('rules.view')
                        <flux:sidebar.item icon="book-open-text" :href="route('rules.index')" :current="request()->routeIs('rules.*')" wire:navigate>
                            {{ __('HOA rules') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('documents.view')
                        <flux:sidebar.item icon="folder-git-2" :href="route('documents.index')" :current="request()->routeIs('documents.*')" wire:navigate>
                            {{ __('Documents') }}
                        </flux:sidebar.item>
                    @endcan

                    @can('finance.view')
                        @if (Route::has('finance.index'))
                            <flux:sidebar.item icon="banknotes" :href="route('finance.index', ['tab' => 'payments'])" :current="request()->routeIs('finance.*') && request('tab') === 'payments'" wire:navigate>
                                {{ __('Payments') }}
                            </flux:sidebar.item>
                        @endif
                    @endcan

                </flux:sidebar.group>

                @hasanyrole('super-admin|hoa-admin|managing-agent')
                    <flux:sidebar.group :heading="__('Admin')" class="grid">
                        @foreach ([
                            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'shield-check', 'label' => __('Overview')],
                            ['route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'icon' => 'users', 'label' => __('Users')],
                            ['route' => 'admin.resident-applications.index', 'pattern' => 'admin.resident-applications.*', 'icon' => 'shield-check', 'label' => __('Registrations')],
                            ['route' => 'admin.roles.index', 'pattern' => 'admin.roles.*', 'icon' => 'shield-check', 'label' => __('RBAC')],
                            ['route' => 'admin.properties.index', 'pattern' => 'admin.properties.*', 'icon' => 'home', 'label' => __('Properties')],
                            ['route' => 'admin.households.index', 'pattern' => 'admin.households.*', 'icon' => 'users', 'label' => __('Households')],
                            ['route' => 'admin.occupancy.index', 'pattern' => 'admin.occupancy.*', 'icon' => 'users', 'label' => __('Residents')],
                            ['route' => 'admin.ownerships.index', 'pattern' => 'admin.ownerships.*', 'icon' => 'home-modern', 'label' => __('Ownerships')],
                            ['route' => 'admin.vehicles.index', 'pattern' => 'admin.vehicles.*', 'icon' => 'truck', 'label' => __('Vehicles')],
                            ['route' => 'admin.committee.index', 'pattern' => 'admin.committee.*', 'icon' => 'shield-check', 'label' => __('Committee')],
                            ['route' => 'admin.posts.index', 'pattern' => 'admin.posts.*', 'icon' => 'queue-list', 'label' => __('Posts')],
                            ['route' => 'admin.communications.index', 'pattern' => 'admin.communications.*', 'icon' => 'queue-list', 'label' => __('Communications')],
                            ['route' => 'admin.rules.index', 'pattern' => 'admin.rules.*', 'icon' => 'book-open-text', 'label' => __('HOA rules')],
                            ['route' => 'finance.index', 'pattern' => 'finance.*', 'icon' => 'banknotes', 'label' => __('Financials'), 'can' => 'finance.view'],
                            ['route' => 'admin.audit.index', 'pattern' => 'admin.audit.*', 'icon' => 'queue-list', 'label' => __('Audit'), 'can' => 'audit.view'],
                            ['route' => 'visitor-analytics.dashboard', 'pattern' => 'visitor-analytics.*', 'icon' => 'chart-bar', 'label' => __('Analytics'), 'can' => 'analytics.view'],
                        ] as $adminItem)
                            @if (Route::has($adminItem['route']) && (! isset($adminItem['can']) || auth()->user()?->can($adminItem['can'])))
                                <flux:sidebar.item
                                    :icon="$adminItem['icon']"
                                    :href="route($adminItem['route'])"
                                    :current="request()->routeIs($adminItem['pattern'])"
                                    wire:navigate
                                >
                                    {{ $adminItem['label'] }}
                                </flux:sidebar.item>
                            @endif
                        @endforeach
                    </flux:sidebar.group>
                @endhasanyrole
            </flux:sidebar.nav>

            {{--
            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>
            --}}

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="portal-mobile-header lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <span class="text-sm font-semibold text-blue-600 dark:text-blue-300">Riebeeck Village</span>
            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
