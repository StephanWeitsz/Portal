<?php

$modules = [
    'households' => ['view', 'create', 'update', 'delete'],
    'properties' => ['view', 'create', 'update', 'delete'],
    'ownerships' => ['view', 'create', 'update', 'delete', 'approve'],
    'occupancy' => ['view', 'create', 'update', 'delete', 'approve'],
    'finance' => ['view', 'create', 'update', 'delete', 'import', 'export', 'approve'],
    'posts' => ['view', 'create', 'update', 'delete', 'approve'],
    'marketplace' => ['view', 'create', 'update', 'delete', 'approve'],
    'rules' => ['view', 'create', 'update', 'delete', 'approve'],
    'vehicles' => ['view', 'create', 'update', 'delete', 'approve'],
    'queries' => ['view', 'create', 'update', 'delete', 'assign', 'close'],
    'incidents' => ['view', 'create', 'update', 'delete', 'assign', 'close'],
    'events' => ['view', 'create', 'update', 'delete', 'approve'],
    'notifications' => ['view', 'create', 'update', 'delete', 'send'],
    'compliance' => ['view', 'create', 'update', 'delete', 'approve'],
    'documents' => ['view', 'create', 'update', 'delete', 'approve'],
    'committee' => ['view', 'create', 'update', 'delete', 'assign'],
    'audit' => ['view'],
    'analytics' => ['view'],
];

return [
    'guard' => 'web',

    'roles' => [
        'super-admin' => 'Super Admin',
        'managing-agent' => 'Managing Agent',
        'hoa-admin' => 'HOA Admin',
        'committee-member' => 'Committee Member',
        'resident' => 'Resident',
    ],

    'committee_portfolios' => [
        'chairman' => 'Chairman',
        'vic-chairman' => 'vicChairman',
        'finance' => 'Finance',
        'Comunity Relations' => 'Community Relations',
        'maintenance' => 'Maintenance',
        'security & technology' => 'Security & Technology',
        'recruitment' => 'Recruitment',
        'communications' => 'Communications',
        'gardens' => 'Gardens',
    ],

    'modules' => $modules,

    'role_permissions' => [
        'super-admin' => ['*'],

        'managing-agent' => [
            'households.view', 'households.create', 'households.update', 'households.delete',
            'properties.view', 'properties.create', 'properties.update', 'properties.delete',
            'ownerships.view', 'ownerships.create', 'ownerships.update', 'ownerships.approve',
            'occupancy.view', 'occupancy.create', 'occupancy.update', 'occupancy.approve',
            'finance.view', 'finance.create', 'finance.update', 'finance.import', 'finance.export', 'finance.approve',
            'posts.view', 'posts.create', 'posts.update', 'posts.delete', 'posts.approve',
            'marketplace.view', 'marketplace.update', 'marketplace.approve',
            'rules.view', 'rules.create', 'rules.update', 'rules.delete', 'rules.approve',
            'vehicles.view', 'vehicles.create', 'vehicles.update', 'vehicles.delete', 'vehicles.approve',
            'queries.view', 'queries.create', 'queries.update', 'queries.assign', 'queries.close',
            'incidents.view', 'incidents.create', 'incidents.update', 'incidents.assign', 'incidents.close',
            'events.view', 'events.create', 'events.update', 'events.delete', 'events.approve',
            'notifications.view', 'notifications.create', 'notifications.send',
            'compliance.view', 'compliance.create', 'compliance.update', 'compliance.approve',
            'documents.view', 'documents.create', 'documents.update', 'documents.delete', 'documents.approve',
            'committee.view', 'committee.create', 'committee.update', 'committee.assign',
            'audit.view',
            'analytics.view',
            'resident-applications.view', 'resident-applications.approve',
        ],

        'hoa-admin' => [
            'households.view', 'households.create', 'households.update',
            'properties.view', 'properties.create', 'properties.update',
            'ownerships.view', 'ownerships.update', 'ownerships.approve',
            'occupancy.view', 'occupancy.update', 'occupancy.approve',
            'finance.view', 'finance.export', 'finance.approve',
            'posts.view', 'posts.create', 'posts.update', 'posts.approve',
            'marketplace.view', 'marketplace.approve',
            'rules.view', 'rules.create', 'rules.update', 'rules.approve',
            'vehicles.view', 'vehicles.update', 'vehicles.approve',
            'queries.view', 'queries.update', 'queries.assign', 'queries.close',
            'incidents.view', 'incidents.update', 'incidents.assign', 'incidents.close',
            'events.view', 'events.create', 'events.update', 'events.approve',
            'notifications.view', 'notifications.send',
            'compliance.view', 'compliance.update', 'compliance.approve',
            'documents.view', 'documents.create', 'documents.update', 'documents.approve',
            'committee.view', 'committee.assign',
            'audit.view',
            'analytics.view',
            'resident-applications.view', 'resident-applications.approve',
        ],

        'committee-member' => [
            'households.view',
            'properties.view',
            'ownerships.view',
            'occupancy.view', 'occupancy.create',
            'finance.view',
            'posts.view', 'posts.create', 'posts.update',
            'rules.view',
            'vehicles.view', 'vehicles.approve',
            'queries.view', 'queries.update', 'queries.close',
            'incidents.view', 'incidents.update', 'incidents.close',
            'events.view', 'events.create', 'events.update',
            'compliance.view', 'compliance.update',
            'documents.view', 'documents.create',
            'committee.view',
        ],

        'resident' => [
            'households.view',
            'properties.view',
            'ownerships.view',
            'occupancy.view',
            'finance.view',
            'posts.view',
            'marketplace.view', 'marketplace.create', 'marketplace.update',
            'rules.view',
            'vehicles.view', 'vehicles.create', 'vehicles.update',
            'queries.view', 'queries.create', 'queries.update',
            'incidents.view', 'incidents.create', 'incidents.update',
            'events.view',
            'notifications.view',
            'documents.view',
        ],
    ],

    'permissions' => collect($modules)
        ->flatMap(fn (array $actions, string $module) => collect($actions)->map(fn (string $action) => "{$module}.{$action}"))
        ->merge(['resident-applications.view', 'resident-applications.approve'])
        ->values()
        ->all(),
];
