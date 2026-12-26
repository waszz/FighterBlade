{{-- Destruir (Herrería): se eligen los objetos tocándolos y se destruyen todos juntos. La elección y la cuenta van en el navegador; el servidor
     vuelve a calcular todo (App\Support\Desguace) --}}
@php
    use App\Support\Desguace;
    use App\Support\Gemas;
    use App\Support\Herreria;
    $premios = $destruibles->mapWithKeys(fn ($o) => [$o->id => Desguace::premio($o) + [
        // Los que duele perder: el cartel avisa
        'valioso' => $o->forja > Herreria::FORJA_SEGURA || ! empty($o->poderes_fusion) || in_array(Desguace::rareza($o), ['epico', 'legendario'], true),
        'simple' => ! $o->forja && empty($o->poderes_fusion) && Desguace::rareza($o) === 'comun',
    ]]);
@endphp
@if ($destruibles->isEmpty())
    <p class="p-6 rounded-xl text-center text-gray-300 {{ $panel3d }}">No tenés nada para destruir. Lo que llevás puesto y lo que está en venta no aparece.</p>
@else
<div wire:key="destruir-{{ md5($destruibles->pluck('id')->join('-')) }}" class="space-y-3"
     x-data="{
        premios: @js((object) $premios->all()), elegidos: [], abierto: false,
        tocar(id) { this.elegidos = this.elegidos.includes(id) ? this.elegidos.filter(x => x !== id) : [...this.elegidos, id] },
        simples() { return Object.keys(this.premios).map(Number).filter(id => this.premios[id].simple) },
        get oro() { return this.elegidos.reduce((t, id) => t + this.premios[id].oro, 0) },
        gemas(tipo) { return this.elegidos.reduce((t, id) => t + (this.premios[id].tipo === tipo ? this.premios[id].gemas : 0), 0) },
        get valiosos() { return this.elegidos.filter(id => this.premios[id].valioso).length },
        numero: (n) => n.toLocaleString('es-UY'),
        destruir() { this.abierto = false; this.$wire.destruir(this.elegidos) },
     }">
    <div class="flex flex-wrap justify-center gap-2">
        <button type="button" x-on:click="elegidos = simples()" x-bind:disabled="! simples().length" class="boton-metal" title="Los comunes en +0 y sin poderes">Elegir los comunes sin forjar</button>
        <button type="button" x-on:click="elegidos = []" x-bind:disabled="! elegidos.length" class="boton-metal">Quitar todos</button>
    </div>

    <div class="flex flex-wrap justify-center gap-3 max-h-[26rem] overflow-y-auto p-3">
        @foreach ($destruibles as $opcion)
            @php
                [$bordeParte, $textoParte] = $coloresParte[$opcion->tipo];
                $premio = $premios[$opcion->id];
            @endphp
            <button type="button" wire:key="destruir-obj-{{ $opcion->id }}" x-on:click="tocar({{ $opcion->id }})" x-bind:aria-pressed="elegidos.includes({{ $opcion->id }})"
                    class="relative w-24 p-2 rounded-lg text-center hover:brightness-125 {{ $caja3d }}" x-bind:class="elegidos.includes({{ $opcion->id }}) && 'ring-2 ring-red-500'">
                <span x-show="elegidos.includes({{ $opcion->id }})" x-cloak class="absolute top-1 right-1 z-10 text-base leading-none">✅</span>
                <x-marco-parte :tipo="$opcion->tipo" :forja="$opcion->forja" :rareza="$opcion->rareza" :nivel="$opcion->nivel" class="w-16 h-16 mt-1 mb-2.5 mx-auto">
                    <img src="{{ asset('storage/posts/' . $opcion->imagen) }}" alt="" loading="lazy" class="w-full h-full rounded object-cover border-2 {{ $bordeParte }}">
                </x-marco-parte>
                <span class="mt-1.5 block text-[11px] font-bold truncate" title="{{ $opcion->nombre }}">{{ $opcion->nombre }}</span>
                <span class="block text-[10px] uppercase {{ $textoParte }}">{{ $opcion->tipo === 'joya' ? 'Anillo' : $opcion->tipo }}</span>
                <span class="block text-[10px] text-gray-400">
                    @if ($premio['rareza'] !== 'comun')<b class="{{ \App\Support\Botin::RAREZAS[$premio['rareza']]['texto'] }}">{{ \App\Support\Botin::RAREZAS[$premio['rareza']]['nombre'] }}</b>@else Nv {{ $opcion->nivel }}@endif
                    · <b class="text-yellow-300">+{{ (int) $opcion->forja }}</b>
                </span>
                @if (! empty($opcion->poderes_fusion))<span class="block text-[10px] font-bold text-purple-300">Con poder</span>@endif
                <span class="mt-1 flex items-center justify-center gap-1 text-[11px] font-bold text-yellow-300"><img src="{{ asset('images/oro.png?v=3') }}" alt="oro" class="h-3.5 w-3.5">{{ number_format($premio['oro'], 0, ',', '.') }}</span>
                <span class="flex items-center justify-center gap-1 text-[11px] font-bold {{ Gemas::TIPOS[$premio['tipo']]['texto'] }}"><x-gema :tipo="$premio['tipo']" class="!w-3.5 !h-3.5" />×{{ $premio['gemas'] }} <span class="text-gray-300">{{ $premio['chance'] }}%</span></span>
            </button>
        @endforeach
    </div>

    <div class="p-4 rounded-xl text-center {{ $panel3d }}">
        <p x-show="! elegidos.length" class="text-sm text-gray-300">Tocá los objetos que querés destruir.</p>
        <div x-show="elegidos.length" x-cloak>
            <p class="text-sm">Vas a recibir <b class="text-yellow-300" x-text="numero(oro) + ' de oro'"></b></p>
            <p class="mt-1 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs text-gray-300">
                <span>Y, si salen, hasta:</span>
                @foreach (Gemas::TIPOS as $tipo => $datos)
                    <span x-show="gemas('{{ $tipo }}')" class="inline-flex items-center gap-1 font-bold {{ $datos['texto'] }}"><x-gema :tipo="$tipo" /><span x-text="numero(gemas('{{ $tipo }}'))"></span></span>
                @endforeach
            </p>
        </div>
        <button type="button" x-on:click="abierto = true" x-bind:disabled="! elegidos.length" wire:loading.attr="disabled"
                class="mt-3 w-full py-2 rounded font-bold uppercase text-white {{ $boton3d }} from-red-500 to-red-800">Destruir <span x-show="elegidos.length" x-text="'(' + elegidos.length + ')'"></span></button>
    </div>

    <template x-teleport="body">
        <div x-show="abierto" x-cloak x-transition.opacity x-on:click.self="abierto = false" x-on:keydown.escape.window="abierto = false"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 px-3">
            <div class="panel-metal w-full max-w-xs p-4 text-center text-white">
                <h3 class="text-lg font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]" x-text="elegidos.length === 1 ? '¿Destruir este objeto?' : '¿Destruir ' + elegidos.length + ' objetos?'"></h3>
                <p class="mt-1 text-sm text-gray-300">Los perdés para siempre. Recibís <b class="text-yellow-300" x-text="numero(oro) + ' de oro'"></b> y chance de gemas.</p>
                <p x-show="valiosos" class="mt-2 text-sm font-bold text-red-400"
                   x-text="'⚠ ' + (valiosos === 1 ? 'Uno es valioso' : valiosos + ' son valiosos') + ': épico, legendario, con poder o en más de +{{ Herreria::FORJA_SEGURA }}.'"></p>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <button type="button" x-on:click="destruir()" class="metal-boton py-2 rounded-lg font-bold text-white bg-gradient-to-b from-red-500 to-red-800">Destruir</button>
                    <button type="button" x-on:click="abierto = false" class="metal-boton py-2 rounded-lg font-bold text-white bg-gradient-to-b from-gray-600 to-gray-800">Cancelar</button>
                </div>
            </div>
        </div>
    </template>
</div>
@endif
