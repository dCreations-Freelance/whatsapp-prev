<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-slate-100 text-slate-900">
    <div class="min-h-screen lg:grid lg:grid-cols-[17rem_1fr]">
        <aside class="border-r border-slate-200 bg-white">
            <div class="flex h-16 items-center border-b border-slate-200 px-6">
                <a href="{{ route('dashboard') }}" class="text-lg font-semibold tracking-tight text-slate-950">
                    Preventa IA
                </a>
            </div>

            <nav class="space-y-1 px-3 py-4 text-sm font-medium">
                @php
                    $items = [
                        ['route' => 'dashboard', 'label' => 'Dashboard'],
                        ['route' => 'clients.index', 'label' => 'Clientes'],
                        ['route' => 'orders.index', 'label' => 'Pedidos'],
                        ['route' => 'messages.index', 'label' => 'Mensajes'],
                        ['route' => 'import.index', 'label' => 'Importar'],
                    ];

                    if (auth()->user()->role === 'admin') {
                        $items[] = ['route' => 'settings.index', 'label' => 'Configuracion'];
                        $items[] = ['route' => 'users.index', 'label' => 'Usuarios'];
                        $items[] = ['route' => 'logs.index', 'label' => 'Logs'];
                    }
                @endphp

                @foreach ($items as $item)
                    @php
                        $parts = explode('.', $item['route']);
                        $pattern = $parts[0] . '.*';
                        $isActive = $parts[0] === 'dashboard'
                            ? request()->routeIs('dashboard')
                            : request()->routeIs($pattern);
                    @endphp
                    <a href="{{ route($item['route']) }}" @class([
                        'block rounded-lg px-3 py-2',
                        'bg-slate-950 text-white' => $isActive,
                        'text-slate-700 hover:bg-slate-100 hover:text-slate-950' => !$isActive,
                    ])>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="min-w-0">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-6">
                <form method="GET" action="{{ route('search.index') }}" class="w-full max-w-md">
                    <label for="global-search" class="sr-only">Buscar</label>
                    <input
                        type="search"
                        name="q"
                        id="global-search"
                        value="{{ request('q') }}"
                        placeholder="Buscar cliente, pedido o telefono..."
                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:bg-white focus:ring-indigo-500"
                    >
                </form>

                <div class="ml-6 flex items-center gap-4 text-sm">
                    <span class="font-medium text-slate-700">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-slate-500 hover:text-slate-950" type="submit">Salir</button>
                    </form>
                </div>
            </header>

            @isset($header)
                <section class="border-b border-slate-200 bg-white px-6 py-6">
                    {{ $header }}
                </section>
            @endisset

            <main class="p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>

</html>