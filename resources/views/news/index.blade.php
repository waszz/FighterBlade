<x-app-layout>
    <x-admin titulo="Ciudades" icono="ciudad" descripcion="Las zonas a las que se puede viajar, ordenadas por nivel.">
        <x-slot:acciones><a href="{{ route('news.create') }}" class="boton-metal boton-verde">+ Crear ciudad</a></x-slot:acciones>
        <livewire:news-view />
    </x-admin>
</x-app-layout>
