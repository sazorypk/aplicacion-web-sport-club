<?php

namespace App\Http\Controllers;

use App\Services\DashboardData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Panel del miembro con su membresía, sus pagos y sus últimos registros.
     * El administrador ve aquí solo el acceso al panel maestro.
     */
    public function __invoke(Request $request, DashboardData $dashboardData): View
    {
        $user = $request->user();

        return view('dashboard', [
            'dashboard' => $user->role === 'master' ? null : $dashboardData->forMember($user),
        ]);
    }
}
