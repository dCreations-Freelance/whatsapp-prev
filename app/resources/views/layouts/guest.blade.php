@php
    $brandName = config('branding.name');
    $brandTagline = config('branding.tagline');
    $brandLogo = config('branding.logo');
    $brandColor = config('branding.primary_color');
    $brandSupportText = config('branding.support_text');
    $brandInitials = collect(explode(' ', $brandName))
        ->filter()
        ->map(fn ($word) => mb_substr($word, 0, 1))
        ->take(2)
        ->implode('');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $brandName }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,#e0f2fe,transparent_32%),linear-gradient(135deg,#f8fafc,#eef2ff)] px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto flex min-h-[calc(100vh-4rem)] w-full max-w-5xl items-center justify-center">
                <div class="grid w-full overflow-hidden rounded-[2rem] border border-white/70 bg-white/80 shadow-2xl shadow-slate-300/40 backdrop-blur xl:grid-cols-[1.05fr_0.95fr]">
                    <section class="relative hidden min-h-[620px] overflow-hidden p-10 text-white xl:flex xl:flex-col xl:justify-between" style="background: linear-gradient(135deg, {{ $brandColor }}, #020617);">
                        <div class="absolute -left-24 top-12 h-64 w-64 rounded-full bg-white/15 blur-3xl"></div>
                        <div class="absolute bottom-0 right-0 h-80 w-80 translate-x-20 translate-y-24 rounded-full bg-cyan-300/20 blur-3xl"></div>
                        <div class="absolute inset-0 opacity-15" style="background-image: linear-gradient(120deg, #ffffff 1px, transparent 1px); background-size: 34px 34px;"></div>

                        <div class="relative">
                            <div class="mb-10 inline-flex h-16 w-16 items-center justify-center rounded-3xl bg-white/15 text-xl font-bold shadow-2xl shadow-black/20 ring-1 ring-white/20">
                                {{ $brandInitials ?: 'P' }}
                            </div>
                            <p class="text-sm font-medium uppercase tracking-[0.3em] text-white/55">Panel interno</p>
                            <h1 class="mt-4 max-w-md text-5xl font-semibold tracking-tight">{{ $brandName }}</h1>
                            <p class="mt-5 max-w-md text-base leading-7 text-white/72">{{ $brandTagline }}</p>
                            <div class="mt-10 grid max-w-md gap-3 text-sm text-white/78">
                                <div class="rounded-2xl border border-white/10 bg-white/10 p-4 shadow-lg shadow-black/10 backdrop-blur">
                                    Acceso privado para equipos internos.
                                </div>
                                <div class="rounded-2xl border border-white/10 bg-white/10 p-4 shadow-lg shadow-black/10 backdrop-blur">
                                    Usuarios, permisos y accesos se gestionan desde administracion.
                                </div>
                            </div>
                        </div>

                        <p class="relative max-w-sm text-sm leading-6 text-white/60">{{ $brandSupportText }}</p>
                    </section>

                    <main class="flex min-h-[620px] flex-col justify-center px-6 py-10 sm:px-10 lg:px-14">
                        <div class="mx-auto w-full max-w-[430px]">
                            <div class="mb-10 flex items-center gap-4">
                                <a href="/" class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl text-lg font-bold text-white shadow-xl shadow-slate-300" style="background-color: {{ $brandColor }};">
                                    @if ($brandLogo)
                                        <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-full w-full object-cover">
                                    @else
                                        {{ $brandInitials ?: 'P' }}
                                    @endif
                                </a>

                                <div>
                                    <p class="text-sm font-medium text-slate-500">Panel interno</p>
                                    <p class="text-2xl font-semibold tracking-tight text-slate-950">{{ $brandName }}</p>
                                </div>
                            </div>

                            {{ $slot }}
                        </div>
                    </main>
                </div>
            </div>
        </div>
    </body>
</html>
