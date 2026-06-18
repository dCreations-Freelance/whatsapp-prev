<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(function (Request $request, $next) {
                if ($request->user()->role !== 'admin') {
                    abort(403, 'Solo los administradores pueden gestionar usuarios.');
                }

                return $next($request);
            }),
        ];
    }

    public function index(): View
    {
        $users = User::orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return redirect()->route('users.index')
            ->with('status', 'Usuario creado correctamente.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if ($data['password'] ?? null) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')
            ->with('status', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->email === 'admin@preventa.test') {
            return redirect()->route('users.index')
                ->with('error', 'No se puede eliminar el administrador principal.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('status', 'Usuario eliminado correctamente.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->email === 'admin@preventa.test') {
            return redirect()->route('users.index')
                ->with('error', 'No se puede desactivar el administrador principal.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return redirect()->back()
            ->with('status', $user->is_active ? 'Usuario activado.' : 'Usuario desactivado.');
    }
}
