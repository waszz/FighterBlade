<div class="min-h-screen py-4 sm:py-6 px-2 sm:px-4 bg-[#0b1019] text-white">
    @php
        // ¡Jugar ahora!: al juego con tu personaje, a elegir uno, o a iniciar sesión
        $urlJugar = ! auth()->check()
            ? route('login')
            : ($personajeUsuario ? route('juego.mostrar', ['personajeId' => $personajeUsuario->id]) : route('personajes.elegir'));

        // Lo que se puede hacer en el juego: ícono => [nombre, en pocas palabras]
        $modos = [
            'expedicion' => ['Expedición', 'Recorré una zona y peleá por partes, oro y gemas.'],
            'caza'       => ['Caza', 'Rastreá a tu presa y quedate con la parte que elijas.'],
            'misiones'   => ['Misiones', 'Una escalera de rivales especiales, de a uno.'],
            'torre'      => ['Torre', 'Un rival por piso, hasta el nivel 100.'],
            'mazmorra'   => ['Mazmorra', 'Varias peleas seguidas y un jefe al final.'],
            'jefe'       => ['Boss', 'Un jefe nuevo cada semana.'],
            'guerra'     => ['Guerra', 'Tu clan contra los demás.'],
            'forja'      => ['Herrería', 'Forjá tus partes hasta +100 y dales poderes.'],
        ];
    @endphp

    {{-- PC: escena y modos a la izquierda, tu cuenta y el ranking al costado. Celular: escena, cuenta, ranking y modos --}}
    <div class="mx-auto max-w-[1500px] grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_23rem] lg:grid-rows-[auto_1fr]">

        {{-- Escena: logo, botón y los luchadores iniciales --}}
        <section class="metal-marco portada-escena relative overflow-hidden rounded-xl flex flex-col items-center justify-between text-center pt-8 lg:pt-10 lg:min-h-[620px]" style="--fondo: url('{{ asset('images/fondo.jpg') }}')">
            <div class="px-3 flex flex-col items-center">
                <img src="{{ asset('images/logo-pelea.png') }}" alt="Fighter-Blade" class="portada-logo w-60 sm:w-80 lg:w-96">
                <h1 class="mt-5 text-2xl sm:text-4xl font-extrabold text-balance [text-shadow:0_3px_0_#000]">¡Prepárate para la batalla definitiva!</h1>
                <p class="mt-2 text-base sm:text-lg text-yellow-300 text-balance [text-shadow:0_2px_0_#000]">Elige tu luchador, desafía a tus rivales y domina el ranking.</p>
                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ $urlJugar }}" class="metal-boton !border-[3px] px-10 py-3.5 rounded-lg text-lg font-extrabold uppercase text-white bg-gradient-to-b from-red-500 to-red-800">¡Jugar ahora!</a>
                    @guest
                        <a href="{{ route('register') }}" class="metal-boton !border-[3px] px-6 py-3.5 rounded-lg text-lg font-extrabold text-white bg-gradient-to-b from-slate-600 to-slate-900">Crear cuenta</a>
                    @endguest
                </div>
            </div>

            @php $tiposInicial = ['fisico' => 'Físico', 'elemental' => 'Elemental', 'hibrido' => 'Híbrido']; @endphp
            <div class="portada-luchadores mt-8 w-full max-w-4xl px-2 pb-4 flex items-end justify-center">
                @foreach ($posts->take(5) as $post)
                    {{-- En el celular entran 3 --}}
                    <div class="portada-luchador relative flex-1 min-w-0 flex-col items-center {{ $loop->index >= 3 ? 'hidden sm:flex' : 'flex' }}" style="--i: {{ $loop->index }}">
                        <div class="relative h-32 sm:h-52 w-full flex items-end justify-center">
                            @if ($post->gif)
                                <img src="{{ asset('storage/' . $post->gif) }}" alt="{{ $post->titulo }}" style="{{ \App\Models\Post::estiloGif($post->gif) }}" class="block max-w-none">
                            @endif
                        </div>
                        <p class="relative mt-2 max-w-full truncate text-sm sm:text-lg font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]">{{ $post->titulo }}</p>
                        <p class="relative flex items-center gap-1 text-xs sm:text-sm font-semibold text-gray-300">
                            <x-icono-tipo :tipo="$post->tipo" tam="w-5 h-5" /> {{ $tiposInicial[$post->tipo] ?? '' }}
                        </p>
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="space-y-5 lg:col-start-2 lg:row-start-1 lg:row-span-2">
            {{-- Iniciar sesión (solo si todavía no entró) --}}
            @guest
            <form method="POST" action="{{ route('login') }}" novalidate
                  class="metal-panel p-5 rounded-xl border-yellow-600 space-y-3">
                @csrf
                <h3 class="flex items-center justify-center gap-2 text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="perfil" /> Iniciar sesión</h3>

                <div>
                    <label for="home-email" class="block text-sm font-semibold text-gray-300 mb-1">Email</label>
                    <input id="home-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                           class="metal-campo w-full rounded-lg px-3 py-2 text-white"
                           placeholder="tu@email.com">
                </div>

                <div>
                    <label for="home-password" class="block text-sm font-semibold text-gray-300 mb-1">Contraseña</label>
                    <input id="home-password" type="password" name="password" required autocomplete="current-password"
                           class="metal-campo w-full rounded-lg px-3 py-2 text-white"
                           placeholder="••••••••">
                </div>

                @if ($errors->any())
                    <p class="text-sm text-red-400 font-semibold">{{ $errors->first() }}</p>
                @endif

                {{-- Se cerró porque la cuenta está abierta en otro dispositivo: volver a jugar acá con un toque --}}
                @if (session('retomar_sesion'))
                    <button type="submit" form="form-retomar-sesion"
                            class="metal-boton w-full py-2 rounded-lg font-bold text-white bg-gradient-to-b from-emerald-500 to-emerald-800">
                        ⚔️ Jugar en este dispositivo
                    </button>
                    <p class="-mt-1 text-center text-[11px] text-gray-400">Se cierra la sesión en el otro dispositivo.</p>
                @endif

                <label class="flex items-center gap-2 text-sm text-gray-300">
                    <input type="checkbox" name="remember" class="rounded border-gray-500 bg-black/50 text-yellow-500 focus:ring-yellow-500">
                    Recordarme
                </label>

                <button type="submit"
                        class="metal-boton w-full py-2 rounded-lg font-bold uppercase text-white bg-gradient-to-b from-red-500 to-red-800">
                    Entrar
                </button>

                <div class="flex justify-between text-xs">
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-gray-400 underline hover:text-white">¿Olvidaste tu contraseña?</a>
                    @endif
                    <a href="{{ route('register') }}" class="text-yellow-400 underline hover:text-yellow-300">Crear cuenta</a>
                </div>
            </form>
            {{-- Pase para "Jugar en este dispositivo" (el botón está dentro del cuadro de arriba) --}}
            @if (session('retomar_sesion'))
                <form id="form-retomar-sesion" method="POST" action="{{ route('sesion.retomar') }}" class="hidden">
                    @csrf
                    <input type="hidden" name="pase" value="{{ session('retomar_sesion') }}">
                </form>
            @endif
            @endguest

            {{-- Tu personaje (con la sesión iniciada) --}}
            @auth
            <div class="metal-panel p-5 rounded-xl border-yellow-600 text-center">
                <h3 class="flex items-center justify-center gap-2 text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="perfil" /> Tu personaje</h3>

                @if ($personajeUsuario)
                    @php
                        $setMio = $personajeUsuario->postDeCombate();
                        $gifMio = $setMio?->gif ?? $personajeUsuario->gif;
                        $statsMios = $personajeUsuario->statsDeCombate();
                    @endphp
                    <div class="mt-3 mx-auto h-40 w-52 flex items-end justify-center overflow-hidden rounded-lg border-2 border-black bg-black/50 shadow-[inset_0_4px_10px_rgba(0,0,0,0.9)]">
                        @if ($gifMio)
                            <img src="{{ asset('storage/' . $gifMio) }}" alt="{{ $personajeUsuario->nombre }}"
                                 style="{{ \App\Models\Post::estiloGif($gifMio) }}" class="block max-w-none">
                        @endif
                    </div>

                    <p class="mt-2 text-xl font-bold [text-shadow:0_2px_0_#000]">{{ $personajeUsuario->nombre }}</p>
                    <p class="mt-1 flex justify-center gap-2 text-xs font-bold">
                        <span class="metal-etiqueta px-2 py-0.5 rounded-full text-yellow-300 bg-gradient-to-b from-[#2f5470] to-[#0a1a26]">Nivel {{ $personajeUsuario->nivel }}</span>
                        @if ($setMio)
                            <span class="metal-etiqueta px-2 py-0.5 rounded-full text-sky-300 bg-gradient-to-b from-[#2f5470] to-[#0a1a26]">{{ $setMio->titulo }}</span>
                        @endif
                    </p>

                    <x-poder-batalla :stats="$statsMios" class="mt-3" />

                    <div class="mt-3 flex justify-center gap-4 text-sm font-bold">
                        <span class="flex items-center gap-1 text-yellow-300"><img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-4 w-4">{{ number_format($personajeUsuario->oro ?? 0, 0, ',', '.') }}</span>
                        <span class="flex items-center gap-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="" class="h-4 w-4"><span class="num-esmeralda">{{ number_format($personajeUsuario->diamante ?? 0, 0, ',', '.') }}</span></span>
                    </div>

                    <a href="{{ route('juego.mostrar', ['personajeId' => $personajeUsuario->id]) }}"
                       class="metal-boton mt-4 block w-full py-2 rounded-lg font-bold uppercase text-white bg-gradient-to-b from-red-500 to-red-800">
                        Entrar
                    </a>
                @else
                    <p class="mt-3 text-gray-300">Todavía no creaste ningún personaje.</p>
                    <a href="{{ route('personajes.elegir') }}"
                       class="metal-boton mt-4 block w-full py-2 rounded-lg font-bold uppercase text-black bg-gradient-to-b from-yellow-300 to-yellow-600">
                        Crear personaje
                    </a>
                @endif
            </div>
            @endauth

            {{-- Ranking: los 3 primeros en el podio y los demás en la lista. Con los efectos de ranking y de nombre comprados en Extras --}}
            <div class="metal-panel p-4 rounded-xl border-yellow-600">
                <h3 class="mb-4 flex items-center justify-center gap-2 text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]"><x-icono-seccion nombre="ranking" /> Ranking</h3>

                <x-ranking :filas="$ranking->map(fn ($pj) => $pj->filaRanking('Nivel ' . $pj->nivel, $personajeUsuario?->id === $pj->id))" />
            </div>
        </aside>

        {{-- Qué se puede hacer en el juego --}}
        <section class="metal-panel rounded-xl p-4 sm:p-6 self-start lg:col-start-1 lg:row-start-2">
            <h2 class="mb-4 text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]">Qué te espera</h2>
            <ul class="grid gap-x-6 gap-y-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($modos as $icono => [$nombre, $detalle])
                    <li class="flex items-start gap-3">
                        <x-icono-seccion :nombre="$icono" class="!w-12 !h-12 shrink-0" />
                        <div>
                            <h3 class="font-bold">{{ $nombre }}</h3>
                            <p class="text-sm leading-snug text-gray-300">{{ $detalle }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
