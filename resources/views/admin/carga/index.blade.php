@extends('layouts.app')

@section('titulo', 'Carga de datos')
@section('seccion', 'Administración')

@use('App\Services\ImportadorCsv')
@use('App\Models\Importacion')

@php
    $perfilVacio = ['nombre' => ''];
    foreach (array_keys(ImportadorCsv::CAMPOS) as $campo) {
        $perfilVacio["columnas[$campo]"] = '';
    }
@endphp

@section('acciones')
    <a href="{{ route('admin.carga.plantilla') }}" class="btn-secundario">Descargar plantilla CSV</a>
@endsection

@section('contenido')
    {{-- PASO 2: revisión de un archivo subido --}}
    @if ($revision)
        <section class="flex flex-col gap-5 rounded-xl border border-acento-600 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-600">Revisión antes de importar</p>
                    <h2 class="font-display text-xl font-semibold">{{ $revision->nombre_archivo }}</h2>
                    <p class="text-sm text-slate-600">{{ $revision->corte->etiqueta() }} · {{ $revision->perfil?->nombre ?? 'Sin perfil (columnas con nombres de SATDE)' }} · {{ $revision->tipo === 'historico' ? 'Histórica' : 'De corte' }}</p>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.carga.cancelar', $revision) }}" data-confirmar="¿Cancelar esta carga? No se guardará nada.">
                        @csrf @method('DELETE')

                        <button type="submit" class="btn-secundario">Cancelar</button>
                    </form>
                    @if ($revision->filas_validas > 0)
                        <form method="POST" action="{{ route('admin.carga.confirmar', $revision) }}"
                              data-confirmar="Se guardarán {{ $revision->filas_validas }} registros. ¿Continuar?">
                            @csrf
                            <button type="submit" class="btn-primario">Importar {{ $revision->filas_validas }} filas válidas</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3">
                <div class="rounded-lg border border-green-300 bg-green-50 p-4">
                    <p class="text-sm text-green-900">Filas válidas</p>
                    <p class="font-display text-2xl font-semibold text-green-800">{{ $revision->filas_validas }}</p>
                </div>
                <div class="rounded-lg border border-red-300 bg-red-50 p-4">
                    <p class="text-sm text-red-900">Filas con error (se omitirán)</p>
                    <p class="font-display text-2xl font-semibold text-red-800">{{ $revision->filas_error }}</p>
                </div>
            </div>

            @if ($revision->errores->isNotEmpty())
                <div class="flex flex-col gap-2">
                    <h3 class="text-sm font-semibold">Errores encontrados</h3>
                    <div class="max-h-72 overflow-y-auto rounded-lg border border-red-200">
                        <table class="tabla w-full border-collapse">
                            <thead class="sticky top-0 bg-white"><tr><th>Fila</th><th>Dato</th><th>Problema</th></tr></thead>
                            <tbody>
                            @foreach ($revision->errores as $error)
                                <tr>

                                    <td class="tabular-nums">{{ $error->fila }}</td>
                                    <td>{{ ImportadorCsv::CAMPOS[$error->columna][0] ?? '—' }}</td>
                                    <td class="text-red-800">{{ $error->mensaje }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($vistaPrevia)
                <div class="flex flex-col gap-2">
                    <h3 class="text-sm font-semibold">Vista previa de filas válidas (primeras {{ count($vistaPrevia) }})</h3>
                    @php $columnas = collect($vistaPrevia)->flatMap(fn ($f) => array_keys($f))->unique()->diff(['fila', 'alumno_id'])->values(); @endphp
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="tabla w-full min-w-[720px] border-collapse">
                            <thead><tr><th>Fila</th>@foreach ($columnas as $c)<th>{{ $c === 'matricula' ? 'Matrícula' : (ImportadorCsv::CAMPOS[$c][0] ?? $c) }}</th>@endforeach</tr></thead>
                            <tbody>
                            @foreach ($vistaPrevia as $fila)
                                <tr>
                                    <td class="tabular-nums text-slate-600">{{ $fila['fila'] }}</td>
                                    @foreach ($columnas as $c)
                                        @php $v = $fila[$c] ?? null; @endphp
                                        <td class="tabular-nums">{{ is_bool($v) ? ($v ? 'Sí' : 'No') : ($v ?? '—') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            @endif
        </section>
    @else
        {{-- PASO 1: subir archivo --}}
        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">Subir archivo</h2>
                <p class="text-sm text-slate-600">Archivo CSV del sistema escolar (si viene en Excel: <i>Archivo → Guardar como → CSV</i>). Primero se revisa; nada se guarda hasta que confirmes.</p>
            </div>
            <form method="POST" action="{{ route('admin.carga.store') }}" enctype="multipart/form-data" class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] items-start gap-4">
                @csrf
                <x-campo nombre="corte_id" etiqueta="Corte" requerido>
                    <select name="corte_id" class="campo" required>
                        @foreach ($cortes as $corte)
                            <option value="{{ $corte->id }}" @selected(old('corte_id', $cortes->firstWhere('es_actual', true)?->id) == $corte->id)>{{ $corte->etiqueta() }}{{ $corte->es_actual ? ' (actual)' : '' }}</option>
                        @endforeach
                    </select>
                </x-campo>
                <x-campo nombre="perfil_importacion_id" etiqueta="Perfil de importación" ayuda="Dice qué columna del archivo es cada dato.">
                    <select name="perfil_importacion_id" class="campo">
                        <option value="">Sin perfil (columnas con nombres de SATDE)</option>
                        @foreach ($perfiles as $perfil)
                            <option value="{{ $perfil->id }}" @selected(old('perfil_importacion_id') == $perfil->id)>{{ $perfil->nombre }}</option>
                        @endforeach
                    </select>
                </x-campo>
                <x-campo nombre="tipo" etiqueta="Tipo de carga" ayuda="Histórica = datos de generaciones pasadas con su estado final, para entrenar el modelo.">
                    <select name="tipo" class="campo">
                        <option value="corte" @selected(old('tipo', 'corte') === 'corte')>De corte (alumnos actuales)</option>
                        <option value="historico" @selected(old('tipo') === 'historico')>Histórica (para entrenar)</option>
                    </select>
                </x-campo>

                <x-campo nombre="archivo" etiqueta="Archivo CSV" requerido>
                    <input type="file" name="archivo" accept=".csv,text/csv" required
                           class="campo py-2 file:mr-3 file:rounded-md file:border-0 file:bg-acento-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-acento-800">
                </x-campo>
                <div class="col-span-full flex justify-end">
                    <button type="submit" class="btn-primario">Subir y revisar</button>
                </div>
            </form>
        </section>
    @endif

    {{-- Perfiles de importación --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-lg font-semibold">Perfiles de importación</h2>
                <p class="text-sm text-slate-600">Se configuran una vez por cada tipo de reporte del sistema escolar.</p>
            </div>
            <button type="button" class="btn-secundario"
                    data-modal="modal-perfil" data-titulo="Nuevo perfil de importación" data-metodo="POST"
                    data-accion="{{ route('admin.perfiles.store') }}"
                    data-registro="{{ json_encode($perfilVacio) }}">+ Nuevo perfil</button>
        </div>
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[640px] border-collapse">
                <thead><tr><th>Nombre</th><th>Columnas del archivo</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                @forelse ($perfiles as $perfil)
                    @php
                        $registro = ['nombre' => $perfil->nombre];
                        foreach (array_keys(ImportadorCsv::CAMPOS) as $campo) {
                            $registro["columnas[$campo]"] = array_search($campo, $perfil->mapeo, true) ?: '';

                        }
                    @endphp
                    <tr>
                        <td class="font-semibold">{{ $perfil->nombre }}</td>
                        <td class="text-xs text-slate-600">{{ implode(', ', array_keys($perfil->mapeo)) }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn-chico"
                                        data-modal="modal-perfil" data-titulo="Editar perfil" data-metodo="PUT"
                                        data-accion="{{ route('admin.perfiles.update', $perfil) }}"
                                        data-registro="{{ json_encode($registro) }}">Editar</button>
                                <x-boton-eliminar :accion="route('admin.perfiles.destroy', $perfil)" mensaje="¿Eliminar el perfil {{ $perfil->nombre }}?"/>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-8 text-center text-slate-600">Sin perfiles. Sin perfil, el archivo debe usar los nombres de columna de la plantilla.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Historial --}}
    <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-display text-lg font-semibold">Cargas recientes</h2>
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[720px] border-collapse">
                <thead><tr><th>Fecha</th><th>Archivo</th><th>Corte</th><th>Válidas</th><th>Con error</th><th>Estado</th><th><span class="sr-only">Acción</span></th></tr></thead>
                <tbody>
                @forelse ($historial as $carga)
                    <tr>

                        <td class="whitespace-nowrap text-slate-600">{{ $carga->created_at?->translatedFormat('d M Y H:i') }}</td>
                        <td>{{ $carga->nombre_archivo }}</td>
                        <td>{{ $carga->corte->etiqueta() }}</td>
                        <td class="tabular-nums">{{ $carga->filas_validas }}</td>
                        <td class="tabular-nums">{{ $carga->filas_error }}</td>
                        <td>
                            <span @class([
                                'inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                'bg-green-100 text-green-800' => $carga->estado === 'importada',
                                'bg-amber-100 text-amber-800' => in_array($carga->estado, ['validando', 'con_errores']),
                                'bg-slate-100 text-slate-600' => $carga->estado === 'cancelada',
                            ])>{{ Importacion::ESTADOS[$carga->estado] }}</span>
                        </td>
                        <td>
                            @if (in_array($carga->estado, ['validando', 'con_errores']))
                                <a href="{{ route('admin.carga.index', ['revisar' => $carga->id]) }}" class="btn-chico">Revisar</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-600">Todavía no hay cargas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <x-modal id="modal-perfil" titulo="Nuevo perfil de importación" :accion="route('admin.perfiles.store')" ancho="max-w-3xl">
        <x-campo nombre="nombre" etiqueta="Nombre del perfil" requerido maxlength="80" placeholder="Reporte de calificaciones del SII"/>
        <p class="text-sm text-slate-600">Escribe el <b>nombre exacto de la columna</b> en tu archivo para cada dato. Deja vacío lo que tu reporte no traiga.</p>
        <div class="grid grid-cols-2 gap-x-4 gap-y-3">
            @foreach (ImportadorCsv::CAMPOS as $campo => [$etiqueta, $obligatorio])

                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ $etiqueta }}@if ($obligatorio) <span class="text-red-700" aria-hidden="true">*</span>@endif</span>
                    <input type="text" name="columnas[{{ $campo }}]" value="{{ old("columnas.$campo") }}" maxlength="60" class="campo" placeholder="Ej. {{ mb_strtoupper($campo) }}">
                    @error("columnas.$campo")
                    <span data-error class="text-xs font-normal text-red-700">{{ $message }}</span>
                    @enderror
                </label>
            @endforeach
        </div>
    </x-modal>
@endsection
