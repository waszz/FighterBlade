<section class="metal-panel rounded-xl p-4">
    <h2 class="admin-titulo">Tus datos</h2>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">@csrf</form>
    <form method="post" action="{{ route('profile.update') }}" class="space-y-3">
        @csrf
        @method('patch')
        <x-campo-perfil nombre="name" etiqueta="Nombre de la cuenta" :value="old('name', $user->name)" maxlength="255" autocomplete="name" :errores="$errors->get('name')" />
        <x-campo-perfil nombre="email" etiqueta="Email" type="email" :value="old('email', $user->email)" maxlength="255" autocomplete="username" :errores="$errors->get('email')" />
        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="text-sm text-amber-300">Tu email no está verificado. <button form="send-verification" class="font-bold underline hover:text-white">Mandar el email de verificación</button></p>
        @endif
        <button type="submit" class="boton-metal boton-verde">Guardar</button>
    </form>
</section>
