<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json([
            'users_total' => 0,
            'subscriptions_active' => 0,
            'ai_queries_today' => 0,
            'message' => 'Placeholder — connect analytics in later stages.',
        ]);
    }
}
