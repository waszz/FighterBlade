<x-app-layout>
    <x-admin :titulo="$post->titulo" icono="galeria">
        @if (auth()->user()?->isAdmin())
            <x-slot:acciones><a href="{{ route('posts.edit', $post->id) }}" class="boton-metal boton-azul">Editar</a></x-slot:acciones>
        @endif
        <livewire:mostrar-post :post="$post" />
    </x-admin>
</x-app-layout>
