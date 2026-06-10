<x-app-layout>
    <x-slot name="header">
        <div class="flex items-end justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950">Editar usuario</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $user->name }}</p>
            </div>
            <a href="{{ route('users.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">&larr; Volver al listado</a>
        </div>
    </x-slot>

    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ route('users.update', $user) }}" class="p-6 space-y-6">
            @csrf
            @method('PATCH')

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <x-input-label for="name" value="Nombre" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="email" value="Correo electronico" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="password" value="Nueva contrasena (dejar vacio para mantener la actual)" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="role" value="Rol" />
                    <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        <option value="operator" @selected(old('role', $user->role) === 'operator')>Operador</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrador</option>
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-1" />
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                    <x-input-label for="is_active" value="Usuario activo" />
                </div>
            </div>

            <div class="flex items-center gap-3 border-t border-slate-100 pt-6">
                <x-primary-button>Actualizar usuario</x-primary-button>
                <a href="{{ route('users.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">Cancelar</a>
            </div>
        </form>
    </section>
</x-app-layout>
