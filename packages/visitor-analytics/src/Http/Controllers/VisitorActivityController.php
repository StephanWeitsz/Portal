<?php

namespace Universal\VisitorAnalytics\Http\Controllers;

use Illuminate\Routing\Controller;
use Universal\VisitorAnalytics\Models\VisitorSession;
use Universal\VisitorAnalytics\Services\VisitorAnalyticsService;

class VisitorActivityController extends Controller
{
    public function __invoke(VisitorSession $visitorSession, VisitorAnalyticsService $analytics)
    {
        return view('visitor-analytics::visitor', [
            'visitorSession' => $visitorSession->load('user:id,name,email'),
            'journey' => $analytics->visitorJourney($visitorSession),
        ]);
    }
}
