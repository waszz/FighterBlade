<x-app-layout>
    <div class="mx-auto max-w-xl space-y-4 px-3 py-4 text-white">
        <h1 class="flex items-center gap-2 text-2xl font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="perfil" /> Mi perfil</h1>

        @php
            $aviso = ['profile-updated' => 'Datos guardados.', 'password-updated' => 'Contraseña cambiada.', 'verification-link-sent' => 'Te mandamos el email de verificación.'][session('status')] ?? null;
        @endphp
        @if ($aviso)
            <p class="metal-caja rounded-lg border-green-500 p-3 text-center text-sm font-bold text-green-300" role="status">{{ $aviso }}</p>
        @endif
        @if (session('error'))
            <p class="metal-caja rounded-lg border-red-500 p-3 text-center text-sm font-bold text-red-300" role="alert">{{ session('error') }}</p>
        @endif

        @include('profile.partials.update-profile-information-form')
        @include('profile.partials.update-password-form')
        @unless ($user->isAdmin())
            @include('profile.partials.delete-user-form')
        @endunless
    </div>
</x-app-layout>
