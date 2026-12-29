{{-- Una runa del minijuego: una piedra tallada que brilla (los nombres, en App\Support\Minijuegos::NOMBRES_RUNAS). Sin n: el hueco vacío.
     El color de cada estado (bien, esta, no) lo pone .runa[data-marca] en app.css --}}
@props(['n' => null])
@php
    $dibujos = [
        ['#ff7a2f', 'M8 21V3M8 10l9-7M8 16l9-7'], ['#38bdf8', 'M8 21V3l9 8'], ['#a3e635', 'M7 21V3l9 5-9 5 9 8'], ['#e2e8f0', 'M12 21V3M5 9l7-6 7 6'],
        ['#b794f6', 'M7 21V3M17 21V3M7 8l10 7'], ['#fcd34d', 'M17 3L7 9l10 6-10 6'], ['#f472b6', 'M6 3l12 18M18 3L6 21M12 3v18'], ['#67e8f9', 'M12 21V3M6 15l12-6'],
    ];
    // Cada piedra con otro borde
    $piedras = ['M9 4L30 2l10 7 3 20-2 18-9 7-20 1L5 48 3 28 4 11z', 'M12 2l19 2 10 8 1 19-3 17-11 7-17-2-7-9-2-19 3-14z', 'M8 6l12-4 17 3 6 11-1 20-4 14-13 5-17-3-5-13 1-19z'];
@endphp
<svg viewBox="0 0 46 57" class="h-full w-full" aria-hidden="true">
@if ($n === null)
    <path d="{{ $piedras[0] }}" fill="#05070c" fill-opacity=".75" stroke="#475569" stroke-width="1.5" stroke-dasharray="4 3"/>
@else
    @php [$color, $trazo] = $dibujos[$n]; $piedra = $piedras[$n % 3]; @endphp
    <g style="--color: {{ $color }}">
        <path d="{{ $piedra }}" transform="translate(0 2)" fill="#000" opacity=".7"/>
        <path d="{{ $piedra }}" class="runa-piedra"/>
        {{-- Luz de arriba, sombra de abajo y grietas --}}
        <path d="M7 12L10 6l20-2 8 6-9 1-17 2z" fill="#fff" opacity=".22"/><path d="M41 28l-1 18-8 6-19 1-6-4 5-2 18-1 7-6z" fill="#000" opacity=".35"/>
        <path d="M4 33l5-2 2 3M41 17l-5 2-1 4M31 53l-2-5" fill="none" stroke="#000" stroke-width="1" opacity=".6"/>
        <g transform="translate(8.6 12) scale(1.2 1.35)" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <path d="{{ $trazo }}" stroke="#05070c" stroke-width="5"/><path d="{{ $trazo }}" class="runa-luz" stroke-width="2.6"/><path d="{{ $trazo }}" class="runa-brillo" stroke-width=".9"/>
        </g>
    </g>
@endif
</svg>
