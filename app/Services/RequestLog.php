<?php

namespace App\Services;

use Illuminate\Http\Request;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Throwable;

final class RequestLog
{
    public static function record(Request $request, int $status, int $start): void
    {
        $id = $request->attributes->get('request_id');
        try {
            $handler = new RotatingFileHandler(storage_path('logs/sfm-http.log'),
                config('observability.daily_files', 14), Level::Info, true, 0600, true);
            $handler->setFormatter(new JsonFormatter());
            $logger = new Logger('sfm', [$handler]);
            $level = $status >= 500 ? Level::Error : ($status >= 400 ? Level::Warning : Level::Info);
            // Lista cerrada. No copiar URL, parámetros, cuerpo, cookies ni excepciones.
            $context = [
                'request_id' => $id, 'method' => $request->method(),
                'route' => $request->route()?->uri() ?? 'unmatched',
                'status' => $status, 'ms' => round((hrtime(true) - $start) / 1e6, 2),
            ];
            if ($request->attributes->has('sfm_checks')) {
                $context['checks'] = $request->attributes->get('sfm_checks');
            }
            $logger->log($level, 'http', $context);
            $logger->close();
        } catch (Throwable) {
            // Evita repetir una operación ya confirmada por un fallo del registro técnico.
            error_log('sfm_request_log_failed request_id='.$id);
        }
    }
}
