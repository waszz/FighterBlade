{{-- Campo de los formularios del Perfil: etiqueta, casilla y sus errores --}}
@props(['nombre', 'etiqueta', 'errores' => []])
<label class="block">
    <span class="admin-etiqueta">{{ $etiqueta }}</span>
    <input name="{{ $nombre }}" {{ $attributes->merge(['type' => 'text', 'required' => true, 'class' => 'admin-campo']) }}>
    @foreach ($errores as $error)
        <span class="mt-1 block text-sm font-bold text-red-400">{{ $error }}</span>
    @endforeach
</label>
