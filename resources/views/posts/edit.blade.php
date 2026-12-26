<x-app-layout>
    <x-admin :titulo="'Editar ' . $post->titulo" icono="galeria" :volver="['Personajes', route('posts.index')]">
        <x-slot:acciones><a href="{{ route('posts.show', $post->id) }}" class="boton-metal boton-azul">Ver cómo queda</a></x-slot:acciones>
        <livewire:editar-post :postId="$post->id" />
    </x-admin>
</x-app-layout>
