{{-- Cerrado hasta tocarlo; si la contraseña estaba mal, vuelve abierto con el error --}}
<details class="metal-panel rounded-xl border-red-600 p-4" @if ($errors->userDeletion->isNotEmpty()) open @endif>
    <summary class="cursor-pointer font-extrabold text-red-400">Eliminar mi cuenta</summary>
    <p class="my-3 text-sm text-gray-200">No vas a poder volver a entrar con esta cuenta ni usar tu personaje, y no se puede deshacer desde el juego.</p>
    <form method="post" action="{{ route('profile.destroy') }}" class="space-y-3">
        @csrf
        @method('delete')
        <x-campo-perfil nombre="password" etiqueta="Escribí tu contraseña para confirmar" type="password" autocomplete="current-password" :errores="$errors->userDeletion->get('password')" />
        <button type="submit" class="boton-metal boton-rojo">Eliminar mi cuenta</button>
    </form>
</details>
