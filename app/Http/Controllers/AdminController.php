<?php

namespace App\Http\Controllers;

use App\Services\Administration;
use App\Services\SessionAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AdminController
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'page' => 'sometimes|integer|min:1|max:1000000',
            'area' => 'nullable|integer|min:1', 'areas_page' => 'sometimes|integer|min:1|max:1000000']);
        $q = trim((string) $request->query('q'));
        $area = $request->integer('area');
        $pattern = '%'.strtr($q, ['!' => '!!', '_' => '!_', '%' => '!%']).'%';
        $users = DB::table('users as u')->join('roles as r', 'r.id', '=', 'u.role_id')
            ->leftJoin('areas as a', 'a.id', '=', 'u.area_id')
            ->select('u.id', 'u.name', 'u.email', 'u.active', 'r.name as role', 'a.name as area')
            ->when($q !== '', fn ($b) => $b->whereRaw("(u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')", [$pattern, $pattern]))
            ->when($area, fn ($b) => $b->where(function ($filter) use ($area) {
                $filter->where('u.area_id', $area)->orWhereIn('u.id', DB::table('area_manager')->where('area_id', $area)->select('user_id'));
            }))
            ->orderBy('u.name')->orderBy('u.id')->paginate(10)->appends(array_filter(compact('q', 'area'), fn ($v) => $v !== 0));
        $managed = DB::table('area_manager as m')->join('areas as a', 'a.id', '=', 'm.area_id')
            ->whereIn('m.user_id', $users->pluck('id'))->orderBy('a.name')->get(['m.user_id', 'a.name'])->groupBy('user_id');
        $areas = DB::table('areas')->orderBy('name')->paginate(10, ['*'], 'areas_page')->fragment('areas');
        $selected = $area ? DB::table('areas')->where('id', $area)->value('name') : null;

        return view('sfm.admin.index', compact('users', 'areas', 'managed', 'q', 'selected', 'area'));
    }

    public function user(?int $id = null)
    {
        $item = $id ? DB::table('users')->where('id', $id)->first(['id', 'name', 'email', 'active', 'role_id', 'area_id']) : null;
        abort_if($id !== null && ! $item, 404);
        $selected = $item?->area_id ? [$item->area_id]
            : ($item ? DB::table('area_manager')->where('user_id', $id)->pluck('area_id')->all() : []);
        $areas = DB::table('areas')->where('active', true)->orderBy('name')->get();
        $roles = DB::table('roles')->orderBy('id')->get();

        return view('sfm.admin.user', compact('item', 'selected', 'areas', 'roles'));
    }

    public function saveUser(Request $request, ?int $id = null)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'string', 'email:filter', 'max:255', Rule::unique('users')->ignore($id)],
            'role_id' => 'required|integer|in:1,2,3,4',
            'active' => 'required|boolean',
            'areas' => 'sometimes|array|max:500',
            'areas.*' => 'integer|min:1|distinct',
            'password' => [$id === null ? 'required' : 'nullable', 'string', 'confirmed', 'min:14', 'max:72',
                function ($key, $value, $fail) {
                    if ($value === null) { return; }
                    if (! is_string($value) || strlen($value) > 72 || trim($value) !== $value || str_contains($value, chr(0))) {
                        $fail('La contraseña admite hasta 72 bytes y no puede tener espacios externos.');
                    }
                }],
        ], [
            'name.*' => 'Escribe un nombre de hasta 100 caracteres.',
            'email.unique' => 'Ese correo ya está registrado.', 'email.*' => 'Escribe un correo válido.',
            'role_id.*' => 'Selecciona un rol válido.', 'active.*' => 'Selecciona el estado.',
            'areas.*.*' => 'Comprueba las áreas seleccionadas.', 'areas.array' => 'Selección de áreas inválida.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.*' => 'Usa al menos 14 caracteres y un máximo de 72 bytes.',
        ]);
        try {
            $saved = Administration::saveUser($request, $data, $id);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'El correo o la asignación ya existe.']);
        }
        if ($id === (int) $request->user()->id && isset($data['password'])) {
            SessionAccess::clear($request);

            return redirect('/login')->with('success', 'Contraseña actualizada. Vuelve a ingresar.');
        }

        return $request->expectsJson() ? response()->json(['id' => $saved], $id ? 200 : 201)
            : redirect('/admin')->with('ok', 'Usuario guardado.');
    }

    public function area(?int $id = null)
    {
        $item = $id ? DB::table('areas')->where('id', $id)->first() : null;
        abort_if($id !== null && ! $item, 404);

        return view('sfm.admin.area', compact('item'));
    }

    public function saveArea(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('areas')->ignore($id)],
            'active' => 'required|boolean',
        ], ['name.unique' => 'El nombre de área ya existe.', 'name.*' => 'Escribe un nombre de hasta 100 caracteres.',
            'active.*' => 'Selecciona el estado.']);
        try {
            $saved = Administration::saveArea($request, $data, $id);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'El nombre de área ya existe.']);
        }

        return $request->expectsJson() ? response()->json(['id' => $saved], $id ? 200 : 201)
            : redirect('/admin#areas')->with('ok', 'Área guardada.');
    }
}
