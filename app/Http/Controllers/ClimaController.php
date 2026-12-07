<?php

namespace App\Http\Controllers;

use App\Models\Sede;
use App\Services\PublicApiService;
use Illuminate\View\View;

class ClimaController extends Controller
{
    public function __construct(private readonly PublicApiService $publicApiService) {}

    /**
     * Muestra el clima actual de cada sede activa con la misma fuente que usa la API (/sedes/{id}/clima).
     */
    public function index(): View
    {
        $reportes = Sede::where('is_active', true)->orderBy('name')->get()
            ->map(fn (Sede $sede) => $this->publicApiService->getWeatherForSede($sede));

        return view('clima.index', ['reportes' => $reportes]);
    }
}
