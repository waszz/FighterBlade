{{-- Poner en venta un objeto o una poción del inventario, o cambiarle el precio: cuánto y en qué moneda. $enVenta: el que ya lo está, o null --}}
<div class="tarjeta-vender">
    <input type="number" min="1" max="{{ \App\Models\Objeto::PRECIO_MAXIMO }}" step="1" wire:model="precioVenta" placeholder="Precio" aria-label="Precio de venta" class="campo-metal text-center" />
    @foreach (\App\Models\Objeto::MONEDAS as $moneda => $datos)
    <label title="Cobrar en {{ $datos['titulo'] }}">
        <input type="radio" wire:model="monedaVenta" value="{{ $moneda }}" class="sr-only">
        <img src="{{ asset($moneda === 'diamante' ? 'images/diamante.png?v=3' : 'images/oro.png?v=3') }}" alt="{{ $datos['titulo'] }}">
    </label>
    @endforeach
    <button type="button" wire:click="venderObjeto({{ $objeto->id }})" class="boton-metal boton-oro">{{ $objeto->precio_venta ? 'Cambiar' : 'Vender' }}</button>
</div>
@if ($objeto->precio_venta)
<button type="button" wire:click="quitarVentaObjeto({{ $objeto->id }})" class="boton-metal">Quitar venta</button>
@endif
