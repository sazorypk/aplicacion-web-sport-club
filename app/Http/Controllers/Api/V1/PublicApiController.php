<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sede;
use App\Services\PublicApiService;
use Illuminate\Http\JsonResponse;

class PublicApiController extends Controller
{
    public function __construct(private readonly PublicApiService $publicApiService) {}

    /**
     * List Colombian departments retrieved from API Colombia via backend cache.
     */
    public function departamentos(): JsonResponse
    {
        $result = $this->publicApiService->getColombianDepartments();

        return response()->json($result, $result['available'] ? 200 : 503);
    }

    /**
     * Get current weather for a Sport Club sede using Open-Meteo.
     */
    public function climaSede(Sede $sede): JsonResponse
    {
        $result = $this->publicApiService->getWeatherForSede($sede);

        return response()->json($result, $result['available'] ? 200 : 503);
    }
}
