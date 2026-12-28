<?php

namespace App\Http\Controllers;

use App\Policies\DocumentPolicy;
use App\Services\DocumentFile;
use App\Services\SessionAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class DocumentController
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:160', 'page' => 'sometimes|integer|min:1|max:1000000']);
        $q = trim((string) $request->query('q'));
        $policy = DocumentPolicy::forUser($request->user());
        $areas = $policy->areas;
        $global = $policy->role === DocumentPolicy::ADMIN;
        $docs = $policy->documents()
            ->select('id', 'original_name', 'size', 'created_at', 'area_id')
            ->selectSub(DB::table('areas')->select('name')->whereColumn('areas.id', 'documents.area_id'), 'area')
            ->selectSub(DB::table('users')->select('name')->whereColumn('users.id', 'documents.user_id'), 'owner')
            ->when($q !== '', fn ($b) => $b->whereRaw("original_name LIKE ? ESCAPE '!'", ['%'.strtr($q, ['!' => '!!', '_' => '!_', '%' => '!%']).'%']))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(10)->appends(['q' => $q]);
        $allowed = $policy->documents(true)->whereIn('id', $docs->pluck('id'))->pluck('id');
        foreach ($docs as $doc) {
            $doc->can_delete = $allowed->containsStrict($doc->id);
        }

        return $request->expectsJson() ? response()->json($docs)
            : view('sfm.documents', compact('docs', 'areas', 'global', 'q'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['file' => 'required|file|max:20480', 'area_id' => 'nullable|integer'], [
            'file.required' => 'Selecciona un archivo.', 'file.uploaded' => 'No se pudo cargar. Verifica el límite de PHP.',
            'file.max' => 'El límite es 20 MiB.',
            'area_id.integer' => 'Área inválida.',
        ]);
        $policy = DocumentPolicy::forUser($request->user());
        $area = isset($data['area_id']) ? (int) $data['area_id'] : (count($policy->areas) === 1 ? array_key_first($policy->areas) : null);
        if (! $policy->canUpload($area)) {
            return $this->deny($request, null, 'upload');
        }
        $file = $data['file'];
        $doc = (object) (DocumentFile::inspect($file) + [
            'id' => (string) Str::uuid(), 'stored_name' => (string) Str::uuid(),
            'user_id' => $policy->actor, 'area_id' => $area, 'owner_role_id' => $policy->role,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $disk = DocumentFile::disk();
        try {
            $disk->putFileAs('', $file, $doc->stored_name);
            DB::transaction(function () use ($request, $doc) {
                DB::table('documents')->insert((array) $doc);
                SessionAudit::write($request, 'upload', $request->user(), document: $doc);
            });
        } catch (Throwable $e) {
            report($e);
            $disk->delete($doc->stored_name);
            abort(503, 'Carga no disponible.');
        }

        return $request->expectsJson() ? response()->json(['id' => $doc->id], 201)
            : redirect('/archivos')->with('ok', 'Archivo guardado.');
    }

    public function download(Request $request, string $id)
    {
        $doc = DocumentPolicy::forUser($request->user())->documents()->where('id', $id)->first();
        if (! $doc) {
            return $this->deny($request, $id, 'download');
        }
        $disk = DocumentFile::disk();
        if (! $disk->exists($doc->stored_name)) {
            abort(503, 'Archivo temporalmente no disponible.');
        }
        $stream = $disk->readStream($doc->stored_name);
        SessionAudit::write($request, 'download', $request->user(), document: $doc);

        return response()->streamDownload(static function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $doc->original_name, ['Content-Type' => 'application/octet-stream']);
    }

    public function destroy(Request $request, string $id)
    {
        $deleted = DB::transaction(function () use ($request, $id) {
            $doc = DocumentPolicy::forUser($request->user())->documents(true)->where('id', $id)->lockForUpdate()->first();
            if (! $doc) {
                return false;
            }
            DB::table('documents')->where('id', $id)->update([
                'deleted_at' => now(), 'deleted_by' => $request->user()->id, 'updated_at' => now(),
            ]);
            SessionAudit::write($request, 'delete', $request->user(), document: $doc);

            return true;
        });
        if (! $deleted) {
            return $this->deny($request, $id, 'delete');
        }

        return $request->expectsJson() ? response()->noContent()
            : redirect('/archivos')->with('ok', 'Archivo eliminado.');
    }

    private function deny(Request $request, ?string $id, string $operation)
    {
        SessionAudit::write($request, 'denied_'.$operation, $request->user(), target: $id);
        $message = $id ? 'Archivo no disponible.' : 'Selecciona un área autorizada.';
        $status = $id ? 404 : 403;

        return $request->expectsJson() ? response()->json(compact('message'), $status)
            : response()->view('sfm.unavailable', compact('message'), $status);
    }
}
