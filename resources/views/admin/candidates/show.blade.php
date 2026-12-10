@extends('layouts.admin')

@section('title', $candidate->name)
@section('header', $candidate->name)

@php $psyReport = $candidate->psychologicalReports()->latest()->first(); @endphp

@section('header-actions')
    @if(auth()->user()->role === 'hr')
        @if($psyReport?->ai_full_report)
            <a href="{{ route('admin.profile.pdf', $candidate) }}" class="btn-danger btn-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Descargar PDF
            </a>
        @endif
        <a href="{{ route('admin.candidates.index') }}" class="btn-ghost btn-sm">← Volver</a>
    @else
        <a href="{{ route('admin.profile.show', $candidate) }}" class="btn-primary btn-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span class="hidden sm:inline">Perfil Psicológico</span>
            <span class="sm:hidden">Perfil</span>
        </a>
        <a href="{{ route('admin.reports.candidate.pdf', $candidate) }}" class="btn-danger btn-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
            </svg>
            PDF
        </a>
        <a href="{{ route('admin.candidates.edit', $candidate) }}" class="btn-secondary btn-sm hidden sm:inline-flex">Editar</a>
        <form method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}"
              onsubmit="return confirm('¿Eliminar a {{ addslashes($candidate->name) }}? Esta acción borrará todas sus pruebas, resultados y registros. No se puede deshacer.')">
            @csrf @method('DELETE')
            <button type="submit" class="btn-danger btn-sm">Eliminar</button>
        </form>
        <a href="{{ route('admin.candidates.index') }}" class="btn-ghost btn-sm">← Volver</a>
    @endif
@endsection

@section('content')

{{-- Vista simplificada para rol RRHH --}}
@if(auth()->user()->role === 'hr')
<div class="max-w-2xl mx-auto">
    <div class="card">
        <div class="card-body">
            {{-- Cabecera candidato --}}
            <div class="flex items-center gap-4 mb-6 pb-5 border-b border-slate-100">
                <div class="w-14 h-14 rounded-full bg-brand-700 flex items-center justify-center text-white text-xl font-bold flex-shrink-0">
                    {{ strtoupper(substr($candidate->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="font-bold text-slate-900 text-lg">{{ $candidate->name }}</h2>
                    <p class="text-sm text-slate-500 mt-0.5">
                        {{ $candidate->position?->name ?? '—' }}
                        @if($candidate->document_number)
                            · {{ $candidate->document_number }}
                        @endif
                    </p>
                </div>
            </div>

            @if($psyReport?->ai_full_report)
                {{-- Badge recomendación IA --}}
                @php
                    $aiRec = $psyReport->ai_full_report_recommendation;
                    $recStyle = match($aiRec) {
                        'apto'              => 'text-emerald-700 bg-emerald-50 border-emerald-300',
                        'apto_con_reservas' => 'text-amber-700 bg-amber-50 border-amber-300',
                        'no_apto'           => 'text-red-700 bg-red-50 border-red-300',
                        default             => 'text-slate-600 bg-slate-50 border-slate-200',
                    };
                    $recLabel = match($aiRec) {
                        'apto'              => 'APTO',
                        'apto_con_reservas' => 'APTO CON RESERVAS',
                        'no_apto'           => 'NO APTO',
                        default             => 'Pendiente',
                    };
                @endphp
                <div class="text-center mb-6">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Recomendación del informe psicológico</p>
                    <div class="inline-block px-8 py-3 rounded-xl border-2 font-bold text-xl {{ $recStyle }}">
                        {{ $recLabel }}
                    </div>
                    @if($psyReport->ai_full_report_at)
                        <p class="text-xs text-slate-400 mt-2">Generado el {{ $psyReport->ai_full_report_at->format('d/m/Y H:i') }}</p>
                    @endif
                </div>

                {{-- Botón descarga PDF --}}
                <a href="{{ route('admin.profile.pdf', $candidate) }}"
                   class="flex items-center justify-center gap-2 w-full py-3 rounded-xl font-semibold text-sm text-white bg-red-600 hover:bg-red-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Descargar Informe Psicológico Completo (PDF)
                </a>
            @else
                <div class="py-10 text-center">
                    <svg class="w-12 h-12 text-slate-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>
                    </svg>
                    <p class="text-sm text-slate-500 font-medium">El informe psicológico aún no está disponible.</p>
                    <p class="text-xs text-slate-400 mt-1">El equipo de psicología lo generará próximamente.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@else
{{-- Vista completa para admin / psicólogo --}}

{{-- Layout: 1 col mobile | 2 col md | sidebar+main lg --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

    {{-- ══════════════════════════════════════════════════════════════
         COLUMNA IZQUIERDA — Info + Código + Asignar + Evaluaciones
    ══════════════════════════════════════════════════════════════ --}}
    <div class="space-y-4 min-w-0">

        {{-- Info personal --}}
        <div class="card">
            <div class="card-body">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">Información</h3>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2 min-w-0">
                        <dt class="text-slate-500 flex-shrink-0">Cargo</dt>
                        <dd class="font-medium text-slate-800 truncate text-right">{{ $candidate->position?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 min-w-0">
                        <dt class="text-slate-500 flex-shrink-0">Documento</dt>
                        <dd class="font-medium text-slate-800 truncate text-right">{{ $candidate->document_number ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 min-w-0">
                        <dt class="text-slate-500 flex-shrink-0">Email</dt>
                        <dd class="font-medium text-slate-800 truncate text-right min-w-0">{{ $candidate->email ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 min-w-0">
                        <dt class="text-slate-500 flex-shrink-0">Teléfono</dt>
                        <dd class="font-medium text-slate-800 text-right">{{ $candidate->phone ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between items-center gap-2">
                        <dt class="text-slate-500 flex-shrink-0">Estado</dt>
                        <dd>
                            @if($candidate->status === 'active')
                                <span class="badge-success">Activo</span>
                            @elseif($candidate->status === 'completed')
                                <span class="badge-info">Completado</span>
                            @else
                                <span class="badge-neutral">Inactivo</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Código de acceso --}}
        <div class="card-info p-5 min-w-0 overflow-hidden">
            <p class="text-xs text-brand-600 mb-3 font-medium text-center">Código de acceso al portal</p>
            <div class="bg-white/60 rounded-xl py-4 px-3 text-center mb-3">
                <p class="font-mono text-2xl sm:text-3xl font-bold tracking-[0.2em] text-brand-700 break-all">
                    {{ $candidate->access_code }}
                </p>
            </div>
            <p class="text-xs text-brand-600/70 text-center">
                Comparte este código. URL de acceso:
            </p>
            <p class="text-xs font-semibold text-brand-700 text-center break-all mt-1">
                {{ url('/candidato') }}
            </p>
        </div>

        {{-- Asignar prueba --}}
        <div class="card">
            <div class="card-body">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Asignar prueba</h3>
                <form action="{{ route('admin.candidates.assign-test', $candidate) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="form-group">
                        <select name="test_id" required
                                class="select {{ $errors->has('test_id') ? 'border-red-400 ring-1 ring-red-400' : '' }}">
                            <option value="">Selecciona una prueba…</option>
                            @foreach(\App\Models\Test::where('is_active', true)->orderBy('name')->get() as $test)
                                <option value="{{ $test->id }}" {{ old('test_id') == $test->id ? 'selected' : '' }}>
                                    {{ $test->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('test_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            Fecha límite <span class="form-hint">(opcional)</span>
                        </label>
                        <input type="date"
                               name="expires_at"
                               value="{{ old('expires_at') }}"
                               min="{{ now()->format('Y-m-d') }}"
                               class="input {{ $errors->has('expires_at') ? 'border-red-400 ring-1 ring-red-400' : '' }}">
                        @error('expires_at')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-primary w-full justify-center">Asignar prueba</button>
                </form>
            </div>
        </div>

        {{-- Perfil psicológico --}}
        <div class="card border-brand-200 min-w-0">
            <div class="card-body">
                <h3 class="text-xs font-semibold text-brand-700 uppercase tracking-wider mb-2">Perfil Psicológico</h3>
                <p class="text-xs text-slate-500 mb-4">Genera el perfil unificando todos los resultados.</p>
                <a href="{{ route('admin.profile.show', $candidate) }}" class="btn-primary w-full justify-center text-sm">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    Ver / Generar Perfil
                </a>
            </div>
        </div>

        {{-- Historial de consentimientos --}}
        <div class="card min-w-0">
            <div class="card-body">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Consentimientos informados</h3>
                @if($candidate->consents->isEmpty())
                    <p class="text-xs text-slate-400">Sin consentimientos registrados.</p>
                @else
                    <div class="space-y-2">
                        @foreach($candidate->consents as $consent)
                        <div class="rounded-lg border border-emerald-100 bg-emerald-50/50 p-2.5">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <span class="text-xs font-semibold text-emerald-700">{{ $consent->testTypeLabel() }}</span>
                                <span class="text-[10px] text-slate-400 flex-shrink-0">v{{ $consent->consent_version }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600">
                                <svg class="w-3 h-3 inline text-emerald-500 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                                {{ $consent->consented_at->format('d/m/Y H:i') }}
                            </p>
                            <p class="text-[10px] text-slate-400 mt-0.5 font-mono">IP: {{ $consent->ip_address }}</p>
                        </div>
                        @endforeach
                    </div>
                    <p class="text-[10px] text-slate-400 mt-2">Ley 1581/2012 · Ley 1090/2006 — registro de trazabilidad.</p>
                @endif
            </div>
        </div>

        {{-- Evaluaciones clínicas --}}
        <div class="card min-w-0">
            <div class="card-body">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Evaluaciones clínicas</h3>
                <div class="space-y-2">

                    {{-- Wartegg --}}
                    @php $wartegg = $candidate->evaluatorAssessments->firstWhere('assessment_type', 'wartegg'); @endphp
                    <a href="{{ $wartegg ? route('admin.assessments.edit', $wartegg) : route('admin.assessments.create', ['candidate' => $candidate, 'type' => 'wartegg']) }}"
                       class="flex items-center gap-3 p-3 rounded-lg border {{ $wartegg ? 'border-violet-200 bg-violet-50/40' : 'border-slate-100' }} hover:border-brand-300 hover:bg-brand-50/50 transition-all group min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-violet-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800 group-hover:text-brand-700 truncate">Wartegg</p>
                            <p class="text-xs text-slate-400 truncate">
                                @if($wartegg)
                                    <span class="font-semibold text-slate-600">{{ $wartegg->overall_score !== null ? number_format($wartegg->overall_score, 1).'%' : '—' }}</span>
                                    · {{ $wartegg->completed_at?->format('d/m/Y') ?? '' }}
                                @else
                                    Proyectivo — 8 cajas
                                @endif
                            </p>
                        </div>
                        <span class="flex-shrink-0 {{ $wartegg ? 'badge-success' : 'badge-neutral' }} text-xs">
                            {{ $wartegg ? 'Listo' : 'Pendiente' }}
                        </span>
                    </a>

                    {{-- STAR --}}
                    @php $star = $candidate->evaluatorAssessments->firstWhere('assessment_type', 'star_interview'); @endphp
                    <a href="{{ $star ? route('admin.assessments.edit', $star) : route('admin.assessments.create', ['candidate' => $candidate, 'type' => 'star_interview']) }}"
                       class="flex items-center gap-3 p-3 rounded-lg border {{ $star ? 'border-amber-200 bg-amber-50/40' : 'border-slate-100' }} hover:border-brand-300 hover:bg-brand-50/50 transition-all group min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800 group-hover:text-brand-700 truncate">Entrevista STAR</p>
                            <p class="text-xs text-slate-400 truncate">
                                @if($star)
                                    <span class="font-semibold text-slate-600">{{ $star->overall_score !== null ? number_format($star->overall_score, 1).'%' : '—' }}</span>
                                    · {{ $star->completed_at?->format('d/m/Y') ?? '' }}
                                @else
                                    10 competencias
                                @endif
                            </p>
                        </div>
                        <span class="flex-shrink-0 {{ $star ? 'badge-success' : 'badge-neutral' }} text-xs">
                            {{ $star ? 'Listo' : 'Pendiente' }}
                        </span>
                    </a>

                    {{-- Assessment Center --}}
                    @php $ac = $candidate->evaluatorAssessments->firstWhere('assessment_type', 'assessment_center'); @endphp
                    <a href="{{ $ac ? route('admin.assessments.edit', $ac) : route('admin.assessments.create', ['candidate' => $candidate, 'type' => 'assessment_center']) }}"
                       class="flex items-center gap-3 p-3 rounded-lg border {{ $ac ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-100' }} hover:border-brand-300 hover:bg-brand-50/50 transition-all group min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-800 group-hover:text-brand-700 truncate">AC-SL Assessment Center</p>
                            <p class="text-xs text-slate-400 truncate">
                                @if($ac)
                                    <span class="font-semibold text-slate-600">{{ $ac->overall_score !== null ? number_format($ac->overall_score, 1).'%' : '—' }}</span>
                                    · {{ $ac->completed_at?->format('d/m/Y') ?? '' }}
                                @else
                                    8 competencias · 3 clústeres BARS
                                @endif
                            </p>
                        </div>
                        <span class="flex-shrink-0 {{ $ac ? 'badge-success' : 'badge-neutral' }} text-xs">
                            {{ $ac ? 'Listo' : 'Pendiente' }}
                        </span>
                    </a>

                </div>
            </div>
        </div>

    </div>

    {{-- ══════════════════════════════════════════════════════════════
         COLUMNA DERECHA — Pruebas asignadas (span 2 en lg)
    ══════════════════════════════════════════════════════════════ --}}
    <div class="md:col-span-1 lg:col-span-2 space-y-3 min-w-0">
        <h3 class="font-semibold text-slate-700 text-sm">
            Pruebas asignadas ({{ $candidate->assignments->count() }})
        </h3>

        @forelse($candidate->assignments as $assignment)
        <div class="card min-w-0">
            <div class="card-body">
                <div class="flex items-start justify-between gap-3 flex-wrap sm:flex-nowrap">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                            <p class="font-medium text-slate-900 truncate">{{ $assignment->test->name }}</p>
                            @if($assignment->test->evaluator_scored)
                                @php
                                    $clinicalDone = $candidate->evaluatorAssessments
                                        ->firstWhere('assessment_type', $assignment->test->test_type);
                                @endphp
                                @if($clinicalDone)
                                    <span class="badge-success flex-shrink-0">Realizada</span>
                                @else
                                    <span class="badge-neutral flex-shrink-0">Pendiente</span>
                                @endif
                            @elseif($assignment->status === 'completed')
                                <span class="badge-success flex-shrink-0">Completada</span>
                            @elseif($assignment->status === 'in_progress')
                                <span class="badge-warning flex-shrink-0">En progreso</span>
                            @elseif($assignment->status === 'expired')
                                <span class="badge-danger flex-shrink-0">Expirada</span>
                            @else
                                <span class="badge-neutral flex-shrink-0">Pendiente</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                            <div>
                                <span class="text-slate-400">Asignada: </span>
                                {{ $assignment->created_at->format('d/m/Y') }}
                            </div>
                            @if($assignment->started_at)
                            <div>
                                <span class="text-slate-400">Iniciada: </span>
                                {{ $assignment->started_at->format('d/m/Y H:i') }}
                            </div>
                            @endif
                            @if($assignment->completed_at)
                            <div>
                                <span class="text-slate-400">Finalizada: </span>
                                {{ $assignment->completed_at->format('d/m/Y H:i') }}
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- Resultado global + botón eliminar --}}
                    <div class="flex items-start gap-2 flex-shrink-0">
                        @if($assignment->result)
                        <div class="text-center bg-slate-50 rounded-xl px-4 py-3 min-w-24">
                            <p class="text-2xl font-bold {{ $assignment->result->passed ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $assignment->result->percentage }}%
                            </p>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $assignment->result->total_score }}/{{ $assignment->result->max_score }} pts
                            </p>
                            <p class="text-xs font-semibold mt-1 {{ $assignment->result->passed ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $assignment->result->passed ? '✓ Aprobó' : '✗ No aprobó' }}
                            </p>
                        </div>
                        @endif
                        <form method="POST"
                              action="{{ route('admin.assignments.destroy', $assignment) }}"
                              onsubmit="return confirm('¿Eliminar la prueba «{{ addslashes($assignment->test->name) }}»?\nEsta acción eliminará también las respuestas y resultados.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="p-1.5 rounded-lg text-slate-300 hover:text-red-500 hover:bg-red-50 transition-colors"
                                    title="Eliminar prueba asignada">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- ── INTERPRETACIÓN RAVEN (solo RRHH/Admin) ── --}}
                @if($assignment->result && $assignment->test->scoring_method === 'percentage' && $assignment->test->test_type === 'raven')
                @php
                    $ravenScore = (int) $assignment->result->total_score;
                    [$ravenLevel, $ravenPct, $ravenColor, $ravenDesc] = match(true) {
                        $ravenScore >= 18 => ['Superior',                  'P96–P99', 'emerald', 'Razonamiento abstracto excepcional. Identifica patrones multivariables complejos con rapidez y precisión. Inteligencia fluida en el rango más alto de la población.'],
                        $ravenScore >= 15 => ['Bueno / Encima del promedio','P87–P95', 'brand',   'Capacidad por encima del promedio. Identifica patrones abstractos con solidez. Adaptabilidad cognitiva notable ante problemas novedosos.'],
                        $ravenScore >= 11 => ['Promedio / Adecuado',        'P60–P86', 'slate',   'Capacidad dentro del rango medio. Identifica patrones concretos y parte de los abstractos. Desempeño adecuado para la mayoría de posiciones.'],
                        $ravenScore >= 7  => ['Por debajo del promedio',    'P22–P50', 'amber',   'Dificultad con patrones abstractos de mediana complejidad. Mayoría de aciertos en ítems de baja dificultad.'],
                        default           => ['Muy por debajo del promedio','P1–P21',  'red',     'Dificultades significativas en razonamiento abstracto. Desempeño limitado incluso en ítems de baja dificultad.'],
                    };
                    $ravenBarColor = match($ravenColor) {
                        'emerald' => 'bg-emerald-500',
                        'brand'   => 'bg-brand-500',
                        'amber'   => 'bg-amber-400',
                        'red'     => 'bg-red-400',
                        default   => 'bg-slate-400',
                    };
                    $ravenBadgeClass = match($ravenColor) {
                        'emerald' => 'bg-emerald-100 text-emerald-700',
                        'brand'   => 'bg-brand-100 text-brand-700',
                        'amber'   => 'bg-amber-100 text-amber-700',
                        'red'     => 'bg-red-100 text-red-700',
                        default   => 'bg-slate-200 text-slate-600',
                    };
                @endphp
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-3.5 h-3.5 text-brand-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <h4 class="text-xs font-semibold text-brand-700 uppercase tracking-wider">Interpretación de resultados</h4>
                        <span class="ml-auto text-[10px] font-semibold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full uppercase tracking-wide">Solo RRHH</span>
                    </div>
                    <div class="bg-slate-50/70 rounded-lg p-3">
                        <div class="flex items-center justify-between gap-3 mb-1.5">
                            <span class="text-sm font-medium text-slate-800">Inteligencia Fluida (Gf) — Razonamiento Abstracto</span>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-xs text-slate-500 font-mono">Puntaje {{ $ravenScore }}/20</span>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $ravenBadgeClass }}">
                                    {{ $ravenLevel }}
                                </span>
                            </div>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-1.5 mb-2 overflow-hidden">
                            <div class="{{ $ravenBarColor }} h-1.5 rounded-full transition-all" x-data :style="{ width: '{{ ($ravenScore / 20) * 100 }}%' }"></div>
                        </div>
                        <p class="text-xs text-slate-500 mb-1 leading-relaxed">{{ $ravenDesc }}</p>
                        <p class="text-xs text-slate-400">Percentil aproximado: <span class="font-medium text-slate-600">{{ $ravenPct }}</span></p>
                    </div>
                </div>
                @endif
                {{-- ── fin interpretación Raven ── --}}

                {{-- ── SJT LÍDER SG-SST (solo RRHH/Admin) ── --}}
                @if($assignment->test->test_type === 'sjt_lider_sst')
                @php $sjt = \App\Services\SjtLiderSstScoringService::summary($assignment); @endphp
                @if($sjt)
                @php
                    $sjtLevelClass = match($sjt['nivel_final']) {
                        'Sobresaliente' => 'bg-emerald-100 text-emerald-700',
                        'Alto'          => 'bg-brand-100 text-brand-700',
                        'Medio'         => 'bg-slate-200 text-slate-600',
                        default         => 'bg-red-100 text-red-700',
                    };
                @endphp
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-3.5 h-3.5 text-brand-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <h4 class="text-xs font-semibold text-brand-700 uppercase tracking-wider">Interpretación de resultados</h4>
                        <span class="ml-auto text-[10px] font-semibold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full uppercase tracking-wide">Solo RRHH</span>
                    </div>

                    <div class="space-y-3">
                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <div class="flex items-center justify-between gap-3 mb-1.5">
                                <span class="text-sm font-medium text-slate-800">Puntaje total</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs text-slate-500 font-mono">{{ $sjt['total'] }}/{{ $sjt['maximo'] }} ({{ $sjt['porcentaje'] }}%)</span>
                                    <span class="text-sm font-bold px-3 py-1 rounded-full {{ $sjtLevelClass }}">{{ $sjt['nivel_final'] }}</span>
                                </div>
                            </div>
                            @if($sjt['limitado_por_alerta'])
                                <p class="text-xs text-amber-700 font-medium mb-1">
                                    Nivel por puntaje: {{ $sjt['nivel_por_puntaje'] }} → limitado a {{ $sjt['nivel_final'] }} por alerta
                                </p>
                            @endif
                        </div>

                        @if(count($sjt['alertas']))
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <p class="text-xs font-semibold text-red-700 uppercase tracking-wide mb-1">Alertas críticas</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($sjt['alertas'] as $alerta)
                                    <li class="text-xs text-red-700">{{ $alerta }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @foreach($sjt['dimensiones'] as $d)
                        @php
                            $dBar = $d['es_brecha'] ? 'bg-red-400' : match($d['banda']) {
                                'Fortaleza' => 'bg-emerald-500',
                                'Adecuado'  => 'bg-brand-500',
                                default     => 'bg-amber-400',
                            };
                            $dBadge = $d['es_brecha'] ? 'bg-red-100 text-red-700' : match($d['banda']) {
                                'Fortaleza' => 'bg-emerald-100 text-emerald-700',
                                'Adecuado'  => 'bg-brand-100 text-brand-700',
                                default     => 'bg-amber-100 text-amber-700',
                            };
                        @endphp
                        <div class="bg-slate-50/70 rounded-lg p-3 {{ $d['es_brecha'] ? 'ring-1 ring-red-200' : '' }}">
                            <div class="flex items-center justify-between gap-3 mb-1.5">
                                <span class="text-sm font-medium text-slate-800">{{ $d['nombre'] }}</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs text-slate-500 font-mono">{{ $d['puntaje'] }}/{{ $d['maximo'] }}</span>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $dBadge }}">{{ $d['banda'] }}</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                <div class="{{ $dBar }} h-1.5 rounded-full transition-all" x-data :style="{ width: '{{ round($d['puntaje'] / $d['maximo'] * 100) }}%' }"></div>
                            </div>
                        </div>
                        @endforeach

                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $sjt['interpretacion'] }}</p>
                        </div>

                        <p class="text-[10px] text-slate-400">Baremo provisional por criterio experto; recalibrar con datos locales.</p>
                    </div>
                </div>
                @endif
                @endif
                {{-- ── fin SJT Líder SG-SST ── --}}

                {{-- ── EMC-CLUB (solo RRHH/Admin) ── --}}
                @if($assignment->test->test_type === 'emc_club')
                @php $emc = \App\Services\EmcClubScoringService::summary($assignment); @endphp
                @if($emc)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <h4 class="text-xs font-semibold text-brand-700 uppercase tracking-wider">Interpretación de resultados</h4>
                        <span class="ml-auto text-[10px] font-semibold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full uppercase tracking-wide">Solo RRHH</span>
                    </div>
                    <div class="space-y-3">
                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <p class="text-sm text-slate-800"><span class="font-medium">Estilo predominante:</span> {{ implode(' y ', $emc['predominantes']) }}</p>
                        </div>

                        @if(count($emc['alertas']))
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <p class="text-xs font-semibold text-red-700 uppercase tracking-wide mb-1">Alertas</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($emc['alertas'] as $alerta)
                                    <li class="text-xs text-red-700">{{ $alerta }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @foreach($emc['estilos'] as $e)
                        @php
                            $eBar = $e['alerta'] ? 'bg-red-400' : match($e['nivel']) {
                                'Alto' => 'bg-brand-500', 'Medio' => 'bg-slate-400', default => 'bg-amber-400',
                            };
                            $eBadge = $e['alerta'] ? 'bg-red-100 text-red-700' : match($e['nivel']) {
                                'Alto' => 'bg-brand-100 text-brand-700', 'Medio' => 'bg-slate-200 text-slate-600', default => 'bg-amber-100 text-amber-700',
                            };
                        @endphp
                        <div class="bg-slate-50/70 rounded-lg p-3 {{ $e['alerta'] ? 'ring-1 ring-red-200' : '' }}">
                            <div class="flex items-center justify-between gap-3 mb-1.5">
                                <span class="text-sm font-medium text-slate-800">{{ $e['nombre'] }}</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs text-slate-500 font-mono">{{ $e['puntaje'] }}/{{ $e['maximo'] }}</span>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $eBadge }}">{{ $e['nivel'] }}</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                <div class="{{ $eBar }} h-1.5 rounded-full transition-all" x-data :style="{ width: '{{ round($e['puntaje'] / $e['maximo'] * 100) }}%' }"></div>
                            </div>
                        </div>
                        @endforeach

                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <p class="text-xs text-slate-600">Deseabilidad social (validez): <span class="font-mono">{{ $emc['ds']['puntaje'] }}/{{ $emc['ds']['maximo'] }}</span>
                                @if($emc['ds']['idealizado']) <span class="text-red-700 font-semibold">— posibles respuestas idealizadas</span> @endif
                            </p>
                        </div>

                        <p class="text-[10px] text-slate-400">Baremo provisional, requiere validación local; autorreporte, usar junto con entrevista y SJT.</p>
                    </div>
                </div>
                @endif
                @endif
                {{-- ── fin EMC-CLUB ── --}}

                {{-- ── ELS-CLUB (solo RRHH/Admin) ── --}}
                @if($assignment->test->test_type === 'els_club')
                @php
                    $els = \App\Services\ElsClubScoringService::summary($assignment);
                    $elsIdxBadge = $els ? match($els['indice_nivel']) {
                        'Alto' => 'bg-emerald-100 text-emerald-700', 'Medio' => 'bg-slate-200 text-slate-600', default => 'bg-red-100 text-red-700',
                    } : '';
                @endphp
                @if($els)
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <h4 class="text-xs font-semibold text-brand-700 uppercase tracking-wider">Interpretación de resultados</h4>
                        <span class="ml-auto text-[10px] font-semibold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full uppercase tracking-wide">Solo RRHH</span>
                    </div>
                    <div class="space-y-3">
                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-medium text-slate-800">Índice de liderazgo en seguridad</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs text-slate-500 font-mono">{{ $els['indice'] }}/{{ $els['indice_maximo'] }}</span>
                                    <span class="text-sm font-bold px-3 py-1 rounded-full {{ $elsIdxBadge }}">{{ $els['indice_nivel'] }}</span>
                                </div>
                            </div>
                        </div>

                        @if(count($els['alertas']))
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <p class="text-xs font-semibold text-red-700 uppercase tracking-wide mb-1">Alertas</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($els['alertas'] as $alerta)
                                    <li class="text-xs text-red-700">{{ $alerta }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        @foreach($els['factores'] as $f)
                        @php
                            // En PAS (liderazgo pasivo) un puntaje alto es desfavorable: colores invertidos.
                            $fGood = $f['desfavorable'] ? $f['nivel'] === 'Bajo' : $f['nivel'] === 'Alto';
                            $fBad  = $f['desfavorable'] ? $f['nivel'] === 'Alto' : $f['nivel'] === 'Bajo';
                            $fBar   = $fBad ? 'bg-red-400' : ($fGood ? 'bg-emerald-500' : 'bg-slate-400');
                            $fBadge = $fBad ? 'bg-red-100 text-red-700' : ($fGood ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600');
                        @endphp
                        <div class="bg-slate-50/70 rounded-lg p-3 {{ $fBad ? 'ring-1 ring-red-200' : '' }}">
                            <div class="flex items-center justify-between gap-3 mb-1.5">
                                <span class="text-sm font-medium text-slate-800">{{ $f['nombre'] }}@if($f['desfavorable']) <span class="text-[10px] font-normal text-slate-400">(alto es desfavorable)</span>@endif</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs text-slate-500 font-mono">{{ $f['puntaje'] }}/{{ $f['maximo'] }}</span>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $fBadge }}">{{ $f['nivel'] }}</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                <div class="{{ $fBar }} h-1.5 rounded-full transition-all" x-data :style="{ width: '{{ round($f['puntaje'] / $f['maximo'] * 100) }}%' }"></div>
                            </div>
                        </div>
                        @endforeach

                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <p class="text-xs text-slate-600">Deseabilidad social (validez): <span class="font-mono">{{ $els['ds']['puntaje'] }}/{{ $els['ds']['maximo'] }}</span>
                                @if($els['ds']['idealizado']) <span class="text-red-700 font-semibold">— posibles respuestas idealizadas</span> @endif
                            </p>
                        </div>

                        <p class="text-[10px] text-slate-400">Baremo provisional, requiere validación local; autorreporte, usar junto con entrevista y SJT.</p>
                    </div>
                </div>
                @endif
                @endif
                {{-- ── fin ELS-CLUB ── --}}

                {{-- ── INTERPRETACIÓN DE RESULTADOS DIMENSIONAL (solo RRHH/Admin) ── --}}
                @if($assignment->dimensionScores->isNotEmpty() && !in_array($assignment->test->test_type, ['sjt_lider_sst', 'emc_club', 'els_club'], true))
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-3.5 h-3.5 text-brand-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <h4 class="text-xs font-semibold text-brand-700 uppercase tracking-wider">Interpretación de resultados</h4>
                        <span class="ml-auto text-[10px] font-semibold bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full uppercase tracking-wide">Solo RRHH</span>
                    </div>

                    <div class="space-y-3">
                        @foreach($assignment->dimensionScores as $dim)
                        <div class="bg-slate-50/70 rounded-lg p-3">
                            <div class="flex items-center justify-between gap-3 mb-1.5">
                                <span class="text-sm font-medium text-slate-800">{{ $dim->dimension_name }}</span>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    <span class="text-xs text-slate-500 font-mono">{{ number_format($dim->normalized_score, 0) }}%</span>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full
                                        @if($dim->level === 'muy_alto') bg-emerald-100 text-emerald-700
                                        @elseif($dim->level === 'alto') bg-brand-100 text-brand-700
                                        @elseif($dim->level === 'medio') bg-slate-200 text-slate-600
                                        @elseif($dim->level === 'bajo') bg-amber-100 text-amber-700
                                        @else bg-red-100 text-red-700
                                        @endif">
                                        {{ $dim->levelLabel() }}
                                    </span>
                                </div>
                            </div>
                            {{-- Barra de progreso --}}
                            <div class="w-full bg-slate-200 rounded-full h-1.5 mb-2 overflow-hidden">
                                @php
                                    $pct = max(0, min(100, (float)$dim->normalized_score));
                                    $barColor = match($dim->level) {
                                        'muy_alto' => 'bg-emerald-500',
                                        'alto'     => 'bg-brand-500',
                                        'medio'    => 'bg-slate-400',
                                        'bajo'     => 'bg-amber-400',
                                        default    => 'bg-red-400',
                                    };
                                @endphp
                                <div class="{{ $barColor }} h-1.5 rounded-full transition-all" x-data :style="{ width: '{{ $pct }}%' }"></div>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">{{ $dim->interpretation }}</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                {{-- ── fin interpretación ── --}}

                {{-- ── TSC-SL: estado y acciones del evaluador ── --}}
                @if($assignment->test->test_type === 'tsc_sl')
                @php
                    $tscSess = $candidate->tscSlSessions->firstWhere('assignment_id', $assignment->id);
                @endphp
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-3.5 h-3.5 text-teal-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h4 class="text-xs font-semibold text-teal-700 uppercase tracking-wider">TSC-SL — Test de Servicio al Cliente</h4>
                    </div>

                    @if(!$tscSess)
                        <p class="text-xs text-slate-400">El candidato aún no ha iniciado esta prueba.</p>
                    @elseif($tscSess->status === 'pending')
                        <p class="text-xs text-slate-400">En curso — Módulo 1 (SJT) pendiente.</p>
                    @elseif($tscSess->status === 'm1_done')
                        <p class="text-xs text-slate-400">En curso — Módulo 1 completado · Módulo 2 pendiente.</p>
                    @elseif($tscSess->status === 'm2_done')
                        <p class="text-xs text-slate-400">En curso — Módulos 1 y 2 completados · Módulo 3 pendiente.</p>
                    @elseif($tscSess->status === 'm3_submitted')
                        <div class="flex items-center justify-between flex-wrap gap-3 bg-amber-50 border border-amber-200 rounded-lg p-3">
                            <div>
                                <p class="text-xs font-semibold text-amber-700">Módulo 3 enviado — pendiente de calificación</p>
                                <p class="text-[11px] text-amber-600 mt-0.5">
                                    M1: {{ $tscSess->m1_score ?? '—' }}/60 · M2: {{ $tscSess->m2_score ?? '—' }}/150 · Enviado: {{ $tscSess->m3_submitted_at?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <a href="{{ route('admin.tsc-sl.score', $tscSess) }}" class="btn-primary btn-sm flex-shrink-0">
                                Calificar M3
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    @elseif($tscSess->status === 'completed')
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="flex items-center justify-between flex-wrap gap-3 mb-3">
                                <div class="flex items-center gap-3">
                                    <div>
                                        <p class="text-xs text-slate-400">Puntaje total</p>
                                        <p class="text-2xl font-bold text-slate-900">{{ $tscSess->total_score }}<span class="text-base text-slate-400 font-normal">/225</span></p>
                                    </div>
                                    <span class="text-xs font-bold border rounded-xl px-3 py-1 {{ $tscSess->performanceLevelColor() }}">
                                        {{ $tscSess->performanceLevelLabel() }}
                                    </span>
                                </div>
                                <a href="{{ route('admin.tsc-sl.results', $tscSess) }}" class="btn-ghost btn-sm flex-shrink-0">
                                    Ver resultados completos →
                                </a>
                            </div>
                            <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center text-xs">
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tscSess->m1_score }}/60</p>
                                    <p class="text-slate-400">M1 SJT</p>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tscSess->m2_score }}/150</p>
                                    <p class="text-slate-400">M2 Actitudes</p>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tscSess->m3_score }}/15</p>
                                    <p class="text-slate-400">M3 Escenarios</p>
                                </div>
                            </div>
                            @if($tscSess->dimension_scores)
                            <div class="mt-3 pt-3 border-t border-slate-200 grid grid-cols-2 gap-1.5 text-[11px]">
                                @foreach(['E1'=>'Empatía','E2'=>'Comunicación','P1'=>'Resolución','P2'=>'Cl. Difíciles','A1'=>'Proactividad','A2'=>'Regulación'] as $code=>$label)
                                <div class="flex justify-between gap-1">
                                    <span class="text-slate-400">{{ $code }} {{ $label }}</span>
                                    <span class="font-semibold text-slate-700">{{ $tscSess->dimension_scores[$code] ?? '—' }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    @endif
                </div>
                {{-- ── fin TSC-SL ── --}}
                @endif

                {{-- ── TSC-SL Hospitalidad: estado y acciones del evaluador ── --}}
                @if($assignment->test->test_type === 'tsc_sl_h')
                @php
                    $tscHSess = $candidate->tscSlSessions->firstWhere('assignment_id', $assignment->id);
                @endphp
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-3.5 h-3.5 text-orange-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h4 class="text-xs font-semibold text-orange-700 uppercase tracking-wider">TSC-SL Hospitalidad — Servicio de Mesa y F&B</h4>
                    </div>

                    @if(!$tscHSess)
                        <p class="text-xs text-slate-400">El candidato aún no ha iniciado esta prueba.</p>
                    @elseif($tscHSess->status === 'pending')
                        <p class="text-xs text-slate-400">En curso — Módulo 1 (SJT) pendiente.</p>
                    @elseif($tscHSess->status === 'm1_done')
                        <p class="text-xs text-slate-400">En curso — Módulo 1 completado · Módulo 2 pendiente.</p>
                    @elseif($tscHSess->status === 'm2_done')
                        <p class="text-xs text-slate-400">En curso — Módulos 1 y 2 completados · Módulo 3 pendiente.</p>
                    @elseif($tscHSess->status === 'm3_submitted')
                        <div class="flex items-center justify-between flex-wrap gap-3 bg-amber-50 border border-amber-200 rounded-lg p-3">
                            <div>
                                <p class="text-xs font-semibold text-amber-700">Módulo 3 enviado — pendiente de calificación</p>
                                <p class="text-[11px] text-amber-600 mt-0.5">
                                    M1: {{ $tscHSess->m1_score ?? '—' }}/60 · M2: {{ $tscHSess->m2_score ?? '—' }}/150 · Enviado: {{ $tscHSess->m3_submitted_at?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <a href="{{ route('admin.tsc-sl-h.score', $tscHSess) }}" class="btn-primary btn-sm flex-shrink-0">
                                Calificar M3
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    @elseif($tscHSess->status === 'completed')
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="flex items-center justify-between flex-wrap gap-3 mb-3">
                                <div class="flex items-center gap-3">
                                    <div>
                                        <p class="text-xs text-slate-400">Puntaje total</p>
                                        <p class="text-2xl font-bold text-slate-900">{{ $tscHSess->total_score }}<span class="text-base text-slate-400 font-normal">/225</span></p>
                                    </div>
                                    <span class="text-xs font-bold border rounded-xl px-3 py-1 {{ $tscHSess->performanceLevelColor() }}">
                                        {{ $tscHSess->performanceLevelLabel() }}
                                    </span>
                                </div>
                                <a href="{{ route('admin.tsc-sl-h.results', $tscHSess) }}" class="btn-ghost btn-sm flex-shrink-0">
                                    Ver resultados completos →
                                </a>
                            </div>
                            <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center text-xs">
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tscHSess->m1_score }}/60</p>
                                    <p class="text-slate-400">M1 SJT</p>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tscHSess->m2_score }}/150</p>
                                    <p class="text-slate-400">M2 Actitudes</p>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tscHSess->m3_score }}/15</p>
                                    <p class="text-slate-400">M3 Escenarios</p>
                                </div>
                            </div>
                            @if($tscHSess->dimension_scores)
                            <div class="mt-3 pt-3 border-t border-slate-200 grid grid-cols-2 gap-1.5 text-[11px]">
                                @foreach(['E1'=>'Empatía','E2'=>'Comunicación','P1'=>'Resolución','P2'=>'Cl. Difíciles','A1'=>'Proactividad','A2'=>'Regulación'] as $code=>$label)
                                <div class="flex justify-between gap-1">
                                    <span class="text-slate-400">{{ $code }} {{ $label }}</span>
                                    <span class="font-semibold text-slate-700">{{ $tscHSess->dimension_scores[$code] ?? '—' }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    @endif
                </div>
                {{-- ── fin TSC-SL Hospitalidad ── --}}
                @endif

                {{-- ── TTE-SL: estado y acciones del evaluador ── --}}
                @if($assignment->test->test_type === 'tte_sl')
                @php
                    $tteSess = $candidate->tteSlSessions->firstWhere('assignment_id', $assignment->id);
                @endphp
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-3.5 h-3.5 text-indigo-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <h4 class="text-xs font-semibold text-indigo-700 uppercase tracking-wider">TTE-SL — Test de Trabajo en Equipo</h4>
                    </div>

                    @if(!$tteSess)
                        <p class="text-xs text-slate-400">El candidato aún no ha iniciado esta prueba.</p>
                    @elseif($tteSess->status === 'pending')
                        <p class="text-xs text-slate-400">En curso — Módulo 1 (SJT) pendiente.</p>
                    @elseif($tteSess->status === 'm1_done')
                        <p class="text-xs text-slate-400">En curso — Módulo 1 completado · Módulo 2 pendiente.</p>
                    @elseif($tteSess->status === 'm2_done')
                        <p class="text-xs text-slate-400">En curso — Módulos 1 y 2 completados · Módulo 3 pendiente.</p>
                    @elseif($tteSess->status === 'm3_submitted')
                        <div class="flex items-center justify-between flex-wrap gap-3 bg-amber-50 border border-amber-200 rounded-lg p-3">
                            <div>
                                <p class="text-xs font-semibold text-amber-700">Módulo 3 enviado — pendiente de calificación</p>
                                <p class="text-[11px] text-amber-600 mt-0.5">
                                    M1: {{ $tteSess->m1_score ?? '—' }}/60 · M2: {{ $tteSess->m2_score ?? '—' }}/200 · Enviado: {{ $tteSess->m3_submitted_at?->format('d/m/Y H:i') }}
                                </p>
                            </div>
                            <a href="{{ route('admin.tte-sl.score', $tteSess) }}" class="btn-primary btn-sm flex-shrink-0">
                                Calificar M3
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    @elseif($tteSess->status === 'completed')
                        <div class="bg-slate-50 rounded-lg p-3">
                            <div class="flex items-center justify-between flex-wrap gap-3 mb-3">
                                <div class="flex items-center gap-3">
                                    <div>
                                        <p class="text-xs text-slate-400">Puntaje total</p>
                                        <p class="text-2xl font-bold text-slate-900">{{ $tteSess->total_score }}<span class="text-base text-slate-400 font-normal">/275</span></p>
                                    </div>
                                    <span class="text-xs font-bold border rounded-xl px-3 py-1 {{ $tteSess->performanceLevelColor() }}">
                                        {{ $tteSess->performanceLevelLabel() }}
                                    </span>
                                </div>
                                <a href="{{ route('admin.tte-sl.results', $tteSess) }}" class="btn-ghost btn-sm flex-shrink-0">
                                    Ver resultados completos →
                                </a>
                            </div>
                            <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center text-xs">
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tteSess->m1_score }}/60</p>
                                    <p class="text-slate-400">M1 SJT</p>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tteSess->m2_score }}/200</p>
                                    <p class="text-slate-400">M2 Actitudes</p>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $tteSess->m3_score }}/15</p>
                                    <p class="text-slate-400">M3 Escenarios</p>
                                </div>
                            </div>
                            @if($tteSess->dimension_scores)
                            <div class="mt-3 pt-3 border-t border-slate-200 grid grid-cols-2 gap-1.5 text-[11px]">
                                @foreach(['C1'=>'Contribución','C2'=>'Escucha','C3'=>'Apoyo','C4'=>'Conflicto','C5'=>'Responsabilidad','C6'=>'Adaptabilidad','C7'=>'Obj. Colectivo'] as $code=>$label)
                                <div class="flex justify-between gap-1">
                                    <span class="text-slate-400">{{ $code }} {{ $label }}</span>
                                    <span class="font-semibold text-slate-700">{{ $tteSess->dimension_scores[$code] ?? '—' }}</span>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    @endif
                </div>
                {{-- ── fin TTE-SL ── --}}
                @endif

            </div>
        </div>
        @empty
        <div class="card border-dashed">
            <div class="card-body py-10 text-center text-slate-400 text-sm">
                No hay pruebas asignadas aún. Usa el formulario de la izquierda para asignar una.
            </div>
        </div>
        @endforelse
    </div>

</div>
@endif {{-- /role !== hr --}}

@endsection
