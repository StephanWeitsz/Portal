@props(['title' => null, 'dashboard' => false])

@php
$heading = filled($title) ? $title : ($dashboard ? __('Dashboard') : __('Community portal'));
$section = match (true) {
$dashboard => ['dashboard', null, null],
request()->routeIs('vehicles.*', 'admin.vehicles.*') => ['vehicles', 'truck', __('Manage vehicle tags and enclosure access.')],
request()->routeIs('admin.resident-applications.*') => ['applications', 'clipboard-document-check', __('Welcome new residents to the village.')],
request()->routeIs('occupancy.*', 'household.*', 'admin.occupancy.*') => ['residents', 'users', __('Keep your community connected and resident details up to date.')],
request()->routeIs('properties.*', 'admin.properties.*') => ['properties', 'home-modern', __('Explore and manage the homes in your village.')],
request()->routeIs('households.*', 'admin.households.*') => ['households', 'home', __('The people and households that make your village home.')],
request()->routeIs('ownerships.*', 'admin.ownerships.*') => ['ownerships', 'key', __('Property ownership, organised and within reach.')],
request()->routeIs('queries.*') => ['queries', 'chat-bubble-left-right', __('A helping hand for your questions and requests.')],
request()->routeIs('incidents.*') => ['incidents', 'shield-check', __('Working together for a safer, well-cared-for community.')],
request()->routeIs('events.*') => ['events', 'calendar-days', __('Make time for what brings your community together.')],
request()->routeIs('admin.communications.*') => ['communications', 'megaphone', __('Keep your community informed and connected.')],
request()->routeIs('community.*', 'admin.posts.*') => ['community', 'megaphone', __('News, conversations, and updates from around the village.')],
request()->routeIs('marketplace.*') => ['marketplace', 'shopping-bag', __('Discover what your neighbours have to offer.')],
request()->routeIs('rules.*', 'admin.rules.*') => ['rules', 'book-open', __('A shared understanding for better community living.')],
request()->routeIs('documents.*') => ['documents', 'folder-open', __('Community documents, organised and within reach.')],
request()->routeIs('finance.*') && request('tab') === 'payments' => ['payments', 'credit-card', __('Your community payments, all in one place.')],
request()->routeIs('finance.*') => ['finance', 'banknotes', __('A clear view of payments and community finances.')],
request()->routeIs('committee.*', 'admin.committee.*') => ['committee', 'user-group', __('Meet the people helping your community thrive.')],
request()->routeIs('visitor-analytics.*') => ['analytics', 'chart-bar', __('Understand how people find and use your community website.')],
request()->routeIs('profile.*') => ['profile', 'user-circle', __('Make your account feel at home.')],
request()->routeIs('security.*') => ['security', 'lock-closed', __('Keep your account protected and your access secure.')],
request()->routeIs('appearance.*') => ['appearance', 'swatch', __('Make the portal look and feel right for you.')],
request()->routeIs('notifications.*') => ['notifications', 'bell', __('Choose the updates that matter to you.')],
request()->routeIs('admin.users.*') => ['users', 'users', __('Manage the people with access to your community portal.')],
request()->routeIs('admin.roles.*') => ['roles', 'key', __('The right access for every member of your team.')],
request()->routeIs('admin.audit.*') => ['audit', 'clipboard-document-list', __('A clear record of changes across your community portal.')],
default => ['admin', 'squares-2x2', __('Everything you need to care for your community.')],
};

// Adjust the percentage to frame each image: 0% = top, 50% = centre, 100% = bottom.
$imageFocus = [
'dashboard' => 'center 55%',
'vehicles' => 'center 64%',
'applications' => 'center 65%',
'residents' => 'center 40%',
'properties' => 'center 55%',
'households' => 'center 70%',
'ownerships' => 'center 55%',
'queries' => 'center 35%',
'incidents' => 'center 65%',
'events' => 'center 65%',
'communications' => 'center 55%',
'community' => 'center 45%',
'marketplace' => 'center 55%',
'rules' => 'center 70%',
'documents' => 'center 78%',
'payments' => 'center 65%',
'finance' => 'center 55%',
'committee' => 'center 55%',
'analytics' => 'center 55%',
'profile' => 'center 55%',
'security' => 'center 55%',
'appearance' => 'center 55%',
'notifications' => 'center 55%',
'users' => 'center 55%',
'roles' => 'center 44%',
'audit' => 'center 55%',
'admin' => 'center 55%',
];

$focus = $imageFocus[$section[0]] ?? 'center 55%';
@endphp

<section @class(['portal-welcome', 'portal-section-banner'=> ! $dashboard]) aria-label="{{ $heading }}">
    <img src="{{ asset($dashboard ? 'images/hero/hero.png' : 'images/banners/'.$section[0].'.webp') }}" alt="" class="portal-welcome-image" fetchpriority="high" style="object-position: {{ $focus }}" />
    <div class="portal-welcome-content">
        <span class="portal-eyebrow">{{ __('Riebeeck Village HOA') }}</span>
        @if ($dashboard)
        {{ $slot }}
        @else
        <h1>{{ $heading }}</h1>
        <p>{{ $section[2] }}</p>
        @endif
    </div>
    @unless ($dashboard)
    <span class="portal-section-symbol" aria-hidden="true">
        <flux:icon :icon="$section[1]" variant="outline" />
    </span>
    @endunless
</section>