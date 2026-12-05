@extends('layouts.app')

@section('titulo', $titulo)
@section('seccion', 'En construcción')

@section('contenido')
    <section class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <p class="text-base text-slate-700">Esta pantalla se programa en el <b>Sprint {{ $sprint }}</b>.</p>
        <p class="mt-2 text-sm text-slate-600">Puedes ver cómo se verá en el boceto interactivo del proyecto.</p>
    </section>
@endsection
