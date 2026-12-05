@props(['accion', 'mensaje' => '¿Seguro que quieres eliminar este registro?', 'texto' => 'Eliminar'])

<form method="POST" action="{{ $accion }}" data-confirmar="{{ $mensaje }}" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn-chico-peligro">{{ $texto }}</button>
</form>
