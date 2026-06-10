<x-guest-layout>
    <div class="mb-8">
        <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Acceso privado</span>
        <h2 class="mt-5 text-4xl font-semibold tracking-tight text-slate-950">Iniciar sesion</h2>
        <p class="mt-3 text-base leading-7 text-slate-500">Accede con el usuario que te haya asignado un administrador.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Correo electronico" />
            <x-text-input id="email" class="mt-2 block h-12 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="admin@empresa.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5">
            <x-input-label for="password" value="Contrasena" />

            <x-text-input id="password" class="mt-2 block h-12 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password"
                            placeholder="Tu contrasena" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-5 flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-slate-900 shadow-sm focus:ring-slate-500" name="remember">
                <span class="ms-2 text-sm text-slate-600">Recordarme</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-slate-600 underline underline-offset-4 rounded-md hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-500" href="{{ route('password.request') }}">
                    He olvidado mi contrasena
                </a>
            @endif
        </div>

        <div class="mt-8">
            <x-primary-button class="w-full justify-center py-3">
                Entrar
            </x-primary-button>
        </div>

        <div class="mt-7 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-600">
            Si necesitas acceso, solicita el alta al administrador de la plataforma.
        </div>
    </form>
</x-guest-layout>
