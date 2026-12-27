@php
    $panel3d = 'metal-panel';
    $caja3d = 'metal-caja';
    $boton3d = 'metal-boton px-5 py-2 rounded-lg text-white font-bold bg-gradient-to-b disabled:opacity-50 disabled:cursor-not-allowed';
@endphp

<div class="max-w-3xl mx-auto text-white space-y-4">
    <div class="p-4 rounded-xl {{ $panel3d }}">
        <h2 class="text-2xl font-bold text-rose-400 text-center [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="jefe" class="align-middle" /> Jefe de la semana</h2>
        <p class="text-center text-sm text-gray-300 mt-1">
            Cambia cada lunes · el próximo en
            <span class="font-bold text-white" x-data="{ fin: {{ $proximo->timestamp }} * 1000, ahora: Date.now() }" x-init="setInterval(() => ahora = Date.now(), 1000)"
                  x-text="(() => { const s = Math.max(0, Math.floor((fin - ahora) / 1000)); const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60); return (d ? d + 'd ' : '') + h + 'h ' + m + 'm'; })()"></span>
        </p>
        <ul class="mt-3 text-xs text-gray-300 space-y-1 max-w-xl mx-auto list-disc pl-5">
            <li>Pelea a tu mismo nivel, pero es mucho más fuerte que un rival de la Torre.</li>
            <li>Tenés <b class="text-white">{{ \App\Models\JefeSemanal::INTENTOS }} intentos</b> por semana. Para pelearlo tenés que estar en su zona: el viaje es <b class="text-white">gratis</b>.</li>
            <li>Premio: <b class="num-esmeralda">{{ number_format(\App\Models\JefeSemanal::PREMIO_ESMERALDAS, 0, ',', '.') }} esmeraldas</b>, un <b class="text-white">cofre o un anillo</b>, un <b class="text-white">objeto de botín</b> de tu nivel y <b class="text-white">{{ \App\Support\Gemas::cantidadJefe((int) $personaje->nivel) }} gemas de cada tipo</b> para la Herrería (más cuanto más nivel tengas).</li>
            <li>En lugar del botín puede tirar una <b class="text-red-400">mascota</b>: {{ \App\Support\Mascota::nombres('jefe') }} ({{ \App\Support\Mascota::CHANCE_JEFE }}% de chance).</li>
            <li>En la zona del jefe atacar a otros jugadores <b class="text-white">no da exp</b>.</li>
        </ul>
    </div>

    @if (! $jefe)
        <p class="text-center text-gray-400 italic">No hay jefe esta semana.</p>
    @else
        <div class="p-4 rounded-xl {{ $panel3d }}">
            {{-- Tu personaje frente al jefe, en su zona (alto fijo en línea: no depende del CSS compilado) --}}
            @php $gifYo = $personaje->postDeCombate()?->gif ?? $personaje->post?->gif; @endphp
            <div class="relative w-full max-w-[650px] mx-auto metal-marco rounded-xl overflow-hidden select-none bg-gray-800" style="height: 280px">
                @if ($jefe->ciudad?->gif)
                    <img src="{{ asset('storage/posts/' . $jefe->ciudad->gif) }}" alt="{{ $jefe->ciudad->nombre }}" class="absolute inset-0 w-full h-full object-cover object-bottom">
                @endif
                <span class="absolute top-2 left-2 z-20 px-2 py-0.5 rounded bg-black/60 text-[11px] font-bold text-yellow-300">Zona: {{ $jefe->ciudad->nombre }}</span>
                @if ($gifYo)
                    <div class="absolute bottom-1 left-[6%] z-10">
                        <x-con-aura :aura="$personaje->dibujoAura()" :gif="$gifYo"><x-gif-personaje :jugador="$personaje" :gif="$gifYo" :alt="$personaje->nombre" class="block max-w-none" /></x-con-aura>
                    </div>
                @endif
                <div class="absolute top-[60%] left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">
                    <span class="text-4xl font-extrabold italic tracking-wider text-white [text-shadow:2px_2px_0_#000,-1px_-1px_0_#000] inline-block -rotate-6">VS</span>
                </div>
                <div class="absolute bottom-1 right-[6%] z-10 scale-x-[-1]">
                    <img src="{{ asset('storage/' . $jefe->post->gif) }}" alt="{{ $jefe->post->titulo }}" style="{{ \App\Models\Post::estiloGif($jefe->post->gif) }}"
                         class="block max-w-none [filter:drop-shadow(0_0_10px_rgba(244,63,94,0.7))]">
                </div>
            </div>

            <div class="mt-3 text-center">
                <p class="text-xl font-extrabold text-rose-300 [text-shadow:0_2px_0_#000]">{{ $jefe->post->titulo }} <x-poder-rival :forja="$forjaJefe" class="!text-sm" /></p>
                <p class="text-xs text-gray-400">Nivel {{ $personaje->nivel }} (el tuyo)</p>
                <x-poder-batalla :stats="$statsJefe" class="mt-2" />
                @if ($forjaJefe)<p class="text-center text-xs font-bold text-green-400">Premio: {{ \App\Support\PoderRival::textoPremio($forjaJefe) }}</p>@endif
                <div class="flex flex-wrap justify-center items-center gap-1.5 mt-2">
                    <x-icono-tipo :tipo="$jefe->post->tipo ?: 'fisico'" tam="w-9 h-9" class="cursor-pointer" />
                    @foreach (\App\Support\PoderRival::poderes($jefe->post, (int) $personaje->nivel) as $poder)
                        <x-icono-poder :poder="$poder" tam="w-9 h-9" class="cursor-pointer" />
                    @endforeach
                </div>
            </div>

            {{-- Intentos y acciones --}}
            <div class="mt-4 text-center">
                @if ($enSuCiudad && $intento->ciudad_origen_id && ($intento->derrotado || $intento->restantes() < 1))
                    <button wire:click="volver" wire:loading.attr="disabled" class="{{ $boton3d }} mb-3 from-gray-500 to-gray-800">
                        <i class="fa-solid fa-arrow-left"></i> Volver a {{ \App\Models\Ciudad::find($intento->ciudad_origen_id)?->nombre ?? 'tu ciudad' }} (gratis)
                    </button>
                @endif
                @if ($intento->derrotado)
                    <p class="text-lg font-bold text-emerald-300">👑 ¡Ya lo venciste esta semana!</p>
                @else
                    <p class="text-sm">Intentos:
                        @for ($i = 0; $i < \App\Models\JefeSemanal::INTENTOS; $i++)
                            <span class="{{ $i < $intento->restantes() ? '' : 'grayscale opacity-40' }}">❤️</span>
                        @endfor
                        <span class="text-gray-300">{{ $intento->restantes() }}/{{ \App\Models\JefeSemanal::INTENTOS }}</span>
                    </p>
                    <div class="mt-3">
                        @if (! $enSuCiudad)
                            <button wire:click="viajar" wire:loading.attr="disabled" class="{{ $boton3d }} from-sky-500 to-sky-800">
                                🌍 Viajar a {{ $jefe->ciudad->nombre }} (gratis)
                            </button>
                            @if ($jefe->ciudad->nivel > $personaje->nivel)
                                <p class="text-xs text-red-400 mt-1">Necesitás nivel {{ $jefe->ciudad->nivel }} para viajar a esa zona.</p>
                            @endif
                        @elseif ($intento->restantes() > 0)
                            <button wire:click="pelear" wire:loading.attr="disabled" class="{{ $boton3d }} from-red-500 to-red-800">
                                ⚔️ Pelear contra el jefe
                            </button>
                        @else
                            <p class="text-sm text-red-400">No te quedan intentos. El lunes aparece otro jefe.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
