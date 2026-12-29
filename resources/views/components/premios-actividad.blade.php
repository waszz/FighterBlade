{{-- Los premios de un trabajo (App\Support\Actividades::dar). Los iguales van juntos --}}
@props(['premios'])
<ul class="space-y-2 text-left">
    @forelse (collect($premios)->groupBy(fn ($p) => $p['nombre'] . $p['da']) as $iguales)
    @php $premio = $iguales->first(); @endphp
    <li class="metal-caja flex items-center gap-3 rounded-lg p-2 {{ $premio['raro'] ? 'border-yellow-500' : '' }}">
        <img src="{{ asset($premio['imagen']) }}" alt="" class="h-10 w-10 shrink-0 object-contain">
        <span class="min-w-0 flex-1 leading-tight">
            <b class="block text-sm {{ \App\Support\Botin::RAREZAS[$premio['rareza']]['texto'] }}">{{ $premio['nombre'] }}@if ($iguales->count() > 1) ×{{ $iguales->count() }}@endif</b>
            <span class="text-xs text-gray-300">{{ $premio['da'] }}{{ $iguales->count() > 1 ? ' cada uno' : '' }}</span>
        </span>
        @if ($iguales->contains('nuevo', true))<span class="shrink-0 rounded bg-green-700 px-1.5 py-0.5 text-[11px] font-bold">Nuevo</span>@endif
    </li>
    @empty
    <li class="text-center text-sm text-gray-300">Esta vez no conseguiste nada, pero aprendiste.</li>
    @endforelse
</ul>
