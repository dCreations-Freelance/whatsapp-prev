<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardMetricsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardMetricsService $metrics) {}

    public function index(): View
    {
        $metrics = $this->metrics->collect();
        $recentOrders = $this->metrics->recentPendingOrders();
        $recentMessages = $this->metrics->recentMessages();

        return view('dashboard', [
            'metrics' => $metrics,
            'recentOrders' => $recentOrders,
            'recentMessages' => $recentMessages,
        ]);
    }
}
