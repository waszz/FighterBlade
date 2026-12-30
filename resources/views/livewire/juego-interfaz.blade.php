{{-- fixed inset-0: ocupa exactamente la ventana visible (100dvh en algunos iPhone quedaba más corto y dejaba una franja abajo) --}}
<div class="fixed inset-0 overflow-hidden" x-data="{ perfil: false, chat: false, pelea: false }" x-init="$watch('chat', () => window.dispatchEvent(new CustomEvent('chat-visto')))" @cerrar-chat.window="chat = false" @modo-pelea.window="pelea = $event.detail.activo">
    {{-- Una sola pestaña por navegador: las pestañas comparten la sesión (el servidor no las distingue), así que se avisan
         entre ellas; al abrir el juego en otra pestaña, esta queda bloqueada. "Jugar acá" la recarga y bloquea a la otra --}}
    <div wire:ignore x-data="{ otraPestana: false }"
         x-init="if ('BroadcastChannel' in window) {
                     const canal = new BroadcastChannel('fighterblade-juego');
                     canal.onmessage = (e) => { if (e.data === 'abierta') otraPestana = true; };
                     canal.postMessage('abierta');
                 }"
         x-show="otraPestana" x-cloak
         class="fixed inset-0 z-[10000] flex items-center justify-center bg-black/90 px-4">
        <div class="metal-panel w-full max-w-xs p-5 rounded-xl text-center text-white">
            <p class="text-3xl mb-2">⚠️</p>
            <h2 class="text-lg font-bold text-yellow-300 mb-1 [text-shadow:0_2px_0_#000]">Te conectaste desde otro lugar</h2>
            <p class="text-sm text-gray-300 mb-4">Abriste el juego en otra pestaña de este navegador. Solo se puede jugar en una a la vez.</p>
            <button type="button" @click="location.reload()"
                class="metal-boton w-full py-2 rounded-lg font-bold bg-gradient-to-b from-green-500 to-green-800">
                Jugar acá
            </button>
        </div>
    </div>

    {{-- Tutorial: se abre con los botones "?" y solo la primera vez a los personajes nuevos --}}
    <x-tutorial :personaje="$personaje" />

    {{-- Fondo con imagen y capa oscura --}}
    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ asset('images/-juego.jpg') }}');"></div>
    <div class="absolute inset-0 bg-black bg-opacity-40"></div>

    {{-- Layout principal --}}
    <div class="relative flex flex-col lg:flex-row h-full text-white">

        {{-- Sidebar personaje (izquierda) --}}
    {{-- Fondo oscuro detrás de los paneles del celular (perfil / chat) --}}
    <div x-show="perfil || chat" x-cloak x-transition.opacity @click="perfil = false; chat = false"
         class="lg:hidden fixed inset-0 z-40 bg-black/70"></div>

    {{-- En PC fijo a la izquierda; en celular es un panel que se abre con el botón de perfil --}}
    <aside :class="perfil ? '!flex fixed inset-y-0 left-0 z-50 w-64' : ''"
        class="sidebar-pj hidden lg:flex lg:w-56 shrink-0 p-1 flex-col items-center space-y-1 [&>*]:shrink-0 min-h-0 max-h-full overflow-y-auto overflow-x-hidden text-xs select-none text-white metal-costado"
        style="background-image: url('{{ asset('images/-juego.jpg') }}'); background-size: cover; background-position: 77% center; background-color: #0c202e;">
            {{-- Celular: sin botón de cerrar (se cierra tocando afuera), así el nombre queda arriba de todo --}}

            {{-- Nombre estilo retro --}}
            {{-- La cara de quien lo representa: tocándola cambia los colores de su muñeco --}}
            @php $caraHeroe = $personaje->cara(); @endphp
            <div data-tope-gif class="metal-etiqueta relative z-20 w-full bg-gradient-to-b from-neutral-800 to-black rounded px-1 py-0.5 font-mono {{ $caraHeroe ? 'flex items-center gap-1.5' : '' }}">
                @if ($caraHeroe)
                <button type="button" wire:click="abrirAspecto" title="Cambiar los colores de tu personaje" aria-label="Cambiar los colores de tu personaje" class="heroe-cara w-12 shrink-0"><img src="{{ asset('storage/' . $caraHeroe) }}" alt=""></button>
                @endif
                <div class="min-w-0 flex-1">
                <h2 class="text-xs font-bold uppercase truncate w-full text-center text-red-500 tracking-wide"><span class="{{ $personaje->claseNombre() }}">{{ $personaje->nombre ?? 'Sin nombre' }}</span></h2>
                <p class="titulo-puesto truncate text-center text-[10px] empty:hidden">{{ $personaje->tituloPuesto() }}</p>
                </div>
            </div>

            {{-- Logout (y, para admins, el acceso a la administración: la barra de arriba no se muestra en el juego) --}}
            <div class="relative z-20 w-full flex justify-center gap-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-1.5 rounded bg-black/60 font-mono text-[11px] font-bold uppercase tracking-wide text-sky-300 hover:text-sky-200 underline underline-offset-2">
                        Logout
                    </button>
                </form>
                @if (auth()->user()?->isAdmin())
                    <a href="{{ route('posts.index') }}" class="px-1.5 rounded bg-black/60 font-mono text-[11px] font-bold uppercase tracking-wide text-amber-300 hover:text-amber-200 underline underline-offset-2">Admin</a>
                @endif
                {{-- Inventario lleno: aviso (lleva al inventario). Las partes, pociones y cofres que se ganan no entran --}}
                @if ($personaje->lugaresLibres() <= 0)
                    <button type="button" wire:click="$set('seccion', 'inventario')" title="Inventario lleno: lo que ganes no va a entrar"
                        class="px-1.5 rounded border border-black bg-gradient-to-b from-red-500 to-red-800 font-mono text-[11px] font-bold uppercase tracking-wide text-white animate-pulse shadow-[0_2px_0_#000]">
                        <i class="fa-solid fa-triangle-exclamation"></i> Lleno
                    </button>
                @endif
            </div>

            {{-- Contenedor relativo para ciudad + personaje: el personaje queda adentro del recuadro de la ciudad
                 (si es más grande, se corta en el borde; no sale por arriba ni se achica) --}}
            <div class="metal-etiqueta relative w-full max-w-[200px] h-40 mx-auto overflow-hidden !border-4 rounded-lg">
                @php
                $gifCiudad = $ciudadActual?->gif ?? null;
                @endphp
                @if($gifCiudad)
                <img src="{{ asset('storage/posts/' . $gifCiudad) }}" alt="Ciudad Actual" class="w-full h-40 rounded object-cover cursor-pointer"
                wire:click="$set('seccion', 'inventario')" />
                
                @endif

                @php
                $equipo = $personaje->equipo;
                $entrenamiento = $personaje->entrenamiento;
                $accesorio = $personaje->accesorio;
                $mostrarGifCompleto = false;
                $gif = null;
                if ($equipo && $entrenamiento && $accesorio &&
                    $equipo->origen_post_id === $entrenamiento->origen_post_id &&
                    $equipo->origen_post_id === $accesorio->origen_post_id) {
                    $mostrarGifCompleto = true;
                    $gif = \App\Models\Post::find($equipo->origen_post_id)?->gif;
                }
                if (!$mostrarGifCompleto && $personaje->post?->gif) $gif = $personaje->post->gif;
                @endphp

                @if($gif)
                {{-- Misma escala que en las peleas (con el ajuste de tamaño del set) --}}
                <div class="absolute bottom-1 left-1/2 -translate-x-1/2 cursor-pointer" @if (\App\Support\Equipamiento::visual($personaje, $gif)) style="--escala-gif:.82" @endif wire:click="$set('seccion', 'inventario')">
                    <x-con-aura :aura="$personaje->dibujoAura()" :gif="$gif"><x-gif-personaje :jugador="$personaje" :gif="$gif" alt="Personaje" class="block max-w-none" /></x-con-aura>
                </div>
                @endif
            </div>

            {{-- Nivel --}}
            <div class="metal-etiqueta px-4 py-0.5 rounded-full border-sky-500 bg-[#0a1628] font-mono font-bold text-sm text-sky-300 tracking-wide select-none">
                <span class="{{ $personaje->claseNivel() }}">Nv. {{ $personaje->nivel ?? 1 }}</span>
            </div>

            {{-- Oro y Diamante --}}
            <div class="w-full grid grid-cols-2 gap-1 font-mono text-sm select-none">
                <div wire:click="abrirModalGuardarOro" class="metal-etiqueta flex items-center justify-center gap-1.5 px-1 py-1 rounded-md bg-[#07090d] cursor-pointer hover:brightness-125">
                    <img src="{{ asset('images/oro.png?v=3') }}" class="h-3.5" />
                    <span class="text-yellow-400 font-semibold truncate">{{ number_format($personaje->oro, 0, ',', '.') }}</span>
                </div>
                <div class="metal-etiqueta flex items-center justify-center gap-1.5 px-1 py-1 rounded-md bg-[#07090d]">
                    <img src="{{ asset('images/diamante.png?v=3') }}" class="h-4" />
                    <span class="font-bold truncate bg-gradient-to-r from-[#6ee7b7] via-[#34d399] to-[#10b981] bg-clip-text text-transparent [filter:drop-shadow(1px_1px_0_#000)]">{{ number_format($personaje->diamante, 0, ',', '.') }}</span>
                </div>
            </div>
            <x-gemas-personaje :personaje="$personaje" class="w-full !mt-1" />

            {{-- Explorando: cuenta regresiva y cancelar. Al llegar a 0 avisa a la Ciudad para que aparezca el enemigo --}}
            @php
                $finExplorando = $personaje->fin_exploracion && $personaje->exploracion_duracion > 0
                    ? \Carbon\Carbon::parse($personaje->fin_exploracion) : null;
                $segundosExplorando = $finExplorando ? max(0, $finExplorando->timestamp - now()->timestamp) : 0;
            @endphp
            {{-- Contenedores fijos (display: contents) para los paneles que aparecen y desaparecen: si el @if quedara suelto,
                 Livewire empareja mal los elementos al redibujar y pisa el componente de stats de abajo (se traba el juego) --}}
            <div wire:key="panel-explorando" class="contents">
            @if ($finExplorando)
                <div wire:key="explorando-{{ $finExplorando->timestamp }}"
                     x-data="{ fin: Date.now() / 1000 + {{ $segundosExplorando }}, s: {{ $segundosExplorando }}, avisado: false }"
                     x-init="const t = setInterval(() => {
                                 s = Math.max(0, Math.ceil(fin - Date.now() / 1000));
                                 if (s <= 0 && !avisado) {
                                     avisado = true; clearInterval(t);
                                     setTimeout(() => $wire.recargarPersonaje(), 1200);
                                 }
                             }, 250)"
                     class="metal-caja border-sky-500 w-full p-2 rounded-lg text-center font-mono">
                    <p class="text-xs font-bold text-sky-300 uppercase tracking-wide">🧭 De expedición</p>
                    <p class="text-lg font-bold text-white" x-show="s > 0"
                       x-text="String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')">
                        {{ gmdate('i:s', $segundosExplorando) }}
                    </p>
                    <p class="text-sm font-bold text-yellow-300" x-show="s <= 0" x-cloak>¡Encontraste un enemigo!</p>
                    <button wire:click="cancelarExploracion" wire:loading.attr="disabled" x-show="s > 0"
                            class="metal-boton mt-1 w-full py-1 rounded text-xs font-bold text-white bg-gradient-to-b from-red-500 to-red-800">
                        Cancelar expedición
                    </button>
                </div>
            @endif
            </div>

            {{-- Cazando: cuenta regresiva del rastreo de la presa. Al terminar, el botón lleva a la Caza para enfrentarla --}}
            @php
                $cazaRastreo = \App\Models\Caza::activaDe($personaje->id);
                $cazaRastreo = $cazaRastreo?->estado === 'rastreando' ? $cazaRastreo : null;
                $segundosCaza = $cazaRastreo ? max(0, $cazaRastreo->fin_rastreo->timestamp - now()->timestamp) : 0;
                $presaRastreo = $cazaRastreo ? \App\Models\Post::conRivales()->find($cazaRastreo->post_id) : null;
            @endphp
            <div wire:key="panel-cazando" class="contents">
            @if ($cazaRastreo)
                <div wire:key="cazando-{{ $cazaRastreo->id }}-{{ $cazaRastreo->fin_rastreo->timestamp }}"
                     x-data="{ fin: Date.now() / 1000 + {{ $segundosCaza }}, s: {{ $segundosCaza }} }"
                     x-init="if (s > 0) { const t = setInterval(() => { s = Math.max(0, Math.ceil(fin - Date.now() / 1000)); if (s <= 0) clearInterval(t); }, 250) }"
                     class="metal-caja border-emerald-500 w-full p-2 rounded-lg text-center font-mono">
                    <p class="text-xs font-bold text-emerald-300 uppercase tracking-wide">🎯 Cazando</p>
                    @if ($presaRastreo)
                        <p class="text-[11px] font-bold truncate {{ $cazaRastreo->rareza === 'legendaria' ? 'text-amber-300' : ($cazaRastreo->rareza === 'rara' ? 'text-sky-300' : 'text-gray-300') }}">
                            {{ $cazaRastreo->rarezaInfo()['nombre'] }}: {{ $presaRastreo->titulo }}
                        </p>
                    @endif
                    <p class="text-lg font-bold text-white" x-show="s > 0"
                       x-text="(s >= 3600 ? Math.floor(s / 3600) + ':' : '') + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')">
                        {{ $segundosCaza >= 3600 ? gmdate('G:i:s', $segundosCaza) : gmdate('i:s', $segundosCaza) }}
                    </p>
                    <p class="text-sm font-bold text-yellow-300" x-show="s <= 0" @if ($segundosCaza > 0) x-cloak @endif>¡Encontraste la presa!</p>
                    <button wire:click="cambiarSeccion('caza')" x-show="s <= 0" @if ($segundosCaza > 0) x-cloak @endif
                            class="metal-boton mt-1 w-full py-1 rounded text-xs font-bold text-white bg-gradient-to-b from-emerald-500 to-emerald-800">
                        Ir a enfrentarla
                    </button>
                </div>
            @endif
            </div>

            {{-- Recuperándose después de una pelea: cuenta regresiva y recuperar con oro --}}
            @php
                // (también mientras explora, si lo atacaron en PvP: ver Personaje::segundosRecuperacion)
                $segundosRecuperacion = $personaje->segundosRecuperacion();
                $finRecuperacion = $segundosRecuperacion > 0 ? now()->addSeconds($segundosRecuperacion) : null;
                $costoRecuperacion = $personaje->nivel * 20;
            @endphp
            <div wire:key="panel-recuperacion" class="contents">
            @if ($segundosRecuperacion > 0)
                {{-- La cuenta se calcula contra la hora de fin; al llegar a 0 se oculta sola y el panel se actualiza --}}
                <div wire:key="recuperacion-{{ $finRecuperacion->timestamp }}"
                     x-data="{ fin: Date.now() / 1000 + {{ $segundosRecuperacion }}, s: {{ $segundosRecuperacion }} }"
                     x-show="s > 0"
                     x-init="const t = setInterval(() => {
                                 s = Math.max(0, Math.ceil(fin - Date.now() / 1000));
                                 if (s <= 0) { clearInterval(t); setTimeout(() => { $wire.recargarPersonaje(); Livewire.dispatch('recuperacionTerminada'); }, 1000); }
                             }, 250)"
                     class="metal-caja border-amber-500 w-full p-2 rounded-lg text-center font-mono">
                    <p class="text-xs font-bold text-yellow-300 uppercase tracking-wide">⏳ Recuperando</p>
                    <p class="text-lg font-bold text-white"
                       x-text="String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')">
                        {{ gmdate('i:s', $segundosRecuperacion) }}
                    </p>
                    <button wire:click="recuperarConOro" wire:loading.attr="disabled"
                            @disabled($personaje->oro < $costoRecuperacion)
                            class="metal-boton mt-1 w-full flex items-center justify-center gap-1 py-1 rounded text-xs font-bold text-black bg-gradient-to-b from-yellow-300 to-yellow-600 disabled:opacity-50">
                        Recuperar ya ·
                        <img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-3.5 w-3.5">
                        {{ number_format($costoRecuperacion, 0, ',', '.') }}
                    </button>
                </div>
            @endif
            </div>

            {{-- Recuadro único: Stats y EXP --}}
            <div wire:key="recuadro-stats" class="metal-etiqueta w-full !mt-2 font-mono !border-4 rounded-lg p-1 space-y-1.5"
                style="background-color: rgba(0,0,0,0.6); background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120' font-family='monospace' font-size='9' fill='%23ffffff' fill-opacity='0.09'%3E%3Ctext x='4' y='12'%3E10%3C/text%3E%3Ctext x='58' y='20'%3E18%3C/text%3E%3Ctext x='96' y='10'%3E01%3C/text%3E%3Ctext x='24' y='40'%3E71%3C/text%3E%3Ctext x='80' y='46'%3E10%3C/text%3E%3Ctext x='6' y='66'%3E48%3C/text%3E%3Ctext x='50' y='72'%3E01%3C/text%3E%3Ctext x='100' y='78'%3E78%3C/text%3E%3Ctext x='30' y='98'%3E14%3C/text%3E%3Ctext x='76' y='106'%3E01%3C/text%3E%3Ctext x='4' y='116'%3E70%3C/text%3E%3C/svg%3E&quot;); background-size: 120px 120px;">

                {{-- Asignar stats --}}
                @livewire('asignar-stats', ['personaje' => $personaje], key($personaje->id))

                <div class="px-2 space-y-1.5">
                    {{-- Barra EXP --}}
                    <x-barra-exp :personaje="$personaje" />
                </div>
            </div>

            {{-- Recargar + tipo de daño y poderes (los mismos que en el inventario / la pelea). El nombre aparece al pasar el mouse o tocar --}}
            @php
                $postPoderesPj = $personaje->postDeCombate();
                // Mismo tipo que usa la pelea: el del set completo equipado o, si no, el del set base
                $tipoDanioPj = $postPoderesPj?->tipo ?? $personaje->post?->tipo;
                $poderesPj = $postPoderesPj?->poderes ?? collect();
            @endphp
            <div class="w-full flex flex-wrap items-center justify-center gap-1 mt-1">
                @if ($tipoDanioPj)
                    <x-icono-tipo :tipo="$tipoDanioPj" tam="w-10 h-10" class="cursor-pointer" />
                @endif
                @foreach ($poderesPj as $poder)
                    <x-icono-poder :poder="$poder" tam="w-10 h-10" class="cursor-pointer" />
                @endforeach
                @foreach (array_filter([$personaje->joya, $personaje->joya2]) as $anillo)
                    <x-icono-joya :joya="$anillo" tam="w-10 h-10" class="cursor-pointer" />
                @endforeach
                @if ($personaje->objeto_consumible)
                    <x-icono-pocion :pocion="$personaje->objeto_consumible" tam="w-10 h-10" class="cursor-pointer" />
                @endif
            </div>
            <div class="flex justify-center mt-1">
                <button type="button" onclick="location.reload()" title="Refrescar página" aria-label="Refrescar página"
                    class="metal-boton w-7 h-7 flex items-center justify-center bg-gradient-to-b from-red-600 to-red-900 rounded-full text-white">
                    <i class="fa-solid fa-arrow-rotate-right text-xs"></i>
                </button>
            </div>

            {{-- Botón admin --}}
            @auth
                @if(auth()->user()->is_admin)
                    @livewire('editar-personaje-modal', ['personaje' => $personaje])
                @endif
            @endauth
        </aside>

        {{-- Contenedor columna principal: Nav y sección principal --}}
        <div class="flex flex-col flex-grow min-h-0 overflow-hidden">
            @php
                // Botones del celular: redondos, a los costados (izquierda / derecha)
                $botonesMovilIzq = [
                    ['seccion' => 'inventario', 'nombre' => 'Inventario'],
                    ['seccion' => 'pase', 'nombre' => 'Pase de batalla'],
                    ['seccion' => 'viajar', 'nombre' => 'Viajar'],
                    ['seccion' => 'mercado', 'nombre' => 'Mercado'],
                    ['seccion' => 'forja', 'nombre' => 'Herrería'],
                    ['seccion' => 'actividades', 'nombre' => 'Actividades'],
                    ['seccion' => 'extra', 'nombre' => 'Extras'],
                ];
                $botonesMovilDer = [
                    ['seccion' => 'ranking', 'nombre' => 'Ranking'],
                    ['seccion' => 'clan', 'nombre' => 'Clan'],
                    ['seccion' => 'casino', 'nombre' => 'Casino'],
                    ['seccion' => 'peleas', 'nombre' => 'Mis Peleas'],
                    ['seccion' => 'drops', 'nombre' => 'Mis Drops'],
                    ['seccion' => 'galeria', 'nombre' => 'Mis Personajes'],
                    ['seccion' => 'calendario', 'nombre' => 'Calendario'],
                    ['seccion' => 'torneo', 'nombre' => 'Torneo'],
                ];
                // En el inventario y en Actividades (los minijuegos) se necesita el ancho: quedan solo Extras y Ranking (la Ciudad está en la barra de arriba)
                if (in_array($seccion, ['inventario', 'actividades'], true)) {
                    $botonesMovilIzq = array_values(array_filter($botonesMovilIzq, fn ($b) => $b['seccion'] === 'extra'));
                    $botonesMovilDer = array_values(array_filter($botonesMovilDer, fn ($b) => $b['seccion'] === 'ranking'));
                }
                // Premios del Pase de batalla sin reclamar: el número rojo de su botón
                $premiosPase = \App\Support\PaseBatalla::cantidadPendientes($personaje);
                $trabajoListo = \App\Support\Actividades::pendientes($personaje->id);
                $botonRedondo = 'metal-boton flex items-center justify-center rounded-full text-white bg-gradient-to-b';
                $botonCuadrado = 'metal-boton w-11 h-11 shrink-0 flex items-center justify-center rounded-lg text-white bg-gradient-to-b from-slate-600 to-slate-900';
            @endphp

            {{-- Barra superior (solo celular): Ciudad · nombre, nivel, oro y esmeraldas · perfil --}}
            <div class="metal-panel metal-barra lg:hidden relative z-30 flex items-center gap-1 sm:gap-2 px-2 py-1">
                <button type="button" wire:click="cambiarSeccion('inicio')" aria-label="Ciudad" class="{{ $botonCuadrado }}">
                    <x-icono-seccion nombre="ciudad" />
                </button>
                <div class="flex-1 min-w-0 text-center font-mono leading-tight">
                    <p class="truncate text-sm font-bold"><span class="{{ $personaje->claseNombre() }}">{{ $personaje->nombre }}</span> <span class="{{ $personaje->claseNivel() ?: 'text-sky-300' }}">Nv. {{ $personaje->nivel ?? 1 }}</span></p>
                    <p class="flex items-center justify-center gap-3 text-xs font-bold">
                        <span class="flex items-center gap-1 text-yellow-400"><img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="h-3.5">{{ number_format($personaje->oro, 0, ',', '.') }}</span>
                        <span class="flex items-center gap-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-3.5"><span class="num-esmeralda">{{ number_format($personaje->diamante, 0, ',', '.') }}</span></span>
                    </p>
                </div>
                {{-- Notificaciones del juego y transacciones --}}
                <livewire:avisos-juego :personaje-id="$personaje->id" estilo="celular" :key="'avisos-cel-' . $personaje->id" />
                <x-boton-sonido class="w-8 h-8 text-xs" />
                <button type="button" @click="$dispatch('abrir-tutorial')" title="Cómo jugar" aria-label="Cómo jugar"
                    class="metal-boton w-8 h-8 text-base shrink-0 flex items-center justify-center rounded-full text-white font-extrabold bg-gradient-to-b from-sky-500 to-sky-800">?</button>
                <button type="button" @click="perfil = true" aria-label="Mi personaje" class="{{ $botonCuadrado }}">
                    <x-icono-seccion nombre="perfil" />
                </button>
            </div>

            {{-- Botones redondos a los costados (solo celular); la sección abierta queda en verde --}}
            @foreach (['left-1' => $botonesMovilIzq, 'right-1' => $botonesMovilDer] as $lado => $botonesLado)
                {{-- En una pelea (y su resultado) no se muestran: tapaban el texto de las rondas --}}
                <div x-show="! pelea" class="lg:hidden fixed {{ $lado }} top-[4.25rem] z-30 flex flex-col gap-2">
                    @foreach ($botonesLado as $boton)
                        <button type="button" wire:click="cambiarSeccion('{{ $boton['seccion'] }}')" title="{{ $boton['nombre'] }}" aria-label="{{ $boton['nombre'] }}"
                            class="relative {{ $botonRedondo }} w-11 h-11 text-lg {{ $seccion === $boton['seccion'] ? 'border-yellow-400 from-green-600 to-green-900' : 'from-slate-600 to-slate-900' }}">
                            <x-icono-seccion :nombre="$boton['seccion']" />
                            @if ($boton['seccion'] === 'pase' && $premiosPase)<span class="aviso-numero">{{ $premiosPase }}</span>@endif
                            @if ($boton['seccion'] === 'actividades' && $trabajoListo)<span class="aviso-numero" title="Terminaste un trabajo">{{ $trabajoListo }}</span>@endif
                        </button>
                    @endforeach
                </div>
            @endforeach

            {{-- Nav arriba con fondo de la landing --}}
            <nav class="relative hidden lg:flex flex-col gap-2 p-2 sm:p-3 metal-panel w-full rounded-lg text-xs sm:text-sm bg-cover bg-center"
                style="background-image: url('{{ asset('images/fondo.jpg') }}');">
                <div class="absolute inset-0 bg-black bg-opacity-80 rounded"></div>
                <div class="absolute top-2 right-2 z-20 flex gap-1.5">
                    <x-boton-sonido class="w-9 h-9 text-sm" />
                    <button type="button" @click="$dispatch('abrir-tutorial')" title="Cómo jugar" aria-label="Cómo jugar"
                    class="metal-boton w-9 h-9 text-lg shrink-0 flex items-center justify-center rounded-full text-white font-extrabold bg-gradient-to-b from-sky-500 to-sky-800">?</button>
                </div>
                <div class="relative z-10 flex flex-col gap-2 pr-20">
                {{-- Ícono arriba y nombre abajo; la sección abierta queda con el borde dorado. Personajes, Poderes y Equipos van en la ciudad, debajo de los usuarios de la zona --}}
                <div class="flex flex-wrap justify-center items-center gap-1.5">
                    @foreach ([
                        'inicio' => 'Ciudad', 'inventario' => 'Inventario', 'pase' => 'Pase', 'mercado' => 'Mercado', 'forja' => 'Herrería', 'actividades' => 'Actividades', 'viajar' => 'Viajar', 'clan' => 'Clan', 'ranking' => 'Ranking', 'casino' => 'Casino',
                        'extra' => 'Extras', 'galeria' => 'Mis Personajes', 'peleas' => 'Mis Peleas', 'drops' => 'Mis Drops', 'calendario' => 'Calendario', 'torneo' => 'Torneo',
                    ] as $clave => $nombre)
                        <button type="button" wire:key="nav-{{ $clave }}" wire:click="cambiarSeccion('{{ $clave }}')"
                            class="relative metal-boton boton-nav {{ $seccion === $clave ? 'border-yellow-400 text-yellow-200' : 'text-gray-100' }}">
                            <x-icono-seccion :nombre="$clave === 'inicio' ? 'ciudad' : $clave" />
                            {{ $nombre }}
                            @if ($clave === 'pase' && $premiosPase)<span class="aviso-numero">{{ $premiosPase }}</span>@endif
                            @if ($clave === 'actividades' && $trabajoListo)<span class="aviso-numero" title="Terminaste un trabajo">{{ $trabajoListo }}</span>@endif
                        </button>
                    @endforeach
                    {{-- Notificaciones del juego y transacciones --}}
                    <livewire:avisos-juego :personaje-id="$personaje->id" estilo="pc" :key="'avisos-pc-' . $personaje->id" />
                </div>
                </div>
            </nav>

            {{-- Sección principal --}}
            {{-- Al cambiar de sección se empieza desde arriba --}}
            <main x-init="$watch('$wire.seccion', () => $nextTick(() => $el.scrollTop = 0))" class="flex-grow min-h-0 overflow-auto p-2 bg-gray-800/50">
                @if ($seccion === 'inicio')
                    @livewire('explorar', ['personajeId' => $personaje->id, 'ciudadId' => $ciudadActual->id], key('inicio-'.$reloadCounters['inicio']))
                @elseif ($seccion === 'viajar')
                    @livewire('viajar', ['personaje' => $personaje], key('viajar-'.$reloadCounters['viajar']))
                @elseif ($seccion === 'inventario')
                    <livewire:inventario :personajeId="$personaje->id" wire:key="inventario-{{ $personaje->id }}-{{ $reloadCounters['inventario'] }}" />
                @elseif ($seccion === 'mercado')
                    @livewire('mercado', ['personaje' => $personaje], key('mercado-'.$reloadCounters['mercado']))
                @elseif ($seccion === 'ranking')
                    @livewire('ranking', key('ranking-'.$reloadCounters['ranking']))
                @elseif ($seccion === 'clan')
                    <livewire:clan />
                @elseif ($seccion === 'extra')
                    <livewire:extra :personaje="$personaje" :key="'extra-' . $reloadCounters['extra']" />
                @elseif ($seccion === 'sets')
                    @livewire('sets', key('sets-'.$reloadCounters['sets']))
                @elseif ($seccion === 'poderes')
                    @livewire('poderes', key('poderes-' . $reloadCounters['poderes']))
                @elseif ($seccion === 'equipos')
                    @livewire('equipos', ['personaje' => $personaje], key('equipos'))
                @elseif ($seccion === 'descubrimientos')
                    @livewire('descubrimientos', ['personaje' => $personaje], key('descubrimientos'))
                    @elseif ($seccion === 'galeria')
                @livewire('galeria-personajes', ['personajeId' => $personaje->id], key('galeria-'.$reloadCounters['galeria']))
                @elseif ($seccion === 'casino')
                @livewire('casino', ['personaje' => $personaje], key('casino-'.$reloadCounters['casino']))
                @elseif ($seccion === 'caza')
                @livewire('caza', ['personaje' => $personaje], key('caza-'.$reloadCounters['caza']))
                @elseif ($seccion === 'misiones')
                @livewire('misiones', ['personaje' => $personaje], key('misiones-'.($reloadCounters['misiones'] ?? 0)))
                @elseif ($seccion === 'torre')
                @livewire('torre', ['personaje' => $personaje], key('torre-'.($reloadCounters['torre'] ?? 0)))
                @elseif ($seccion === 'calendario')
                @livewire('calendario', key('calendario-'.($reloadCounters['calendario'] ?? 0)))
                @elseif ($seccion === 'torneo')
                @livewire('torneo', ['personaje' => $personaje], key('torneo-'.($reloadCounters['torneo'] ?? 0)))
                @elseif ($seccion === 'guerra')
                @livewire('guerra', ['personaje' => $personaje], key('guerra-'.($reloadCounters['guerra'] ?? 0)))
                @elseif ($seccion === 'jefe')
                @livewire('jefe', ['personaje' => $personaje], key('jefe-'.($reloadCounters['jefe'] ?? 0)))
                @elseif ($seccion === 'mazmorra')
                @livewire('mazmorra', ['personaje' => $personaje], key('mazmorra-'.($reloadCounters['mazmorra'] ?? 0)))
                @elseif ($seccion === 'actividades')
                @livewire('actividades', ['personaje' => $personaje], key('actividades-'.($reloadCounters['actividades'] ?? 0)))
                @elseif ($seccion === 'entrenar')
                @livewire('entrenar', ['personaje' => $personaje], key('entrenar-'.($reloadCounters['entrenar'] ?? 0)))
                @elseif ($seccion === 'pase')
                @livewire('pase', ['personaje' => $personaje], key('pase-'.($reloadCounters['pase'] ?? 0)))
                @elseif ($seccion === 'forja')
                @livewire('forja', ['personaje' => $personaje], key('forja-'.($reloadCounters['forja'] ?? 0)))
                @elseif ($seccion === 'drops')
                @livewire('mis-drops', ['personajeId' => $personaje->id], key('drops-'.($reloadCounters['drops'] ?? 0)))
                @elseif ($seccion === 'peleas')
                @livewire('mis-peleas', ['personajeId' => $personaje->id, 'peleaCompartidaId' => $peleaCompartidaId], key('peleas-'.$reloadCounters['peleas']))
                @endif
            </main>

            {{-- Barra inferior (solo celular): perfil · chat --}}
            <div x-show="! pelea" class="metal-panel metal-barra lg:hidden relative z-30 flex items-center justify-between px-3 py-1">
                <button type="button" @click="perfil = true" aria-label="Mi personaje" class="{{ $botonRedondo }} w-10 h-10 from-slate-600 to-slate-900">
                    <x-icono-seccion nombre="perfil" />
                </button>
                <button type="button" @click="chat = true" aria-label="Chat" class="relative {{ $botonRedondo }} w-10 h-10 from-slate-600 to-slate-900">
                    <x-icono-seccion nombre="chat" />
                    {{-- Punto rojo: mensajes privados sin leer o mensajes nuevos en el chat general --}}
                    @livewire('aviso-chat', ['personajeId' => $personaje->id], key('aviso-chat-' . $personaje->id))
                </button>
            </div>
        </div>

        {{-- Chat lateral derecho (solo PC) --}}
        <div :class="chat ? '!flex fixed inset-0 !h-auto z-50 !w-full' : ''" class="w-[380px] h-full hidden lg:flex flex-col bg-[#0c202e]">
            <button type="button" @click="chat = false" aria-label="Cerrar chat"
                class="lg:hidden self-end m-2 w-8 h-8 shrink-0 flex items-center justify-center rounded-full metal-boton bg-gradient-to-b from-red-600 to-red-900 text-white font-bold">&times;</button>
            @livewire('chat-sidebar', ['personajeId' => $personaje->id])
        </div>
    </div>

    {{-- Modal banco de oro --}}
    @if($modalGuardarOro)
    {{-- Modal 3D (mismo estilo que los modales de jugador) --}}
    <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2" wire:click="$set('modalGuardarOro', false)">
        <div wire:click.stop
             class="metal-panel relative w-full max-w-xs p-4 rounded-xl text-white text-center space-y-3">
            <button type="button" wire:click="$set('modalGuardarOro', false)" aria-label="Cerrar"
                class="metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800">&times;</button>

            <h2 class="flex items-center justify-center gap-2 text-xl font-bold text-yellow-300 [text-shadow:0_2px_0_#000]">
                <img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-5 w-5"> Banco de Oro
            </h2>

            {{-- Oro encima y guardado --}}
            <div class="grid grid-cols-2 gap-2 text-sm font-bold">
                @foreach (['En mano' => $personaje->oro, 'Guardado' => $oroGuardado] as $etiquetaOro => $cantidadOro)
                    <div class="metal-caja py-1.5 rounded-lg">
                        <p class="text-[10px] uppercase tracking-wide text-gray-400">{{ $etiquetaOro }}</p>
                        <p class="flex items-center justify-center gap-1 text-yellow-300">
                            <img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-4 w-4">{{ number_format($cantidadOro ?? 0, 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>

            <input type="number" wire:model.defer="montoOro" min="1" placeholder="Cantidad"
                class="metal-campo w-full px-3 py-1.5 rounded-lg text-white text-center text-sm" />

            <div class="grid grid-cols-2 gap-2">
                <button wire:click="guardarOro" wire:loading.attr="disabled"
                    class="metal-boton py-1.5 rounded-lg font-bold text-sm text-white bg-gradient-to-b from-green-500 to-green-800 disabled:opacity-50">
                    Guardar
                </button>
                <button wire:click="retirarOro" wire:loading.attr="disabled"
                    class="metal-boton py-1.5 rounded-lg font-bold text-sm text-black bg-gradient-to-b from-yellow-300 to-yellow-600 disabled:opacity-50">
                    Retirar
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Los colores de su muñeco: se abre solo la primera vez y tocando su cara en el panel --}}
    @if ($eligiendoAspecto)
    @php $precioAspecto = $personaje->pelo ? \App\Support\Muneco::ORO_CAMBIAR : 0; @endphp
    <div wire:key="elegir-aspecto" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 px-2">
        <div class="metal-panel relative w-full max-w-md max-h-[94dvh] overflow-y-auto rounded-xl p-4 text-white">
            <h2 class="text-center text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]">Tu personaje</h2>
            <p class="mb-3 text-center text-sm text-gray-300">Se ve en tu inventario y en tu ficha, con los equipamientos que lleves puestos. Seguís peleando con tu luchador.
                @if (! $precioAspecto) Elegí bien: el nombre queda para toda la ronda y cambiar los colores cuesta {{ \App\Support\Muneco::ORO_CAMBIAR }} de oro. @endif
                @if ($personaje->skin()) <b class="text-amber-300">Ahora llevás una skin puesta: tocá el ojo en tu inventario para verlo.</b> @endif</p>
            @if (! $precioAspecto)
            <label class="mb-3 block text-sm font-bold text-yellow-300">Nombre
                <input type="text" wire:model="nuevoNombre" maxlength="255" placeholder="Escribí un nombre" aria-label="Nombre" class="metal-campo mt-1 w-full rounded-lg p-2 font-normal text-white">
            </label>
            @error('nuevoNombre') <p class="mb-3 text-center text-sm font-bold text-red-400">{{ $message }}</p> @enderror
            @endif
            <x-elegir-aspecto />
            <div class="mt-4 flex justify-center gap-3">
                <button type="button" wire:click="$set('eligiendoAspecto', false)" class="metal-boton rounded-lg bg-gradient-to-b from-gray-600 to-gray-800 px-4 py-2 text-sm font-bold">{{ $precioAspecto ? 'Cerrar' : 'Después' }}</button>
                <button type="button" wire:click="guardarAspecto" wire:loading.attr="disabled" @if ($precioAspecto) x-bind:disabled="$wire.pelo === '{{ $personaje->pelo }}' && $wire.ojos === '{{ $personaje->ojos }}' && $wire.ropa === '{{ $personaje->ropa }}'" @endif
                        class="metal-boton flex items-center gap-2 rounded-lg bg-gradient-to-b from-green-500 to-green-800 px-6 py-2 text-sm font-bold disabled:opacity-50">
                    @if ($precioAspecto) Cambiar <img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="h-4 w-4">{{ $precioAspecto }} @else Elegir @endif
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Duelos e intercambios: avisos y ventana de intercambio --}}
    <livewire:desafios :personajeId="$personaje->id" :key="'desafios-' . $personaje->id" />

    {{-- Perfil de un jugador tocado en los Conectados del chat (el mismo modal del Ranking) --}}
    <livewire:ranking-list :ranking="collect()" tipo="Nivel" :personaje="$personaje" :solo-modal="true" key="perfil-jugador-chat" />

    {{-- Script recarga --}}
    @push('scripts')
    <script>
        window.addEventListener('recargar-pagina', () => location.reload());
    </script>
    @endpush
</div>
