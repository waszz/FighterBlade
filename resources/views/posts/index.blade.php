<x-app-layout>
    <x-admin titulo="Personajes" icono="galeria" descripcion="Los sets del juego. Los rivales de misión y el enemigo de bienvenida están en Especiales.">
        <x-slot:acciones><a href="{{ route('posts.create') }}" class="boton-metal boton-verde">+ Crear personaje</a></x-slot:acciones>
        <livewire:mostrar-posts />
    </x-admin>
</x-app-layout>
