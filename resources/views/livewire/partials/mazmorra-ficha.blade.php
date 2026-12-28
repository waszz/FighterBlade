{{-- Un rival de la Mazmorra: vos contra él en su escenario, el poder de cada uno y lo que puede dar. $f: ver Livewire\Mazmorra::ficha --}}
@php
    $post = $f['post'];
    $poderRival = \App\Support\PoderBatalla::total($f['stats']);
    $mayor = max(1, $poderYo, $poderRival);
    $rarezas = \App\Support\Botin::RAREZAS;
@endphp
<div class="metal-panel rounded-xl p-3 sm:p-4 {{ $f['jefe'] ? 'border-rose-600' : 'border-amber-500' }}">
    {{-- La escena --}}
    <div class="mazmorra-escena metal-marco">
        @if ($f['escenario'])<img src="{{ asset('storage/posts/' . $f['escenario']) }}" alt="" class="absolute inset-0 h-full w-full object-cover object-bottom">@endif
        <div class="mazmorra-placa">
            <span class="text-[11px] font-extrabold uppercase tracking-wider {{ $f['jefe'] ? 'text-rose-300' : 'text-amber-300' }}">{{ $f['titulo'] }}</span>
            <span class="block truncate text-lg font-extrabold leading-tight text-white">{{ $post->titulo }}</span>
        </div>
        @if ($gifYo)
        <div class="absolute bottom-2 left-[6%] z-10"><x-con-aura :aura="$personaje->dibujoAura()" :gif="$gifYo"><x-gif-personaje :jugador="$personaje" :gif="$gifYo" :alt="$personaje->nombre" class="block max-w-none" /></x-con-aura></div>
        @endif
        <span class="absolute left-1/2 top-[62%] z-10 -translate-x-1/2 -translate-y-1/2 -rotate-6 text-3xl font-extrabold italic text-white [text-shadow:2px_2px_0_#000,-1px_-1px_0_#000]">VS</span>
        <div class="absolute bottom-2 right-[6%] z-10 scale-x-[-1]">
            <img src="{{ asset('storage/' . $post->gif) }}" alt="{{ $post->titulo }}" style="{{ \App\Models\Post::estiloGif($post->gif, $f['jefe'] ? 1.15 : 1) }}" class="block max-w-none {{ $f['jefe'] ? '[filter:drop-shadow(0_0_10px_rgba(244,63,94,0.8))]' : '' }}">
        </div>
    </div>

    <div class="mt-3 grid gap-3 md:grid-cols-2">
        {{-- Cuánto poder tiene cada uno --}}
        <div class="metal-caja rounded-lg p-3">
            <h3 class="mb-2 text-center text-sm font-extrabold text-yellow-300">Poder de Batalla</h3>
            @foreach ([[$personaje->nombre, $personaje->nivel, $poderYo, 'from-sky-300 to-sky-600'], [$post->titulo, $post->nivel, $poderRival, 'from-rose-400 to-red-700']] as [$quien, $nivel, $poder, $color])
            <div class="mb-2">
                <p class="flex items-baseline justify-between gap-2 text-sm font-bold"><span class="truncate">{{ $quien }} <span class="text-xs text-gray-400">Nv {{ $nivel }}</span></span><span class="text-lg text-white">{{ number_format($poder, 0, ',', '.') }}</span></p>
                <div class="h-3 overflow-hidden rounded border border-black bg-black/70"><div class="h-full bg-gradient-to-b {{ $color }}" style="width: {{ round($poder / $mayor * 100) }}%"></div></div>
            </div>
            @endforeach
            <p class="text-center text-xs font-bold {{ $poderYo >= $poderRival ? 'text-green-400' : 'text-red-400' }}">
                @if ($poderYo === $poderRival) Tienen el mismo poder @else {{ $poderYo > $poderRival ? 'Tenés' : 'Tiene' }} {{ number_format(abs($poderYo - $poderRival), 0, ',', '.') }} {{ $poderYo > $poderRival ? 'más que el rival' : 'más que vos' }} @endif
            </p>
            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                <x-icono-tipo :tipo="$post->tipo ?: 'fisico'" tam="w-9 h-9" class="cursor-pointer" />
                @foreach (\App\Support\PoderRival::poderes($post, (int) $post->nivel) as $poder)
                <x-icono-poder :poder="$poder" tam="w-9 h-9" class="cursor-pointer" />
                @endforeach
                @if ($f['forja'] !== null)<x-poder-rival :forja="$f['forja']" class="!text-sm" />@endif
            </div>
            @if ($f['forja'])<p class="mt-1 text-center text-xs text-gray-300">Sus partes están forjadas a +{{ $f['forja'] }}: da {{ \App\Support\PoderRival::textoPremio($f['forja']) }}</p>@endif
        </div>

        {{-- Lo que puede dar: tocándolo se ve cada cosa --}}
        <div class="metal-caja rounded-lg p-3">
            <h3 class="mb-2 text-center text-sm font-extrabold text-yellow-300">Podés ganar</h3>
            <div class="flex flex-wrap justify-center gap-x-5 gap-y-2">
                @foreach ([['Seguro', $f['premios']['seguros']], [$f['jefe'] ? 'Uno de los dos' : 'A veces', $f['premios']['uno']]] as [$titulo, $lista])
                <div class="text-center">
                    <p class="mb-1 text-[11px] font-bold text-gray-300">{{ $titulo }}</p>
                    <div class="flex justify-center gap-2">
                        @foreach ($lista as $clave => $premio)
                        <button type="button" wire:click="verPremio('{{ $f['clave'] }}', '{{ $clave }}')" title="{{ $premio['nombre'] }}" aria-label="Ver {{ $premio['nombre'] }}" class="mazmorra-premio pase-ver">
                            <img src="{{ asset($premio['imagen']) }}" alt="" loading="lazy" class="icono-pixel h-10 w-10 object-contain">
                            <span>{{ $premio['dato'] }}</span>
                        </button>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
            <p class="mb-1 mt-3 text-center text-[11px] font-bold text-gray-300">Un objeto de botín de tu nivel: <b class="text-sm text-white">{{ $f['premios']['chanceBotin'] }}%</b></p>
            <div class="mx-auto grid max-w-[19rem] grid-cols-6 gap-1.5">
                @foreach ($f['premios']['botin'] as $clave => $premio)
                <button type="button" wire:click="verPremio('{{ $f['clave'] }}', '{{ $clave }}')" title="{{ $premio['nombre'] }}" aria-label="Ver {{ $premio['nombre'] }}" class="pase-ver">
                    <x-marco-parte marco :tipo="$clave" class="aspect-square w-full"><img src="{{ asset($premio['imagen']) }}" alt="" loading="lazy"></x-marco-parte>
                </button>
                @endforeach
            </div>
            <p class="mt-2 flex flex-wrap justify-center gap-x-3 text-[11px] font-bold">
                @foreach ($f['premios']['rarezas'] as $rareza => $chance)<span class="{{ $rarezas[$rareza]['texto'] }}">{{ $rarezas[$rareza]['nombre'] }} {{ $chance }}%</span>@endforeach
            </p>
        </div>
    </div>
</div>
