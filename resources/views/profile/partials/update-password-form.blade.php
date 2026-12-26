<section class="metal-panel rounded-xl p-4">
    <h2 class="admin-titulo">Cambiar la contraseña</h2>
    <form method="post" action="{{ route('password.update') }}" class="space-y-3">
        @csrf
        @method('put')
        <x-campo-perfil nombre="current_password" etiqueta="Contraseña actual" type="password" autocomplete="current-password" :errores="$errors->updatePassword->get('current_password')" />
        <x-campo-perfil nombre="password" etiqueta="Contraseña nueva" type="password" autocomplete="new-password" :errores="$errors->updatePassword->get('password')" />
        <x-campo-perfil nombre="password_confirmation" etiqueta="Repetí la contraseña nueva" type="password" autocomplete="new-password" :errores="$errors->updatePassword->get('password_confirmation')" />
        <button type="submit" class="boton-metal boton-verde">Cambiar contraseña</button>
    </form>
</section>
