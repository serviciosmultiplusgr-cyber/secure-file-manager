<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class HealthProbe
{
    public function run(): array
    {
        $result = [];
        foreach (['database', 'storage'] as $check) {
            try {
                $result[$check] = $this->$check();
            } catch (Throwable) {
                $result[$check] = false;
            }
        }

        return $result;
    }

    protected function database(): bool
    {
        // Requiere conexión y la columna que usa SessionAudit desde el PR 5.
        DB::table('audit_logs')->select('admin_subject')->limit(1)->whereRaw('1 = 0')->get();

        return true;
    }

    protected function storage(): bool
    {
        $root = storage_path('app/sfm-private');
        if (! is_dir($root) || is_link($root)) {
            return false;
        }
        $disk = DocumentFile::disk();
        $key = '.probe-'.Str::uuid();
        $value = Str::random(32);
        try {
            $ok = $disk->put($key, $value, 'private') && $disk->get($key) === $value;
        } finally {
            $removed = $disk->delete($key);
        }

        return $ok && $removed;
    }
}
