@php
    use App\Models\Mazmorra as M;

    $panel3d = 'metal-panel';
    $boton3d = 'metal-boton font-bold rounded-lg disabled:opacity-40 disabled:cursor-not-allowed';
    $colorDificultad = ['normal' => 'from-emerald-500 to-emerald-800', 'dificil' => 'from-orange-500 to-orange-800', 'pesadilla' => 'from-red-600 to-red-900'];
    $puedeEntrar = ($personaje->nivel ?? 0) >= M::NIVEL_MINIMO;
    $energiaPct = min(100, round($mazmorra->energia / M::ENERGIA_DIARIA * 100));
    $alcanza = $mazmorra->energia >= M::ENERGIA_POR_PELEA;
@endphp

<div class="text-white p-4 max-w-3xl mx-auto space-y-4"
     x-data="{ recup: {{ $recuperacion }}, finRecup: Date.now() / 1000 + {{ $recuperacion }} }"
     x-init="setInterval(() => recup = Math.max(0, Math.ceil(finRecup - Date.now() / 1000)), 500)">
    <x-aviso-recuperacion />

    {{-- Encabezado: qué es, energía y compra --}}
    <div class="{{ $panel3d }} rounded-xl border border-rose-700 p-4 space-y-3">
        <div>
            <h2 class="text-2xl font-bold text-rose-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="mazmorra" class="align-middle" /> Mazmorra</h2>
            <p class="text-sm text-gray-300">Elegí la dificultad, vencé a {{ M::ENEMIGOS }} enemigos y enfrentá al <b class="text-rose-300">jefe</b>. Tocá los premios para verlos. Si perdés, seguís en el mismo rival y lo podés volver a intentar.</p>
        </div>

        {{-- Energía --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="flex-1">
                <div class="flex items-center justify-between text-sm font-bold mb-1">
                    <span class="text-yellow-300">⚡ Energía</span>
                    <span>{{ $mazmorra->energia }} / {{ M::ENERGIA_DIARIA }}</span>
                </div>
                <div class="h-3 rounded-full bg-gray-800 border border-black overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-yellow-500 to-amber-300" style="width: {{ $energiaPct }}%"></div>
                </div>
                <p class="mt-1 text-[11px] text-gray-400">Cada pelea gasta {{ M::ENERGIA_POR_PELEA }}. Se recarga a {{ M::ENERGIA_DIARIA }} todos los días.</p>
            </div>
            @if ($mazmorra->puedeComprar())
                <x-confirmar titulo="¿Comprar {{ M::ENERGIA_COMPRA }} de energía?" accion="comprarEnergia" boton="Comprar" color="from-emerald-500 to-emerald-800"
                    texto="Cuesta <b class='num-esmeralda'>{{ number_format(M::PRECIO_COMPRA, 0, ',', '.') }}</b> esmeraldas. Se puede comprar una vez por día.">
                    <button type="button"
                            class="{{ $boton3d }} shrink-0 flex items-center justify-center gap-1.5 px-3 py-2 text-sm text-black bg-gradient-to-b from-yellow-300 to-yellow-600">
                        ⚡ +{{ M::ENERGIA_COMPRA }} ·
                        <img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4 w-4"><span class="num-esmeralda">{{ number_format(M::PRECIO_COMPRA, 0, ',', '.') }}</span>
                    </button>
                </x-confirmar>
            @else
                <span class="shrink-0 text-xs font-bold text-gray-400 text-center">Ya compraste energía hoy</span>
            @endif
        </div>

        @unless ($puedeEntrar)
            <p class="text-center font-bold text-amber-300">🔒 Necesitás nivel {{ M::NIVEL_MINIMO }} para entrar a la Mazmorra.</p>
        @endunless
    </div>

    @if (! $mazmorra->enCurso())
        {{-- Elegir dificultad: se ve el jefe de cada una y lo que da antes de entrar --}}
        <div wire:key="elegir-mazmorra" x-data="{ ver: 'normal' }" class="space-y-3">
            <div class="grid grid-cols-3 gap-2">
                @foreach (M::DIFICULTADES as $clave => $dif)
                <button type="button" x-on:click="ver = '{{ $clave }}'" :class="ver === '{{ $clave }}' ? 'ring-2 ring-yellow-300' : 'opacity-60 hover:opacity-100'" :aria-pressed="ver === '{{ $clave }}'"
                        class="{{ $boton3d }} bg-gradient-to-b py-2 text-white {{ $colorDificultad[$clave] }}">
                    <span class="block font-extrabold">{{ $dif['nombre'] }}</span>
                    <span class="block text-[11px] text-yellow-100">Oro ×{{ $dif['premio'] }}{{ $dif['stats'] > 1 ? ' · rivales +' . round(($dif['stats'] - 1) * 100) . '%' : '' }}</span>
                </button>
                @endforeach
            </div>
            @foreach ($fichas as $clave => $f)
            <div wire:key="ficha-{{ $clave }}" x-show="ver === '{{ $clave }}'" @if (! $loop->first) x-cloak @endif class="space-y-3">
                @include('livewire.partials.mazmorra-ficha')
                <div class="text-center">
                    <button type="button" wire:click="elegir('{{ $clave }}')" wire:loading.attr="disabled" @disabled(! $puedeEntrar)
                            class="{{ $boton3d }} bg-gradient-to-b px-10 py-3 text-lg text-white {{ $colorDificultad[$clave] }}">Entrar en {{ M::DIFICULTADES[$clave]['nombre'] }}</button>
                    <p class="mt-1 text-xs text-gray-300">Primero hay que vencer a {{ M::ENEMIGOS }} enemigos. Ganando todas las peleas gastás ⚡ {{ M::ENERGIA_POR_PELEA * (M::ENEMIGOS + 1) }}.</p>
                </div>
            </div>
            @endforeach
        </div>
    @else
        @php $dif = $mazmorra->datosDificultad(); @endphp
        <div wire:key="mazmorra-{{ $mazmorra->paso }}" x-data="{ ver: 'actual' }" class="space-y-3">
            <div class="metal-panel rounded-xl p-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold">{{ $dif['icono'] }} Mazmorra {{ $dif['nombre'] }}</p>
                    <x-confirmar titulo="¿Abandonar la mazmorra?" accion="abandonar" boton="Abandonar"
                        texto="Vas a perder el avance. La energía gastada no vuelve.">
                        <button type="button" class="{{ $boton3d }} px-2 py-1 text-xs text-white bg-gradient-to-b from-gray-600 to-gray-800">Abandonar</button>
                    </x-confirmar>
                </div>
                {{-- El camino: los 4 enemigos y el jefe. Se puede mirar el que toca y el jefe; los del medio son sorpresa --}}
                <div class="mazmorra-camino">
                    @foreach ($mazmorra->rivales as $i => $r)
                        @php
                            $foto = $fotos[$r['post_id']] ?? null;
                            $esJefe = $mazmorra->esJefe($i);
                            $vencido = $i < $mazmorra->paso;
                            $mirar = $i === $mazmorra->paso ? 'actual' : ($esJefe ? 'jefe' : null);
                        @endphp
                        <button type="button" @if ($mirar) x-on:click="ver = '{{ $mirar }}'" :class="ver === '{{ $mirar }}' ? 'mazmorra-paso-mirando' : ''" @else disabled @endif
                                title="{{ $vencido || $mirar ? $foto?->titulo : 'Rival sorpresa' }}"
                                class="mazmorra-paso {{ $esJefe ? 'mazmorra-paso-jefe' : '' }} {{ $vencido ? 'mazmorra-paso-vencido' : '' }}">
                            <span class="mazmorra-paso-foto">
                                @if (($vencido || $mirar) && $foto?->imagen)<img src="{{ asset('storage/' . $foto->imagen) }}" alt="">@else ? @endif
                                @if ($vencido)<i class="fa-solid fa-check"></i>@endif
                            </span>
                            <span>{{ $esJefe ? 'Jefe' : ($i === $mazmorra->paso ? 'Ahora' : ($vencido ? 'Vencido' : $i + 1)) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            @foreach ($fichas as $clave => $f)
            <div wire:key="ficha-{{ $clave }}" x-show="ver === '{{ $clave }}'" @if (! $loop->first) x-cloak @endif class="space-y-3">
                @include('livewire.partials.mazmorra-ficha')
            </div>
            @endforeach
            <div class="text-center">
                <button type="button" wire:click="pelear" wire:loading.attr="disabled"
                        x-bind:disabled="recup > 0 || {{ $alcanza ? 'false' : 'true' }}"
                        class="{{ $boton3d }} bg-gradient-to-b px-10 py-3 text-lg text-white {{ $mazmorra->esJefe() ? 'from-rose-500 to-rose-900' : 'from-red-500 to-red-800' }}">
                    {{ $mazmorra->esJefe() ? 'Pelear contra el jefe' : 'Pelear contra el enemigo ' . ($mazmorra->paso + 1) }} <span class="text-sm text-yellow-200">⚡ {{ M::ENERGIA_POR_PELEA }}</span>
                </button>
                @unless ($alcanza)<p class="mt-1 text-xs font-bold text-red-400">No te alcanza la energía. Se recarga mañana.</p>@endunless
            </div>
        </div>
    @endif

    @if ($abierto)
        <x-tarjeta-premio :premio="$abierto" :personaje="$personaje" cerrar="cerrarPremio" wire:key="premio-{{ implode('-', $viendo) }}" detalle="Premio de la Mazmorra" />
    @endif
</div>
