@php
    use App\Models\Post;

    $panel3d = 'metal-panel';
    $boton3d = 'metal-boton font-bold rounded';
    $colorTipo = ['fisico' => 'text-red-400', 'elemental' => 'text-blue-400', 'hibrido' => 'text-purple-400'];
    $hechas = count($completadas);
@endphp

<div class="text-white p-4 max-lg:px-11 max-w-4xl mx-auto space-y-4"
     x-data="{ recup: {{ $recuperacion }}, finRecup: Date.now() / 1000 + {{ $recuperacion }} }"
     x-init="setInterval(() => recup = Math.max(0, Math.ceil(finRecup - Date.now() / 1000)), 500)">
    <x-aviso-recuperacion />
    {{-- Encabezado y progreso --}}
    <div class="{{ $panel3d }} rounded-xl border border-amber-600 p-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-2xl font-bold text-amber-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="misiones" class="align-middle" /> Misiones</h2>
                <p class="text-sm text-gray-300">Derrotá a cada rival para desbloquear el siguiente. Cada misión se gana una sola vez.</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-bold text-amber-200">{{ $hechas }} / {{ $total }} completadas</p>
                <div class="mt-1 w-48 h-2.5 rounded-full bg-gray-800 border border-black overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-amber-500 to-yellow-300" style="width: {{ $total ? round($hechas / $total * 100) : 0 }}%"></div>
                </div>
            </div>
        </div>
        @if (! $siguiente && $total)
            <p class="mt-3 text-center font-bold text-yellow-300">🏆 ¡Completaste todas las misiones!</p>
            <div class="mt-2 text-center">
                <button wire:click="empezarDeNuevo" wire:loading.attr="disabled"
                    class="metal-boton px-5 py-2 rounded-lg text-white font-bold bg-gradient-to-b from-amber-500 to-amber-800">
                    <i class="fa-solid fa-rotate-right"></i> Empezar de nuevo (vuelta {{ $vuelta + 1 }}, rivales desde nivel {{ 100 * $vuelta + 1 }})
                </button>
            </div>
        @endif
    </div>

    @include('livewire.partials.mini-pase')

    {{-- Escalera --}}
    <div class="space-y-2">
        @if ($desde > 0)
            <p class="text-center text-xs text-gray-400 font-bold">⋮ {{ $desde }} misiones completadas más arriba ⋮</p>
        @endif
        @foreach ($misiones as $mision)
            @php
                $rival = $mision->rival;
                $hecha = isset($completadas[$mision->id]);
                $esSiguiente = $siguiente && $siguiente->id === $mision->id;
                $bloqueada = ! $hecha && ! $esSiguiente;
            @endphp
            <div wire:key="mision-{{ $mision->id }}" @if ($esSiguiente) data-siguiente @endif
                 class="metal-etiqueta !border-[3px] relative overflow-hidden rounded-xl flex items-stretch
                        {{ $esSiguiente ? 'border-amber-400 shadow-[0_0_14px_rgba(251,191,36,0.45)]' : ($hecha ? 'border-green-700' : 'border-gray-700') }}">
                {{-- Escenario de fondo --}}
                <img src="{{ asset('storage/posts/' . $mision->escenario) }}" alt="" loading="lazy"
                     class="absolute inset-0 w-full h-full object-cover {{ $bloqueada ? 'opacity-20 grayscale' : 'opacity-40' }}">
                <div class="absolute inset-0 bg-gradient-to-r from-black/90 via-black/60 to-black/80"></div>

                {{-- Tocando la card (no el botón) se abre el modal del rival --}}
                <div class="relative flex items-center gap-3 p-2 w-full {{ $bloqueada ? '' : 'cursor-pointer' }}"
                     @unless ($bloqueada) wire:click="verRival({{ $mision->id }})" title="Ver rival" @endunless>
                    {{-- Número --}}
                    <div class="w-10 shrink-0 text-center text-lg font-extrabold {{ $esSiguiente ? 'text-amber-300' : ($hecha ? 'text-green-400' : 'text-gray-500') }} [text-shadow:0_2px_0_#000]">
                        {{ $mision->orden }}
                    </div>

                    {{-- Rival: su imagen (no el gif), como en la Torre --}}
                    @if ($bloqueada)
                        <div class="w-12 h-12 shrink-0 rounded-full border-2 border-black bg-black/70 flex items-center justify-center text-xl">🔒</div>
                    @else
                        <img src="{{ asset('storage/' . $rival->imagen) }}" alt="{{ $rival->titulo }}" loading="lazy"
                             class="w-12 h-12 shrink-0 rounded-full object-cover border-2 border-black">
                    @endif

                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-lg truncate [text-shadow:0_2px_0_#000] {{ $bloqueada ? 'text-gray-400' : 'text-white' }}">
                            {{ $bloqueada ? '???' : $rival->titulo }}
                        </p>
                        <p class="text-xs">
                            <span class="text-gray-300">Nivel {{ \App\Livewire\Explorar::nivelRivalVuelta($vuelta - 1, $desde + $loop->iteration) ?? $rival->nivel }}</span>
                            @unless ($bloqueada)
                                <x-poder-rival :forja="$datosRivales[$mision->id]['forja'] ?? null" :stats="$datosRivales[$mision->id]['stats'] ?? null" />
                                · <span class="font-semibold {{ $colorTipo[$rival->tipo] ?? 'text-gray-300' }}">{{ ucfirst($rival->tipo) }}</span>
                                @php $poderesRival = \App\Support\PoderRival::poderes($rival, \App\Livewire\Explorar::nivelRivalVuelta($vuelta - 1, $desde + $loop->iteration) ?? (int) $rival->nivel); @endphp
                                @if ($poderesRival->isNotEmpty())
                                    · <span class="text-sky-300">{{ $poderesRival->pluck('nombre')->join(' · ') }}</span>
                                @endif
                            @endunless
                        </p>
                        <p class="mt-0.5 text-xs flex items-center gap-2">
                            <span class="flex items-center gap-1 text-yellow-300 font-bold">
                                <img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-3.5 w-3.5">{{ number_format($mision->recompensa_oro * (1 + \App\Support\PoderRival::premio($datosRivales[$mision->id]['forja'] ?? null) / 100), 0, ',', '.') }}
                            </span>
                            <span class="text-gray-400">+ exp</span>
                            @if (isset(\App\Support\RecompensasTorre::misionesConPremio()[$mision->id]) && ! $hecha)
                                <span class="px-1.5 py-px rounded-full text-[10px] font-bold text-amber-200 bg-amber-900/70 border border-amber-500">🎁 Cofre o joya</span>
                            @endif
                        </p>
                    </div>

                    {{-- Estado --}}
                    <div class="shrink-0 w-28 text-center">
                        @if ($hecha)
                            <span class="text-green-400 font-bold text-sm">✅ Completada</span>
                        @elseif ($esSiguiente)
                            <button wire:click.stop="pelear({{ $mision->id }})" wire:loading.attr="disabled" x-bind:disabled="recup > 0"
                                class="{{ $boton3d }} w-full px-3 py-2 bg-gradient-to-b from-red-500 to-red-800 text-sm disabled:opacity-40 disabled:cursor-not-allowed">
                                ⚔️ Pelear
                            </button>
                        @else
                            <span class="text-gray-500 text-sm">🔒 Bloqueada</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
        @if ($desde + $misiones->count() < $total)
            <p class="text-center text-xs text-gray-400 font-bold">⋮ faltan {{ $total - $desde - $misiones->count() }} misiones más abajo ⋮</p>
        @endif
    </div>

    @include('livewire.partials.modal-rival')
</div>
