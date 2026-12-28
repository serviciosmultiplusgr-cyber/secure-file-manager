<?php

namespace App\Http\Controllers;

use App\Policies\AuditPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class AuditController
{
    private const ZONE = 'America/Guatemala';
    private const ACTIONS = [
        'login' => 'Inicio de sesión', 'login_failed' => 'Inicio fallido', 'logout' => 'Cierre de sesión',
        'upload' => 'Carga', 'download' => 'Descarga', 'delete' => 'Eliminación',
        'denied_download' => 'Descarga denegada', 'denied_delete' => 'Eliminación denegada',
        'denied_upload' => 'Carga denegada',
        'user_created' => 'Usuario creado', 'user_updated' => 'Usuario editado',
        'user_enabled' => 'Usuario activado', 'user_disabled' => 'Usuario desactivado',
        'password_reset' => 'Contraseña restablecida',
        'area_created' => 'Área creada', 'area_updated' => 'Área editada',
        'area_enabled' => 'Área activada', 'area_disabled' => 'Área desactivada',
    ];

    public function __invoke(Request $request)
    {
        if (! AuditPolicy::allowed($request->user())) {
            $message = 'Tu rol no permite consultar el historial.';

            return $request->expectsJson() ? response()->json(compact('message'), 403)
                : response()->view('sfm.unavailable', compact('message'), 403);
        }
        $query = AuditPolicy::visible($request->user());
        $actions = self::ACTIONS;
        $validator = Validator::make($request->query(), [
            'action' => ['nullable', 'string', Rule::in(array_keys($actions))],
            'q' => 'nullable|string|max:160',
            'from' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9999-12-30',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9999-12-30',
            'page' => 'sometimes|integer|min:1|max:1000000',
        ]);
        if ($validator->fails()) {
            return $this->invalid($request, 'Verifica la acción, las fechas, la página y la búsqueda (máximo 160 caracteres).');
        }
        $filters = $validator->validated();
        unset($filters['page']);
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        if ($from && $to && $to < $from) {
            return $this->invalid($request, 'La fecha final debe ser igual o posterior a la inicial.');
        }
        if ($from) {
            $query->where('created_at', '>=', CarbonImmutable::parse($from, self::ZONE)->startOfDay()->utc());
        }
        if ($to) {
            $query->where('created_at', '<', CarbonImmutable::parse($to, self::ZONE)->startOfDay()->addDay()->utc());
        }
        if ($filters['action'] ?? null) {
            $query->where('action', $filters['action']);
        }
        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $pattern = '%'.strtr($term, ['!' => '!!', '_' => '!_', '%' => '!%']).'%';
            $query->where(function (Builder $match) use ($pattern) {
                $match->whereRaw("user_snapshot LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("file_snapshot LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("admin_subject LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("request_id LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $groups = (clone $query)->selectRaw('action, COUNT(*) AS total')->groupBy('action')->pluck('total', 'action');
        $counts = [
            'Eventos' => $groups->sum(),
            'Descargas' => (int) $groups->get('download', 0),
            'Inicios fallidos' => (int) $groups->get('login_failed', 0),
            'Accesos denegados' => $groups->filter(fn ($n, $key) => str_starts_with($key, 'denied_'))->sum(),
        ];
        $events = $query->select('id', 'created_at', 'action', 'user_snapshot', 'role_snapshot', 'area_snapshot',
            'admin_subject', 'file_snapshot', 'document_id', 'ip_address', 'request_id')
            ->orderByDesc('id')->paginate(15, ['*'], 'page', null, $counts['Eventos'])->appends($filters);
        foreach ($events as $event) {
            $event->local_time = CarbonImmutable::parse($event->created_at, 'UTC')->setTimezone(self::ZONE)->format('d/m/Y H:i:s');
            $event->label = $actions[$event->action] ?? $event->action;
        }

        return $request->expectsJson() ? response()->json(compact('counts', 'events'))
            : view('sfm.audit', compact('actions', 'filters', 'counts', 'events'));
    }

    private function invalid(Request $request, string $message)
    {
        return $request->expectsJson() ? response()->json(compact('message'), 422)
            : redirect('/historial')->withErrors(['filters' => $message]);
    }
}
