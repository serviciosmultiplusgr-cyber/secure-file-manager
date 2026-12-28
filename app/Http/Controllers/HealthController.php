<?php

namespace App\Http\Controllers;

use App\Services\HealthProbe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HealthController
{
    public function __invoke(Request $request, HealthProbe $probe): JsonResponse
    {
        $checks = $probe->run();
        $request->attributes->set('sfm_checks', $checks);
        $ok = $checks['database'] && $checks['storage'];

        return response()->json(['status' => $ok ? 'ok' : 'unavailable'], $ok ? 200 : 503);
    }
}
