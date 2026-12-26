{{-- Mini pase de Misiones y Torre: un premio cada 5, de costado. $miniPase: ver App\Livewire\Concerns\ConMiniPase --}}
@php
    use App\Support\MiniPase;
    use App\Support\Gemas;
    $proximo = collect($miniPase['hitos'])->first(fn ($hito) => $hito > $miniPase['avance']);
    $faltan = $proximo ? $proximo - $miniPase['avance'] : 0;
    $listos = count($miniPase['pendientes']);
    $centro = $miniPase['pendientes'][0] ?? $proximo ?? last($miniPase['hitos']);
@endphp
@if ($miniPase['hitos'])
<div class="metal-panel rounded-xl p-3">
    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
        <div class="min-w-0">
            <h3 class="flex items-center gap-2 font-bold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="pase" class="!w-6 !h-6" /> Premios por avanzar</h3>
            <p class="text-xs text-gray-300">
                Cada {{ MiniPase::CADA }} {{ $miniPase['unidad'][1] }}: oro y {{ MiniPase::CHANCE_GEMAS }}% de chance de gemas para forjar, de un tipo al azar. Cada {{ MiniPase::GRANDE }}, gemas seguras de los 3 tipos.
            </p>
        </div>
        @if ($listos)
            <button type="button" wire:click="reclamarMiniPase" wire:loading.attr="disabled" class="boton-metal boton-verde shrink-0">Reclamar{{ $listos > 1 ? " todo ($listos)" : '' }}</button>
        @elseif ($proximo)
            <span class="panel-dato shrink-0">{{ $faltan === 1 ? 'Falta 1 ' . $miniPase['unidad'][0] : "Faltan $faltan " . $miniPase['unidad'][1] }}</span>
        @endif
    </div>
    <div class="pase-tira pase-mini" x-data x-init="$nextTick(() => { const n = $el.querySelector('[data-centro]'); if (n) $el.scrollLeft = n.offsetLeft - $el.clientWidth / 2 + n.offsetWidth / 2 })">
        @foreach ($miniPase['hitos'] as $hito)
            @php
                $premio = MiniPase::premio($hito, $miniPase['vuelta']);
                $llego = $hito <= $miniPase['avance'];
                $listo = in_array($hito, $miniPase['pendientes'], true);
                $cobrado = $llego && ! $listo;
                $oro = number_format($premio['oro'], 0, ',', '.');
                $textoGemas = $premio['grande'] ? "{$premio['gemas']} gemas de cada tipo" : "{$premio['chance']}% de chance de {$premio['gemas']} gemas";
                $texto = "{$hito} {$miniPase['unidad'][1]}: {$oro} de oro y {$textoGemas}";
            @endphp
            <div wire:key="mini-{{ $hito }}" class="pase-columna {{ $premio['grande'] ? 'pase-grande' : '' }}" @if ($hito === $centro) data-centro @endif>
                <div class="pase-camino {{ $llego ? 'pase-camino-listo' : '' }}"><span class="pase-nivel {{ $llego ? 'pase-nivel-listo' : '' }}">{{ $hito }}</span></div>
                <button type="button" @if ($listo) wire:click="reclamarMiniPase" @else disabled @endif wire:loading.attr="disabled" title="{{ $texto }}" aria-label="{{ $texto }}"
                    class="pase-premio {{ $premio['grande'] ? 'pase-premium' : 'pase-normal' }} {{ $listo ? 'pase-listo' : '' }} {{ $cobrado ? 'pase-cobrado' : '' }}">
                    <span class="flex flex-col items-center gap-1 text-[11px] font-bold leading-none">
                        <span class="flex items-center gap-1 text-yellow-300"><img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-5 w-5">{{ $oro }}</span>
                        <span class="flex items-center gap-1">
                            @foreach ($premio['grande'] ? array_keys(Gemas::TIPOS) : ['equipo'] as $tipo)
                                <x-gema :tipo="$tipo" title="" class="!w-5 !h-5" />
                            @endforeach
                            <span>×{{ $premio['gemas'] }}</span>
                        </span>
                        @unless ($premio['grande'])<span class="text-[10px] text-gray-300">{{ $premio['chance'] }}% gemas</span>@endunless
                    </span>
                    @if ($cobrado)
                        <span class="pase-marca text-green-400"><i class="fa-solid fa-check"></i></span>
                    @elseif ($listo)
                        <span class="pase-reclamar">Reclamar</span>
                    @endif
                </button>
            </div>
        @endforeach
    </div>
</div>
@endif
