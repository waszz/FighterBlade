<x-app-layout>
    <x-admin :titulo="'Editar ' . $ciudades->nombre" icono="ciudad" :volver="['Ciudades', route('news.index')]">
        @livewire('news-edit', ['id' => $ciudades->id])
    </x-admin>
</x-app-layout>
