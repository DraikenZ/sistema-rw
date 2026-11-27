@php
    $nav = [
        ['Dashboard', 'dashboard', 'dashboard', 'M3 3h7v9H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 16h7v5H3z'],
        ['Semáforo', 'rooms.board', 'rooms.*', 'M9 2h6a2 2 0 012 2v16a2 2 0 01-2 2H9a2 2 0 01-2-2V4a2 2 0 012-2zM12 7h.01M12 12h.01M12 17h.01'],
        ['Check-in / Check-out', 'checkin.new', 'checkin.*|checkout', 'M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3'],
        ['Servicios y Reservas', 'services.board', 'services.*', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z'],
        ['Huéspedes', 'guests.index', 'guests.*', 'M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M10 11a4 4 0 100-8 4 4 0 000 8zM21 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8'],
    ];
    $isActive = fn ($pattern) => request()->routeIs(...explode('|', $pattern));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Rock Water' }} · Rock Water</title>

    {{-- Aplica la preferencia guardada ANTES de pintar (evita parpadeo) --}}
    <script>
        (function () {
            var d = document.documentElement, p = {};
            try { p = JSON.parse(localStorage.getItem('rw-a11y') || '{}'); } catch (e) {}
            var dark = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches;
            d.dataset.theme = p.theme || (dark ? 'dark' : 'light');
            d.dataset.fontsize = p.size || 'md';
            d.dataset.contrast = p.contrast || 'normal';
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen antialiased">
<div class="flex min-h-screen">

    {{-- ============ MENÚ LATERAL ============ --}}
    <aside class="hidden w-64 shrink-0 lg:block">
        <div class="sticky top-0 flex h-screen flex-col overflow-hidden bg-forest text-ivory">
            <div class="rw-forest-xl rw-fade-nav absolute inset-0" aria-hidden="true"></div>

            <div class="relative px-6 py-6">
                <a href="{{ route('dashboard') }}" class="block">
                    <span class="block text-xl font-bold tracking-tight">Rock Water</span>
                    <span class="block text-xs uppercase tracking-widest text-ivory/75">Hotel &amp; Lodges</span>
                </a>
            </div>

            <nav class="relative flex-1 space-y-1 px-3" aria-label="Navegación principal">
                @foreach ($nav as [$label, $route, $pattern, $icon])
                    <a href="{{ route($route) }}"
                    @if ($isActive($pattern)) aria-current="page" @endif
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold transition
                            {{ $isActive($pattern) ? 'bg-ivory/15 text-white ring-1 ring-ivory/20' : 'text-ivory/80 hover:bg-ivory/10 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="relative px-6 pb-5 pt-3 text-xs text-ivory/80">
                <span class="inline-flex items-center gap-2 rounded-full bg-forest/80 px-3 py-1"><span class="h-2 w-2 rounded-full bg-moss"></span> Red local activa</span>
            </div>
        </div>
    </aside>

    {{-- ============ COLUMNA PRINCIPAL ============ --}}
    <div class="flex min-w-0 flex-1 flex-col">

        {{-- Barra superior --}}
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-slate-50/95 backdrop-blur">
            <div class="flex flex-wrap items-center gap-3 px-4 py-3 sm:px-6">
                <form action="{{ route('guests.index') }}" method="GET" class="min-w-[12rem] flex-1" role="search">
                    <label for="global-search" class="sr-only">Buscar huésped</label>
                    <input id="global-search" type="search" name="search" placeholder="Buscar huésped por nombre, RUT o teléfono…"
                           class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-800 placeholder:text-slate-500 focus:border-lagoon focus:ring-lagoon">
                </form>

                {{-- ACCESIBILIDAD --}}
                <div x-data="a11y" class="relative" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                            class="flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="4.5" r="1.8"/><path d="M5 8.5l7 1.5 7-1.5M12 10v4.5M8.5 21l3.5-6.5 3.5 6.5"/></svg>
                        <span class="hidden sm:inline">Accesibilidad</span>
                    </button>

                    <div x-show="open" x-cloak x-transition.opacity @click.outside="open = false"
                         class="absolute right-0 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-4 shadow-xl" role="dialog" aria-label="Opciones de accesibilidad">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Tema</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="setTheme('light')" :aria-pressed="theme === 'light'"
                                    :class="theme === 'light' ? 'border-lagoon bg-blue-100 text-blue-800' : 'border-slate-300 text-slate-700'"
                                    class="rounded-lg border px-3 py-2 text-sm font-semibold">☀ Claro</button>
                            <button type="button" @click="setTheme('dark')" :aria-pressed="theme === 'dark'"
                                    :class="theme === 'dark' ? 'border-lagoon bg-blue-100 text-blue-800' : 'border-slate-300 text-slate-700'"
                                    class="rounded-lg border px-3 py-2 text-sm font-semibold">☾ Oscuro</button>
                        </div>

                        <p class="mb-2 mt-4 text-xs font-bold uppercase tracking-wider text-slate-500">Tamaño de letra · <span x-text="label"></span></p>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="smaller()" :disabled="size === 0" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 disabled:opacity-40" aria-label="Disminuir tamaño de letra">A−</button>
                            <button type="button" @click="setSize(1)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-slate-700" aria-label="Tamaño normal">A</button>
                            <button type="button" @click="bigger()" :disabled="size === 3" class="rounded-lg border border-slate-300 px-3 py-2 text-base font-bold text-slate-700 disabled:opacity-40" aria-label="Aumentar tamaño de letra">A+</button>
                        </div>

                        <label class="mt-4 flex cursor-pointer items-center justify-between rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700">
                            Alto contraste
                            <input type="checkbox" x-model="contrast" @change="apply()" class="h-4 w-4 rounded border-slate-400 text-blue-700 focus:ring-lagoon">
                        </label>

                        <button type="button" @click="reset()" class="mt-3 w-full text-center text-xs font-semibold text-slate-500 underline hover:text-slate-800">Restablecer valores</button>
                    </div>
                </div>

                <a href="{{ route('checkin.new') }}"
                   class="rounded-lg bg-terracotta-600 px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-terracotta-700">
                    + Nueva reserva
                </a>

                <div class="flex items-center gap-3 border-l border-slate-200 pl-3">
                    <span class="hidden text-sm font-semibold text-slate-700 md:inline">{{ \Illuminate\Support\Facades\Auth::user()->name ?? '' }}</span>
                    <form method="POST" action="{{ route('hotel.logout') }}">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-slate-600 hover:text-slate-900">Salir</button>
                    </form>
                </div>
            </div>

            {{-- Navegación móvil --}}
            <nav class="flex gap-1 overflow-x-auto px-3 pb-2 lg:hidden" aria-label="Navegación móvil">
                @foreach ($nav as [$label, $route, $pattern])
                    <a href="{{ route($route) }}" @if ($isActive($pattern)) aria-current="page" @endif
                       class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-bold {{ $isActive($pattern) ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6">
            {{ $slot }}
        </main>

        {{-- Pie de página --}}
        <footer class="relative overflow-hidden bg-forest text-ivory">
            <div class="rw-forest rw-fade-l absolute inset-y-0 right-0 w-2/3" aria-hidden="true"></div>
            <div class="relative px-6 py-5 text-sm">
                <p class="font-bold">Rock Water · Hotel &amp; Lodges</p>
                <p class="text-xs text-ivory/75">Curarrehue, La Araucanía · Sistema de gestión con operación local, sin depender de Internet</p>
            </div>
        </footer>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('a11y', () => ({
            open: false, theme: 'light', size: 1, contrast: false,
            sizes: ['sm', 'md', 'lg', 'xl'],
            labels: ['Pequeña', 'Normal', 'Grande', 'Muy grande'],
            init() {
                const d = document.documentElement.dataset;
                this.theme = d.theme || 'light';
                const i = this.sizes.indexOf(d.fontsize);
                this.size = i < 0 ? 1 : i;
                this.contrast = d.contrast === 'high';
            },
            get label() { return this.labels[this.size]; },
            setTheme(t) { this.theme = t; this.apply(); },
            setSize(i) { this.size = Math.min(3, Math.max(0, i)); this.apply(); },
            bigger() { this.setSize(this.size + 1); },
            smaller() { this.setSize(this.size - 1); },
            reset() { this.theme = 'light'; this.size = 1; this.contrast = false; this.apply(); },
            apply() {
                const d = document.documentElement.dataset;
                d.theme = this.theme; d.fontsize = this.sizes[this.size]; d.contrast = this.contrast ? 'high' : 'normal';
                try { localStorage.setItem('rw-a11y', JSON.stringify({ theme: this.theme, size: d.fontsize, contrast: d.contrast })); } catch (e) {}
            },
        }));
    });
</script>
@livewireScripts
</body>
</html>