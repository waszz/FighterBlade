{{-- Elegir los colores del muñeco (App\Support\Muneco), con la vista previa. El componente de Livewire usa el trait EligeAspecto.
     Se ve sin equipamientos, porque taparían los colores --}}
@php
    $grupos = ['pelo' => ['Pelo', \App\Support\Muneco::PELO], 'ojos' => ['Ojos', \App\Support\Muneco::OJOS], 'ropa' => ['Ropa', \App\Support\Muneco::ROPA]];
    // Las rutas con el color por poner: {pelo}, {ojos} y {ropa}
    $capas = array_map(fn ($ruta) => asset("storage/{$ruta}"), array_reverse(\App\Support\Muneco::capas('{pelo}', '{ojos}', '{ropa}')));
@endphp
<div x-data="{
        pelo: $wire.entangle('pelo'), ojos: $wire.entangle('ojos'), ropa: $wire.entangle('ropa'), capas: @js($capas),
        fondo() { return 'background-image:' + this.capas.map(r => 'url(\'' + r.replace('%7B', '{').replace('%7D', '}').replace('{pelo}', this.pelo).replace('{ojos}', this.ojos).replace('{ropa}', this.ropa) + '\')').join(',') },
        azar() { @foreach ($grupos as $cual => [, $colores]) { const c = @js(array_keys($colores)); this.{{ $cual }} = c[Math.floor(Math.random() * c.length)]; } @endforeach }
     }" {{ $attributes }}>
    <div class="heroe-tarjeta mx-auto h-48 w-48" style="--heroe:#5b7fa6">
        <span class="muneco"><span class="muneco-capas" :style="fondo()"></span></span>
    </div>
    <button type="button" @click="azar()" class="metal-boton mx-auto mt-2 block rounded bg-gradient-to-b from-gray-600 to-gray-800 px-3 py-1 text-xs font-bold text-white"><i class="fa-solid fa-shuffle"></i> Al azar</button>
    @foreach ($grupos as $cual => [$titulo, $colores])
    <div class="mt-3 flex items-center gap-2">
        <span class="w-12 shrink-0 text-sm font-bold text-yellow-300">{{ $titulo }}</span>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($colores as $clave => $color)
            <button type="button" @click="{{ $cual }} = '{{ $clave }}'" :class="{{ $cual }} === '{{ $clave }}' && 'heroe-elegido'" title="{{ ucfirst($clave) }}" aria-label="{{ $titulo }} {{ $clave }}"
                    class="h-7 w-7 rounded border-2 border-black shadow-[0_0_0_1px_#868d99]" style="background:{{ $color }}"></button>
            @endforeach
        </div>
    </div>
    @endforeach
</div>
