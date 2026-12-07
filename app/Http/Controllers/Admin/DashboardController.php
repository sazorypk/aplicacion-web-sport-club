<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardData;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * Panel maestro con los indicadores y gráficos de todo el club.
     */
    public function __invoke(DashboardData $dashboardData): View
    {
        return view('admin.dashboard', ['dashboard' => $dashboardData->forMaster()]);
    }
}
