<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — {{ config('app.name') }}</title>
    <link rel="icon" href="/images/isotipo.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans antialiased">

<div class="flex h-screen overflow-hidden" x-data="{ sidebarOpen: false }"
     x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
     @keydown.escape.window="sidebarOpen = false">

    {{-- ════════════════════════════════════════════════════════════════
         OVERLAY móvil (aparece detrás del sidebar cuando está abierto)
    ════════════════════════════════════════════════════════════════ --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
        x-transition:enter="transition-opacity duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/50 z-40 lg:hidden">
    </div>

    {{-- ════════════════════════════════════════════════════════════════
         SIDEBAR
         - Móvil: fixed, oculto por defecto, aparece como drawer
         - Desktop (lg+): estático, siempre visible
    ════════════════════════════════════════════════════════════════ --}}
    <aside
        class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col flex-shrink-0 bg-brand-950 select-none
               transition-transform duration-200 ease-in-out
               lg:static lg:translate-x-0 lg:z-auto"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

        {{-- Logo + botón cerrar (móvil) --}}
        <div class="flex items-center gap-3 px-4 py-4 border-b border-white/5">
            {{-- Isotipo SVG inline --}}
            <div class="flex-shrink-0">
                <svg width="36" height="36" viewBox="0 0 46 46" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="23" cy="23" r="21" fill="#14B8A6" fill-opacity="0.14"/>
                    <circle cx="23" cy="23" r="21" stroke="#14B8A6" stroke-width="1.5"/>
                    <line x1="9" y1="31" x2="9" y2="15" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>
                    <line x1="9" y1="15" x2="17" y2="24" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>
                    <line x1="17" y1="24" x2="25" y2="15" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>
                    <line x1="25" y1="15" x2="25" y2="31" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M39 17 C36 13 28 13 28 23 C28 33 36 33 39 29" stroke="#14B8A6" stroke-width="2.4" fill="none" stroke-linecap="round"/>
                    <circle cx="40" cy="10" r="3" fill="#14B8A6"/>
                </svg>
            </div>
            <div class="leading-tight overflow-hidden flex-1 min-w-0">
                <p class="text-white text-[14px] font-bold tracking-tight truncate">MenteClara</p>
                <p class="text-brand-400 text-[10px] font-light italic truncate">by Emma Naranjo</p>
            </div>
            {{-- Cerrar en móvil --}}
            <button @click="sidebarOpen = false"
                    class="lg:hidden text-brand-400 hover:text-white transition-colors p-1 ml-auto flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Navegación --}}
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto scrollbar-none">

            <a href="{{ route('dashboard') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/>
                </svg>
                Dashboard
            </a>

            <p class="sidebar-section">Gestión</p>

            @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.users.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                Usuarios
            </a>
            @endif

            @if(auth()->user()->isPsicologo())
            <a href="{{ route('admin.positions.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.positions.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                Cargos
            </a>

            <a href="{{ route('admin.tests.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.tests.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                Pruebas
            </a>
            @endif

            <a href="{{ route('admin.candidates.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.candidates.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                </svg>
                Candidatos
            </a>

            @if(auth()->user()->role !== 'hr')
            <p class="sidebar-section">Evaluaciones</p>

            <a href="{{ route('admin.candidates.index', ['filter' => 'evaluacion']) }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ (request()->routeIs('admin.candidates.index') && request('filter') === 'evaluacion') || request()->routeIs('admin.assessments.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Eval. Clínicas
            </a>
            @endif

            <a href="{{ route('admin.perfiles.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.perfiles.*') || request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                Perfiles Psicol.
            </a>

            @if(auth()->user()->isAdmin())
            <p class="sidebar-section">Legal</p>
            <a href="{{ route('admin.data-deletion.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.data-deletion.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Eliminación de datos</span>
                @php $pendingCount = \App\Models\DataDeletionRequest::where('status','pending')->count(); @endphp
                @if($pendingCount > 0)
                <span class="ml-auto bg-red-500 text-white text-[10px] font-bold rounded-full px-1.5 py-0.5 leading-none">{{ $pendingCount }}</span>
                @endif
            </a>
            @endif

            <p class="sidebar-section">Reportes</p>

            <a href="{{ route('admin.reports.index') }}"
               @click="sidebarOpen = false"
               class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Reportes
            </a>

        </nav>

        {{-- Usuario autenticado --}}
        <div class="px-3 py-3 border-t border-white/5">
            <div class="flex items-center gap-3 px-2 py-2 rounded-lg hover:bg-white/5 transition-colors">
                <div class="w-8 h-8 rounded-full bg-brand-700 flex items-center justify-center
                            text-white text-xs font-bold flex-shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white text-xs font-medium truncate">{{ auth()->user()->name }}</p>
                    <p class="text-brand-400 text-[10px] capitalize">{{ auth()->user()->role }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="flex-shrink-0">
                    @csrf
                    <button type="submit" title="Cerrar sesión"
                            class="text-brand-400 hover:text-white transition-colors p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>

    </aside>

    {{-- ════════════════════════════════════════════════════════════════
         CONTENIDO PRINCIPAL
    ════════════════════════════════════════════════════════════════ --}}
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        {{-- Topbar --}}
        <header class="bg-white border-b border-slate-100 px-4 lg:px-6 py-3 lg:py-4 flex flex-wrap items-center gap-2 sm:gap-3 flex-shrink-0 min-w-0">
            {{-- Hamburger (solo en móvil) --}}
            <button @click="sidebarOpen = true"
                    :aria-expanded="sidebarOpen.toString()"
                    aria-label="Abrir menú"
                    class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 transition-colors flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="flex-1 min-w-0">
                <h1 class="text-[15px] font-semibold text-slate-900 truncate">
                    @yield('header', 'Panel de Administración')
                </h1>
            </div>
            <div class="flex items-center gap-1 flex-wrap justify-end w-full sm:w-auto sm:flex-shrink-0">
                @yield('header-actions')
            </div>
        </header>

        {{-- Flash messages --}}
        @if(session()->hasAny(['success', 'error', 'info', 'warning']))
        <div class="px-4 lg:px-6 pt-4 space-y-2 flex-shrink-0">

            @foreach([
                ['success', session('success'), 'text-emerald-500',
                 'M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z'],
                ['error', session('error'), 'text-red-500',
                 'M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z'],
                ['warning', session('warning'), 'text-amber-500',
                 'M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z'],
                ['info', session('info'), 'text-brand-500',
                 'M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z'],
            ] as [$type, $msg, $iconColor, $iconPath])
            @if($msg)
            <div class="alert-{{ $type }}"
                 x-data="{ show: true }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 6000)"
                 x-transition:leave="transition duration-300"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-1">
                <svg class="w-4 h-4 flex-shrink-0 mt-0.5 {{ $iconColor }}" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="{{ $iconPath }}" clip-rule="evenodd"/>
                </svg>
                <span class="flex-1">{{ $msg }}</span>
                <button @click="show = false"
                        class="flex-shrink-0 opacity-50 hover:opacity-100 transition-opacity ml-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            @endif
            @endforeach

        </div>
        @endif

        {{-- Errores de validación --}}
        @if($errors->any())
        <div class="px-4 lg:px-6 pt-4 flex-shrink-0">
            <div class="alert-error" role="alert">
                <svg class="w-4 h-4 flex-shrink-0 mt-0.5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <div class="flex-1">
                    <p class="font-medium">Revisa los siguientes campos:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif

        {{-- Main content --}}
        <main class="flex-1 overflow-y-auto px-4 lg:px-6 py-5">
            @yield('content')
        </main>

    </div>
</div>

    @stack('scripts')
</body>
</html>
