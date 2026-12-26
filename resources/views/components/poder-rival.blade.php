{{-- El + de un rival del juego y, si se pasa, su Poder de Batalla (ver App\Support\PoderRival). El color cambia en +25, +50, +75 y +100, como los reflejos de la Herrería --}}
@props(['forja' => null, 'stats' => null])
@php
    $colorForja = match (true) {
        $forja >= 100 => 'text-yellow-300 border-yellow-400',
        $forja >= 75  => 'text-orange-300 border-orange-500',
        $forja >= 50  => 'text-purple-300 border-purple-500',
        $forja >= 25  => 'text-sky-300 border-sky-500',
        default       => 'text-white border-gray-500',
    };
@endphp
@if ($forja !== null)
<span title="Sus partes están forjadas a +{{ $forja }}: vencerlo da {{ \App\Support\PoderRival::textoPremio($forja) }}" {{ $attributes->merge(['class' => 'inline-block align-middle px-1.5 py-px rounded border bg-black/70 text-[11px] font-bold ' . $colorForja]) }}>+{{ $forja }}</span>
@endif
@if ($stats)
<span title="Poder de Batalla" class="inline-block align-middle whitespace-nowrap px-1.5 py-px rounded border border-gray-600 bg-black/70 text-[11px] font-bold text-white">⚔️ {{ number_format(\App\Support\PoderBatalla::total($stats), 0, ',', '.') }}</span>
@endif
