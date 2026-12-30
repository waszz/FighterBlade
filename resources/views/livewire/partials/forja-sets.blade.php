{{-- Los sets completos para elegir (las dos fusiones de la Herrería) --}}
<div class="flex flex-wrap justify-center gap-3 max-h-72 overflow-y-auto p-3">
    @foreach ($sets as $postId => $opcion)
        <button type="button" wire:key="set-{{ $postId }}" wire:click="elegirSet({{ $postId }})"
                class="w-28 p-2 rounded-lg text-center hover:brightness-125 {{ $caja3d }} {{ $setId === $postId ? 'ring-2 ring-yellow-400' : '' }}">
            @if ($opcion['post']->imagen)
                <x-marco-parte tipo="neutro" marco :nivel="$opcion['post']->nivel" class="w-16 h-16 mt-1 mb-2.5 mx-auto">
                    <img src="{{ asset('storage/' . $opcion['post']->imagen) }}" alt="" loading="lazy">
                </x-marco-parte>
            @endif
            <p class="mt-1 text-[11px] font-bold truncate" title="{{ $opcion['post']->titulo }}">{{ $opcion['post']->titulo }}</p>
            <p class="text-[10px] {{ $opcion['poderes']->isEmpty() ? 'text-gray-400' : 'text-purple-300' }} truncate">{{ $opcion['poderes']->isEmpty() ? 'Sin poderes' : $opcion['poderes']->pluck('nombre')->join(', ') }}</p>
            @if ($opcion['equipado'])<p class="text-[10px] text-green-400">Equipado</p>@endif
        </button>
    @endforeach
</div>
