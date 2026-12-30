<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HouseholdInvitation;
use App\Models\ResidentApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Packages\Households\Models\Household;
use Packages\Incidents\Models\IncidentReport;
use Packages\Occupancy\Models\Occupancy;
use Packages\Posts\Models\CommunityPost;
use Packages\Properties\Models\Property;
use Packages\Queries\Models\QueryTicket;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Pending;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $active = Occupancy::whereNull('end_date');
        $owners = (clone $active)->where('household_role', 'resident_owner');
        $tenants = (clone $active)->where('household_role', 'primary_tenant');
        $nonResidents = ResidentApplication::where('status', 'approved')->where('occupancy_type', 'owner')
            ->whereIn('owner_residence', ['rented', 'vacant', 'other'])
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('ownerships')->whereColumn('owner_id', 'resident_applications.user_id')
                    ->whereColumn('ownerships.property_id', 'resident_applications.property_id')->whereNull('end_date')->whereNull('deleted_at');
            });
        $vacant = (clone $nonResidents)->where('owner_residence', 'vacant')->whereNotIn('property_id', (clone $active)->select('property_id'));

        return view('admin.dashboard', [
            'residencyStats' => [
                'Owner-occupied properties' => (clone $owners)->distinct()->count('property_id'),
                'Tenant-occupied properties' => (clone $tenants)->distinct()->count('property_id'),
                'Reported vacant' => (clone $vacant)->distinct()->count('property_id'),
                'Non-resident owners' => $nonResidents->distinct()->count('user_id'),
                'Additional residents' => (clone $active)->whereIn('household_role', ['tenant_member', 'owner_member'])->count(),
                'Pending invitations' => HouseholdInvitation::pending()->count(),
                'Unclassified active records' => (clone $active)->whereNull('household_role')->count(),
                'Properties needing review' => Property::whereNotIn('id', $owners->select('property_id'))
                    ->whereNotIn('id', $tenants->select('property_id'))->whereNotIn('id', $vacant->select('property_id'))->count(),
            ],
            'usersCount' => User::count(),
            'rolesCount' => Role::count(),
            'propertiesCount' => Property::count(),
            'householdsCount' => Household::count(),
            'postsCount' => CommunityPost::count(),
            'publicPostsCount' => CommunityPost::where('visibility', 'public')->count(),
            'queriesCount' => QueryTicket::count(),
            'incidentsCount' => IncidentReport::count(),
            'vehiclesPendingCount' => VehicleTagApplication::where('state', Pending::$name)->count(),
            'residentApplicationsPendingCount' => ResidentApplication::where('status', 'pending')->count(),
        ]);
    }
}
