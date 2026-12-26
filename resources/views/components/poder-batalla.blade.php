{{-- Poder de Batalla en un solo número: la suma de los stats con los que pelea (ver App\Support\PoderBatalla) --}}
@props(['stats' => []])
<div {{ $attributes->merge(['class' => 'text-center font-mono']) }}>
    <p class="text-xs font-bold uppercase tracking-wide text-yellow-300">⚔️ Poder de Batalla</p>
    <p class="text-2xl font-bold text-white [text-shadow:0_2px_0_#000]">{{ number_format(\App\Support\PoderBatalla::total($stats), 0, ',', '.') }}</p>
</div>
