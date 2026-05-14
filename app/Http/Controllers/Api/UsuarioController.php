<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles')
            ->where('estado', 1);

        if ($request->filled('buscar')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->buscar . '%')
                  ->orWhere('email', 'like', '%' . $request->buscar . '%');
            });
        }

        if ($request->filled('rol')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->rol);
            });
        }

        $usuarios = $query->latest()->paginate(10);

        $usuarios->getCollection()->transform(function ($user) {
            return [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'estado' => $user->estado,
                'roles' => $user->getRoleNames(),
                'created_at' => $user->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $usuarios,
        ]);
    }

    public function store(Request $request)
    {
        $usuarioAutenticado = $request->user();

        $rolesPermitidos = $usuarioAutenticado->hasRole('SUPER ADMIN')
            ? ['ADMIN', 'RECEPCIONISTA', 'HUESPED']
            : ['RECEPCIONISTA', 'HUESPED'];

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'rol' => ['required', Rule::in($rolesPermitidos)],
        ]);

        $rol = Role::where('name', $request->rol)->first();

        if (! $rol) {
            return response()->json([
                'success' => false,
                'message' => 'El rol seleccionado no existe.',
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'estado' => 1,
        ]);

        $user->assignRole($request->rol);

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado correctamente.',
            'data' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'estado' => $user->estado,
                'roles' => $user->getRoleNames(),
            ],
        ], 201);
    }

    public function show(User $usuario)
    {
        if ($usuario->estado != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $usuario->getKey(),
                'name' => $usuario->name,
                'email' => $usuario->email,
                'estado' => $usuario->estado,
                'roles' => $usuario->getRoleNames(),
            ],
        ]);
    }

    public function update(Request $request, User $usuario)
    {
        $usuarioAutenticado = $request->user();

        if ($usuarioAutenticado->getKey() === $usuario->getKey() &&
            $request->filled('rol') &&
            ! $usuario->hasRole($request->rol)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes cambiar tu propio rol.',
            ], 403);
        }

        if (! $usuarioAutenticado->hasRole('SUPER ADMIN') && $usuario->hasRole('SUPER ADMIN')) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes modificar el rol de un SUPER ADMIN.',
            ], 403);
        }

        $rolesPermitidos = $usuarioAutenticado->hasRole('SUPER ADMIN')
            ? ['ADMIN', 'RECEPCIONISTA', 'HUESPED']
            : ['RECEPCIONISTA', 'HUESPED'];

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($usuario->getKey())],
            'password' => ['nullable', 'min:8'],
            'rol' => ['required', Rule::in($rolesPermitidos)],
        ]);

        $datos = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $datos['password'] = Hash::make($request->password);
        }

        $usuario->update($datos);

        $usuario->syncRoles([$request->rol]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente.',
            'data' => [
                'id' => $usuario->getKey(),
                'name' => $usuario->name,
                'email' => $usuario->email,
                'estado' => $usuario->estado,
                'roles' => $usuario->getRoleNames(),
            ],
        ]);
    }

    public function destroy(User $usuario)
    {
        $usuarioAutenticado = request()->user();

        if ($usuarioAutenticado->getKey() === $usuario->getKey()) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes darte de baja a ti mismo.',
            ], 403);
        }

        if ($usuario->hasRole('SUPER ADMIN')) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede dar de baja a un SUPER ADMIN.',
            ], 403);
        }

        $usuario->update([
            'estado' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Usuario dado de baja correctamente.',
        ]);
    }
}