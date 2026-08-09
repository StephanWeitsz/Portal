<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResidentApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Packages\Households\Models\Household;
use Packages\Incidents\Models\IncidentReport;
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
        return view('admin.dashboard', [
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
