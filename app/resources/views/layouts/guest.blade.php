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
        <div class="min-h-screen bg-slate-100 px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto grid min-h-[calc(100vh-4rem)] w-full max-w-6xl overflow-hidden rounded-3xl bg-white shadow-2xl shadow-slate-200/80 lg:grid-cols-[1fr_440px]">
                <section class="relative hidden bg-slate-950 p-10 text-white lg:flex lg:flex-col lg:justify-between" style="background: linear-gradient(135deg, {{ $brandColor }}, #020617);">
                    <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 20% 20%, #ffffff 0, transparent 24%), radial-gradient(circle at 80% 0%, #ffffff 0, transparent 18%);"></div>

                    <div class="relative">
                        <div class="mb-8 inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 text-lg font-bold ring-1 ring-white/20">
                            {{ $brandInitials ?: 'P' }}
                        </div>
                        <h1 class="max-w-md text-4xl font-semibold tracking-tight">{{ $brandName }}</h1>
                        <p class="mt-4 max-w-md text-base leading-7 text-white/75">{{ $brandTagline }}</p>
                    </div>

                    <p class="relative max-w-sm text-sm leading-6 text-white/65">{{ $brandSupportText }}</p>
                </section>

                <main class="flex min-h-full flex-col justify-center px-6 py-10 sm:px-12">
                    <div class="mx-auto w-full max-w-md">
                        <div class="mb-8 flex items-center gap-4">
                            <a href="{{ route('dashboard') }}" class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl bg-slate-900 text-lg font-bold text-white shadow-lg shadow-slate-200" style="background-color: {{ $brandColor }};">
                                @if ($brandLogo)
                                    <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-full w-full object-cover">
                                @else
                                    {{ $brandInitials ?: 'P' }}
                                @endif
                            </a>

                            <div>
                                <p class="text-sm font-medium text-slate-500">Panel de gestion</p>
                                <p class="text-xl font-semibold tracking-tight text-slate-950">{{ $brandName }}</p>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
