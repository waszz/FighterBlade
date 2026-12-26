{{-- Crear y editar un set. guardar: el método. boton: su texto. Al editar, los gifs que ya están vienen en las propiedades ...Guardado --}}
@php
    $gifs = ['gifPersonaje' => 'Quieto', 'gifAtaque' => 'Ataque', 'gifDefensa' => 'Defensa', 'gifCritico' => 'Crítico', 'gifEspecial' => 'Especial', 'gifVictoria' => 'Victoria', 'gifDerrota' => 'Derrota'];
    $partes = ['equipo' => 'Equipo', 'entrenamiento' => 'Entrenamiento', 'accesorio' => 'Accesorio'];
    $guardado = fn ($campo) => ($ruta = $this->{$campo . 'Guardado'} ?? null) ? \Illuminate\Support\Facades\Storage::url($ruta) : null;
@endphp
<form wire:submit="{{ $guardar }}" class="space-y-4">
    <section class="metal-panel rounded-xl p-4">
        <h2 class="admin-titulo">Datos</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="block">
                <span class="admin-etiqueta">Nombre</span>
                <input type="text" wire:model="titulo" class="admin-campo">
                @error('titulo') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="admin-etiqueta">Nivel (de 5 en 5)</span>
                <input type="number" wire:model="nivel" min="5" max="100" step="5" class="admin-campo">
                @error('nivel') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
            </label>
            <label class="block">
                <span class="admin-etiqueta">Tipo de daño</span>
                <select wire:model="tipo" class="admin-campo">
                    <option value="fisico">Físico</option>
                    <option value="elemental">Elemental</option>
                    <option value="hibrido">Híbrido</option>
                </select>
                @error('tipo') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    <section class="metal-panel rounded-xl p-4">
        <h2 class="admin-titulo">Foto y gifs</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <x-admin-archivo campo="imagen" etiqueta="Foto" :nuevo="$imagen" :actual="$guardado('imagen')" accept=".jpg,.jpeg,.png" />
            @foreach ($gifs as $campo => $etiqueta)
                <x-admin-archivo :campo="$campo" :etiqueta="$etiqueta" :nuevo="$this->$campo" :actual="$guardado($campo)" />
            @endforeach
        </div>
    </section>

    <section class="metal-panel rounded-xl p-4">
        <h2 class="admin-titulo">Partes del set</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ($partes as $campo => $etiqueta)
                <div class="space-y-2">
                    <x-admin-archivo :campo="$campo . '_imagen'" :etiqueta="$etiqueta" :nuevo="$this->{$campo . '_imagen'}" :actual="$this->{$campo . '_imagen_preview'} ?? null" accept=".jpg,.jpeg,.png" />
                    <input type="text" wire:model="{{ $campo }}_nombre" placeholder="Nombre de la parte" aria-label="Nombre de {{ strtolower($etiqueta) }}" class="admin-campo">
                    @error($campo . '_nombre') <span class="text-xs text-red-400">{{ $message }}</span> @enderror
                </div>
            @endforeach
        </div>
    </section>

    <section class="metal-panel rounded-xl p-4">
        <h2 class="admin-titulo !mb-1">Poderes</h2>
        <p class="mb-3 text-xs text-gray-400">Opcional, hasta 3. Los usa el set cuando sale como rival. A los jugadores no se los da: los consiguen en la fusión de la Herrería.</p>
        @error('poderesSeleccionados') <p class="mb-2 text-sm text-red-400">{{ $message }}</p> @enderror
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($poderesDisponibles as $poder)
                <label wire:key="poder-{{ $poder->id }}" class="admin-opcion">
                    <input type="checkbox" wire:model="poderesSeleccionados" value="{{ $poder->id }}" class="mt-1 h-4 w-4 shrink-0 accent-yellow-400">
                    <x-icono-poder :poder="$poder" tam="w-8 h-8" />
                    <span class="min-w-0"><b class="block text-sm">{{ $poder->nombre }}</b><span class="block text-xs leading-snug text-gray-400">{{ $poder->descripcion }}</span></span>
                </label>
            @endforeach
        </div>
    </section>

    {{-- Con el Poder de Batalla estos números ya no cambian lo que suma un set: quedan guardados, pero cerrados --}}
    <details class="metal-panel rounded-xl p-4" wire:ignore.self>
        <summary class="cursor-pointer text-sm font-bold text-gray-300">Atributos y requisitos (sistema anterior)</summary>
        <p class="mt-2 text-xs text-gray-400">Con el Poder de Batalla, cada parte suma poder según el nivel del set. Estos números quedan guardados, pero no hace falta tocarlos.</p>
        <p class="mt-3 text-center text-sm">Puntos: <b>{{ $puntosTotales }}</b> · usados <b>{{ $puntosUsados }}</b> · quedan <b class="text-yellow-300">{{ $puntosRestantes }}</b></p>
        <div class="mt-3 space-y-4">
            @foreach ($partes as $campo => $etiqueta)
                <div>
                    <h3 class="mb-2 text-sm font-bold text-yellow-300">{{ $etiqueta }}</h3>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (array_keys($statsBase) as $stat)
                            <div class="rounded border border-black bg-black/40 p-2">
                                <div class="flex flex-wrap items-center gap-1 text-xs">
                                    <span class="w-full font-bold capitalize">{{ $stat }}</span>
                                    @foreach ([10, 5, 1] as $n)<button type="button" wire:click="decrementarStat('{{ $stat }}','{{ $campo }}', {{ $n }})" class="rounded border border-black bg-red-700 px-1.5 py-0.5 font-bold hover:bg-red-600">-{{ $n }}</button>@endforeach
                                    <b class="w-8 text-center text-sm">{{ $this->{'ajustesManuales' . ucfirst($campo)}[$stat] ?? 0 }}</b>
                                    @foreach ([1, 5, 10] as $n)<button type="button" wire:click="incrementarStat('{{ $stat }}','{{ $campo }}', {{ $n }})" class="rounded border border-black bg-green-700 px-1.5 py-0.5 font-bold hover:bg-green-600">+{{ $n }}</button>@endforeach
                                </div>
                                @if ($nivel >= 10)
                                    <label class="mt-2 flex items-center gap-2 text-xs text-gray-400">Requisito
                                        <input type="number" min="0" max="{{ $nivel }}" wire:model="requisitos{{ ucfirst($campo) }}.{{ $stat }}" class="admin-campo !w-20 !py-1 !text-xs">
                                    </label>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </details>

    <div class="metal-panel sticky bottom-2 z-10 flex items-center justify-center gap-3 rounded-xl p-2">
        @if ($errors->any())<span class="text-sm font-bold text-red-400">Falta completar algo: revisá lo marcado en rojo.</span>@endif
        <button type="submit" wire:loading.attr="disabled" class="boton-metal boton-verde !px-8">{{ $boton }}</button>
    </div>
</form>
