{{-- Sin scroll propio: usa el del área principal del juego (si no, quedaban dos barras de scroll) --}}
<div id="contenedor-explorar" class="flex flex-col w-full text-white">
  {{-- Avisa a la interfaz si se está mostrando el resultado de una pelea (las rondas): en el celular se esconden los
       botones de los costados y la barra de abajo, que tapaban el texto. Con el enemigo esperando (Atacar / Huir) se ven.
       Al salir de la ciudad vuelve a avisar que no --}}
  @php $enPelea = ! empty($resultadosRondas); @endphp
  <div wire:key="modo-pelea-{{ $enPelea ? 1 : 0 }}" class="hidden"
       x-data="{ init() { setTimeout(() => window.dispatchEvent(new CustomEvent('modo-pelea', { detail: { activo: @js($enPelea) } })), 0) },
                 destroy() { window.dispatchEvent(new CustomEvent('modo-pelea', { detail: { activo: false } })) } }"></div>

  <div class="w-full flex justify-center">
    <div class="flex flex-col items-center justify-center px-4 space-y-4 relative w-full max-w-[1000px]">


      @if($ciudadActual)
      <h2 class="text-xl font-bold text-center text-yellow-300 drop-shadow-md animate-pulse relative z-30">
        Te encontrás en {{ $ciudadActual->nombre }}
      </h2>

      {{-- Bestia de la cacería --}}
      @if ($enemigo && ($cazaVista = $this->cazaActiva()))
        <div class="metal-panel px-3 py-1.5 rounded-lg text-sm font-bold text-center {{ $cazaVista->rareza === 'ancestral' ? 'border-red-500 text-red-300' : ($cazaVista->rareza === 'legendaria' ? 'border-amber-400 text-amber-200' : ($cazaVista->rareza === 'rara' ? 'border-sky-400 text-sky-200' : 'border-gray-400 text-gray-200')) }}">
          🎯 {{ $enemigo->titulo }} · {{ $cazaVista->rarezaInfo()['nombre'] }}
          <x-trofeos :de="$cazaVista->trofeosAlGanar($personaje)" class="justify-center text-white" />
        </div>
      @endif

      {{-- Rival de misión --}}
      @if ($enemigo && ($misionVista = $this->misionActiva()))
        <div class="metal-panel px-3 py-1.5 rounded-lg border-amber-400 text-amber-200 text-sm font-bold text-center">
          📜 Misión {{ $misionVista->orden }}: {{ $enemigo->titulo }} <span class="text-gray-300">(Nv {{ $this->nivelEnemigo() }})</span>
          <span class="text-yellow-300">· premio: {{ number_format($misionVista->recompensa_oro * (1 + \App\Support\PoderRival::premio($this->forjaRival()) / 100), 0, ',', '.') }} oro + exp</span>
        </div>
      @endif

      {{-- Rival de un piso de la Torre --}}
      @if ($enemigo && ($pisoVista = $this->torreActiva()))
        <div class="metal-panel px-3 py-1.5 rounded-lg border-violet-400 text-violet-200 text-sm font-bold text-center">
          🗼 Torre · Piso {{ $pisoVista->piso }}: {{ $enemigo->titulo }} <span class="text-gray-300">(Nv {{ $this->nivelEnemigo() }})</span>
        </div>
      @endif
      {{-- Franja de buffs activos: totales por tipo + cada buff de a uno, rotando --}}
@php
  $buffTipos = [
    'xp'   => ['activos' => $buffsExperienciaActivos ?? [], 'nombre' => 'EXP',  'icono' => asset('images/buff-exp.png'),  'color' => 'text-green-300',  'borde' => 'border-green-500'],
    'oro'  => ['activos' => $buffsOroActivos ?? [],         'nombre' => 'ORO',  'icono' => asset('images/oro.png?v=3'),  'color' => 'text-yellow-300', 'borde' => 'border-yellow-500'],
    'drop' => ['activos' => $buffsDropActivos ?? [],        'nombre' => 'DROP', 'icono' => asset('images/buff-drop.png'), 'color' => 'text-purple-300', 'borde' => 'border-purple-500'],
  ];

  $totalesBuff = [];
  $itemsBuff = [];
  foreach ($buffTipos as $tipo => $data) {
    if (empty($data['activos'])) {
      continue;
    }

    // Los personales suman completo; los globales solo hasta llegar al 100%
    $buffsPersonales = collect($data['activos'])->where('global', false)->values();
    $restante = max(0, 100 - $buffsPersonales->sum('porcentaje'));
    $visibles = $buffsPersonales->map(fn ($b) => $b + ['visible' => $b['porcentaje']])->all();
    foreach (collect($data['activos'])->where('global', true) as $buff) {
      if ($restante <= 0) break;
      $aporte = min($restante, $buff['porcentaje']);
      $restante -= $aporte;
      $visibles[] = $buff + ['visible' => $aporte];
    }

    $totalesBuff[] = ['nombre' => $data['nombre'], 'icono' => $data['icono'], 'color' => $data['color'], 'borde' => $data['borde'],
                      'valor' => '+' . array_sum(array_column($visibles, 'visible')) . '%'];
    foreach ($visibles as $buff) {
      $itemsBuff[] = [
        'icono'  => $data['icono'],
        'titulo' => 'Buff ' . $data['nombre'] . ' +' . $buff['visible'] . '%',
        'color'  => $data['color'],
        'origen' => $buff['global'] ? 'Global' : 'Personal',
        'frase'  => $buff['frase'] ?? null,
        'fin'    => $buff['finTimestamp'],
      ];
    }
  }

  // La comida (App\Support\Cocina)
  if ($comida = \App\Support\Cocina::activa($personaje)) {
    $totalesBuff[] = ['nombre' => $comida['nombre'], 'icono' => asset(\App\Support\Cocina::imagen($comida['clave'])), 'color' => 'text-amber-300', 'borde' => 'border-amber-500', 'valor' => ''];
    foreach ($comida['bonus'] as $que => $porcentaje) {
      $datosBonus = \App\Support\Cocina::BONUS[$que];
      $itemsBuff[] = [
        'icono'  => asset($datosBonus['imagen']),
        'titulo' => ($que === 'recuperacion' ? '' : '+') . $porcentaje . '% ' . $datosBonus['nombre'],
        'color'  => 'text-amber-300',
        'origen' => 'Comida',
        'frase'  => null,
        'fin'    => $comida['fin'],
      ];
    }
  }

  // Exploración rápida (se acumula: cada premio del casino suma horas)
  $rapidaActiva = \App\Models\ExploracionRapida::activaPara($personaje->id);
  if ($rapidaActiva) {
    $totalesBuff[] = ['nombre' => 'EXPEDICIÓN RÁPIDA', 'icono' => asset('images/casino/rapida.png'), 'color' => 'text-orange-300', 'borde' => 'border-orange-500', 'valor' => ''];
    $itemsBuff[] = [
      'icono'  => asset('images/casino/rapida.png'),
      'titulo' => 'Expedición rápida',
      'color'  => 'text-orange-300',
      'origen' => '5 → 2 · 10 → 5 · 15 → 10 min',
      'frase'  => null,
      'fin'    => $rapidaActiva->fin->timestamp,
    ];
  }
@endphp

@if (count($itemsBuff))
<div class="metal-panel w-full max-w-[650px] rounded-xl px-3 py-2"
     x-data="{
        items: @js($itemsBuff),
        actual: 0,
        ahora: Math.floor(Date.now() / 1000),
        init() {
            setInterval(() => { this.ahora = Math.floor(Date.now() / 1000) }, 1000);
            if (this.items.length > 1) setInterval(() => { this.actual = (this.actual + 1) % this.items.length }, 4000);
        },
        restante(fin) {
            const s = fin - this.ahora;
            if (s <= 0) return 'Finalizado';
            const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
            return h > 0 ? `${h}h ${m}m` : `${m}m ${String(x).padStart(2, '0')}s`;
        },
     }">

    {{-- Totales activos --}}
    <div class="flex flex-wrap justify-center gap-1.5">
        @foreach ($totalesBuff as $total)
            <span class="flex items-center gap-1 px-2 py-0.5 rounded-md border bg-black/40 text-xs font-extrabold tracking-wide {{ $total['borde'] }} {{ $total['color'] }}">
                <img src="{{ $total['icono'] }}" alt="" class="h-4 w-4 object-contain [filter:drop-shadow(1px_1px_0_#000)]">
                {{ $total['nombre'] }} <span class="text-white">{{ $total['valor'] }}</span>
            </span>
        @endforeach
    </div>

    {{-- Un buff por vez, rotando --}}
    <div class="relative h-12 mt-1.5 overflow-hidden">
        <template x-for="(item, i) in items" :key="i">
            <div x-show="actual === i"
                 x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-3"
                 class="absolute inset-0 flex items-center justify-center gap-2 text-center">
                <img :src="item.icono" alt="" class="h-8 w-8 object-contain shrink-0 [filter:drop-shadow(1px_2px_0_#000)]">
                <div class="leading-tight min-w-0">
                    <p class="text-sm font-extrabold [text-shadow:0_1px_0_#000]" :class="item.color">
                        <span x-text="item.titulo"></span>
                        <span class="text-[11px] font-semibold text-gray-300" x-text="'· ' + item.origen"></span>
                    </p>
                    <p class="text-xs text-gray-200 truncate">
                        <span x-show="item.frase" class="italic" x-text="'“' + item.frase + '” · '"></span>
                        ⏳ <span class="font-bold text-white" x-text="restante(item.fin)"></span>
                    </p>
                </div>
            </div>
        </template>
    </div>

    {{-- Puntitos de posición --}}
    <div class="flex justify-center gap-1" x-show="items.length > 1">
        <template x-for="(item, i) in items" :key="'p' + i">
            <button type="button" @click="actual = i" class="h-1.5 rounded-full transition-all"
                    :class="actual === i ? 'w-4 bg-white' : 'w-1.5 bg-white/30'"></button>
        </template>
    </div>
</div>
@endif



      @php
      $equipo = $personaje->equipo;
      $entrenamiento = $personaje->entrenamiento;
      $accesorio = $personaje->accesorio;

      $mostrarGifCompleto = false;
      $gifMostrar = $personaje->gif;

      if ($equipo && $entrenamiento && $accesorio) {
      if (
      $equipo->origen_post_id &&
      $equipo->origen_post_id === $entrenamiento->origen_post_id &&
      $equipo->origen_post_id === $accesorio->origen_post_id
      ) {
      $gifCompleto = \App\Models\Post::find($equipo->origen_post_id)?->gif;
      if ($gifCompleto) {
      $gifMostrar = $gifCompleto;
      $mostrarGifCompleto = true;
      }
      }
      }

      // Poderes a los costados del escenario: los del set completo equipado o los del personaje, y los del enemigo
      $poderesLadoPersonaje = collect();
      if ($enemigo) {
        $poderesLadoPersonaje = $personaje->postDeCombate()?->poderes ?? collect();
      }
      $poderesLadoEnemigo = $enemigo ? $this->poderesDelEnemigo() : collect();
      $pildoraPoder = 'metal-etiqueta block px-2 py-1 rounded text-xs bg-gradient-to-b from-[#2f5470] to-[#0a1a26]';

      // Si en la pelea entró en un estado (Frenesí, Trance...), su gif del escenario también se tiñe (como en las rondas).
      // Solo con la pelea en pantalla: si aparece otro enemigo, los estados de la pelea anterior no cuentan
      $claseEstadoEscena = [];
      foreach (['personaje' => 'Personaje', 'enemigo' => 'Enemigo'] as $ladoEstado => $sufijoEstado) {
          $claseEstadoEscena[$ladoEstado] = empty($resultadosRondas) ? '' : match (true) {
              ! empty(${'poderActivoFrenesi' . $sufijoEstado}) => 'estado-frenesi',
              ! empty(${'poderActivoFuriaCiega' . $sufijoEstado}) => 'estado-furia',
              ! empty(${'poderActivoTrance' . $sufijoEstado}) => 'estado-trance',
              ! empty(${'poderActivoSuperNova' . $sufijoEstado}) => 'estado-supernova',
              ! empty(${'poderActivoSuperCarga' . $sufijoEstado}) => 'estado-supercarga',
              default => '',
          };
      }
      @endphp

      <div class="w-full flex items-center justify-center gap-3">
      {{-- Poderes del personaje (a su costado) --}}
      @if ($enemigo)
      <aside class="hidden md:flex w-36 shrink-0 flex-col items-end gap-1.5 text-right text-white">
        <p class="text-sm font-semibold leading-tight [text-shadow:0_2px_0_#000]">Poderes de<br><span class="text-yellow-400">{{ $personaje->nombre }}</span></p>
        <div class="flex flex-wrap justify-end gap-1.5">
        {{-- Tipo de daño con el que pelea (el del set completo equipado o el base) --}}
        @if ($tipoLadoPersonaje = $personaje->postDeCombate()?->tipo)
          <x-icono-tipo :tipo="$tipoLadoPersonaje" tam="w-10 h-10" />
        @endif
        @forelse ($poderesLadoPersonaje as $poder)
          <x-icono-poder :poder="$poder" tam="w-10 h-10" />
        @empty
          <span class="text-xs italic text-gray-400">Sin poderes</span>
        @endforelse
        </div>
      </aside>
      @endif

      {{-- Contenedor ciudad con overflow-hidden para evitar desbordes.
           Celular: de borde a borde (tapa el padding del main y de esta columna: 0.5rem + 1rem por lado) y más alto --}}
      <div
        class="metal-marco metal-ancho relative sm:rounded-xl overflow-hidden select-none -mx-6 w-[calc(100%+3rem)] shrink-0 sm:mx-0 sm:w-full sm:shrink max-w-none sm:max-w-[650px] min-h-[300px] sm:min-h-[240px] pt-6">

        {{-- Fondo: la ciudad, o el escenario si es una misión --}}
        <img src="{{ asset('storage/posts/' . ($escenarioMision ?? $ciudadActual->gif)) }}" alt="Ciudad {{ $ciudadActual->nombre }}"
          class="absolute inset-0 w-full h-full object-cover object-bottom z-0" />

        {{-- Personaje: estiloGif lo escala para que todos midan lo mismo y pisen la misma línea.
             Con un rival enfrente va sin el equipamiento puesto, como los gifs de la pelea --}}
        <div class="absolute bottom-1 left-0 sm:left-[8%] z-10">
          <x-con-aura :aura="$personaje->dibujoAura()" :gif="$gifMostrar"><x-gif-personaje :jugador="$enemigo ? null : $personaje" :gif="$gifMostrar" :alt="'Personaje ' . $personaje->nombre"
            class="block max-w-none {{ $personaje->orientacion_gif === 'derecha' ? 'scale-x-[-1]' : '' }} {{ $claseEstadoEscena['personaje'] }}" /></x-con-aura>
        </div>

        {{-- La mascota puesta, a su lado, con un ojo para verla o no. Con un rival enfrente no está --}}
        @if (! $enemigo && \App\Support\Mascota::de($personaje->mascota))
        @unless ($personaje->mascota_oculta)
        <x-mascota :objeto="$personaje->mascota" class="mascota-zona" />
        @endunless
        @php $textoOjo = ($personaje->mascota_oculta ? 'Mostrar ' : 'Ocultar ') . $personaje->mascota->nombre; @endphp
        <button type="button" wire:click="alternarMascota" wire:loading.attr="disabled" wire:target="alternarMascota" title="{{ $textoOjo }}" aria-label="{{ $textoOjo }}"
                class="metal-boton absolute top-2 left-3 z-20 flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-b text-sm {{ $personaje->mascota_oculta ? 'from-gray-600 to-gray-800 text-gray-300' : 'from-sky-500 to-sky-800 text-white' }}">
          <i class="fa-solid {{ $personaje->mascota_oculta ? 'fa-eye-slash' : 'fa-eye' }}"></i>
        </button>
        @endif

        {{-- Enemigo --}}
        @if($enemigo)
        {{-- Su + y su poder, antes de pelear (tocándolo se ve el detalle) --}}
        @php $forjaEnPantalla = $this->forjaRival(); @endphp
        @if (empty($resultadosRondas) && ($forjaEnPantalla !== null || $this->cazaActiva()))
        <div class="absolute top-2 right-2 z-20 cursor-pointer" wire:click="mostrarModalEnemigo">
          <x-poder-rival :forja="$forjaEnPantalla" :stats="$this->statsEnemigoEnPelea($this->poderesDePelea()[1])" />
        </div>
        @endif
        <div class="absolute bottom-1 right-0 sm:right-[8%] z-10 scale-x-[-1] cursor-pointer" wire:click="mostrarModalEnemigo">
          <x-con-aura :aura="$enemigo instanceof \App\Models\Personaje ? $enemigo->dibujoAura() : ($this->cazaActiva()?->rarezaInfo()['aura'])" :gif="$this->gifEnemigo()"><x-gif-personaje :gif="$this->gifEnemigo() ?? 'default_enemigo.gif'"
            :alt="'Enemigo ' . ($enemigo->nombre ?? $enemigo->titulo)" class="block max-w-none {{ $claseEstadoEscena['enemigo'] }}" /></x-con-aura>
        </div>
        @elseif ($personaje->comerciante_oferta)
        {{-- 💰 El Comerciante Khonshu, donde va el enemigo --}}
        @php
          $postComerciante = \App\Support\Comerciante::post();
          $gifComerciante = $postComerciante?->gif;
          // Foto del círculo: la que se carga en Personajes especiales → Editar → Foto (si todavía es el gif, se recorta la cara)
          $fotoComerciante = $postComerciante?->imagen && ! str_ends_with(strtolower($postComerciante->imagen), '.gif') ? $postComerciante->imagen : null;
        @endphp
        <div class="absolute bottom-1 right-0 sm:right-[8%] z-10 scale-x-[-1]">
          <img src="{{ $gifComerciante ? asset('storage/' . $gifComerciante) : asset('images/comerciante/khonshu.gif') }}" alt="El Comerciante Khonshu"
            style="{{ $gifComerciante ? \App\Models\Post::estiloGif($gifComerciante) : '' }}" class="block max-w-none [filter:drop-shadow(0_0_8px_rgba(250,204,21,0.45))]" />
        </div>
        {{-- Lo que dice, en un globo arriba de él --}}
        <div class="absolute top-3 right-2 sm:right-[5%] z-20 max-w-[62%] sm:max-w-[48%] rounded-lg border-2 border-black bg-[#fdf6e3] pl-9 pr-2.5 py-1.5 text-left text-black shadow-[0_3px_0_#000]">
          {{-- Su cara en un círculo, en la esquina del globo --}}
          <span class="absolute -top-3 -left-3 w-11 h-11 rounded-full overflow-hidden border-2 border-amber-500 bg-gradient-to-b from-[#3b2a10] to-[#120c04] shadow-[0_2px_0_#000]">
            @if ($fotoComerciante)
              <img src="{{ asset('storage/' . $fotoComerciante) }}" alt="" class="absolute inset-0 w-full h-full object-cover">
            @else
              <img src="{{ asset('images/comerciante/khonshu.gif') }}" alt="" class="absolute left-1/2 -top-2.5 -translate-x-1/2 w-[160%] max-w-none [image-rendering:pixelated]">
            @endif
          </span>
          <p class="text-[10px] font-extrabold uppercase tracking-wide text-amber-700">El Comerciante Khonshu</p>
          <p class="text-xs sm:text-sm italic leading-snug">“{{ $personaje->comerciante_oferta['saludo'] ?? '' }}”</p>
          <span class="absolute -bottom-2 right-10 w-3 h-3 rotate-45 bg-[#fdf6e3] border-r-2 border-b-2 border-black"></span>
        </div>
        @endif
      </div> {{-- FIN overflow-hidden --}}

      {{-- Poderes del enemigo (a su costado) --}}
      @if ($enemigo)
      <aside class="hidden md:flex w-36 shrink-0 flex-col items-start gap-1.5 text-left text-white">
        <p class="text-sm font-semibold leading-tight [text-shadow:0_2px_0_#000]">Poderes de<br><span class="text-yellow-400">{{ $enemigo->nombre ?? $enemigo->titulo }}</span></p>
        <div class="flex flex-wrap justify-start gap-1.5">
        @if ($tipoLadoEnemigo = $this->gifsEnemigo()?->tipo ?? $enemigo->tipo ?? null)
          <x-icono-tipo :tipo="$tipoLadoEnemigo" tam="w-10 h-10" />
        @endif
        @forelse ($poderesLadoEnemigo as $poder)
          <x-icono-poder :poder="$poder" tam="w-10 h-10" />
        @empty
          <span class="text-xs italic text-gray-400">Sin poderes</span>
        @endforelse
        </div>
      </aside>
      @endif
      </div>{{-- FIN fila escenario + poderes --}}
      
  {{-- Opciones para explorar --}}
  @if ($mostrarOpciones)
    <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 z-10">
        <div class="metal-panel flex flex-col items-center justify-center gap-1.5 rounded-lg p-1.5 w-20 mt-2">
            @php
                // Si hay exploración rápida activa, mostrar los tiempos reducidos
                $minutosBase = [5, 10, 15];
                $minutosMostrar = $minutosBase;

                if (\App\Models\ExploracionRapida::activaPara($personaje->id)) {
                    $minutosMostrar = [
                        5 => 2,
                        10 => 5,
                        15 => 10,
                    ];
                } else {
                    // Sin buff, simplemente usar los tiempos normales
                    $minutosMostrar = [
                        5 => 5,
                        10 => 10,
                        15 => 15,
                    ];
                }

                // Zona inicial (El Comienzo): una sola exploración de 2 minutos (1 con exploración rápida)
                if ($this->esZonaInicial()) {
                    $minutosMostrar = [5 => \App\Models\ExploracionRapida::activaPara($personaje->id)
                        ? \App\Livewire\Explorar::MINUTOS_ZONA_INICIAL_RAPIDA
                        : \App\Livewire\Explorar::MINUTOS_ZONA_INICIAL];
                }
            @endphp

            @foreach($minutosMostrar as $original => $modificado)
                <button wire:click="explorar({{ $original }})" wire:loading.attr="disabled"
                    class="metal-boton text-white w-full h-8 flex flex-col items-center justify-center text-[9px] leading-none font-semibold rounded bg-gradient-to-b from-[#2f5470] to-[#0a1a26]">
                    <span>Expedición</span>
                    <span class="text-sm font-bold mt-0.5">
                        {{ $modificado }} min
                    </span>
                </button>
            @endforeach

            <button wire:click="$set('mostrarOpciones', false)"
                class="mt-1 text-white text-[10px] underline hover:text-gray-200">
                Cancelar
            </button>
        </div>
    </div>
@endif





      {{-- "Explorando..." se muestra en el panel lateral; acá queda solo el temporizador invisible que hace aparecer al enemigo --}}
      @if($tiempoExploracion !== null && $personaje->exploracion_duracion > 0)
      <div wire:key="contador-{{ $tiempoExploracion }}-{{ $personaje->exploracion_duracion }}" class="hidden"
        x-data="{ fin: Date.now() / 1000 + {{ (int) $tiempoExploracion }}, t: null,
                  {{-- Al redibujar, este contador se reemplaza: el viejo se apaga (si no, el aviso llegaba dos veces) --}}
                  destroy() { clearInterval(this.t) } }"
        x-init="t = setInterval(() => { if (Date.now() / 1000 >= fin) { clearInterval(t); $wire.onTimerTerminado(); } }, 250)"></div>
      @endif



      @push('scripts')
      <script>
    window.addEventListener('recargarPagina', () => {
      location.reload();
    });
      </script>
      @endpush



      @if($enemigo)
      {{-- VS (centrado en el gif) --}}
      <div class="absolute top-[62%] left-1/2 transform -translate-x-1/2 -translate-y-1/2 text-white z-10 flex flex-col items-center">
        {{-- Referencia: la parte que está en juego ya te la tiró este enemigo --}}
        @php $parteSacada = $this->parteYaSacada(); @endphp
        @if ($parteSacada)
          <div class="absolute bottom-full mb-2 flex flex-col items-center" title="Ya sacaste {{ $parteSacada['nombre'] }}">
            @if ($parteSacada['imagen'])
              <x-marco-parte :tipo="$parteSacada['tipo']" class="w-14 h-14">
                  <img src="{{ asset('storage/posts/' . $parteSacada['imagen']) }}" alt="{{ $parteSacada['nombre'] }}"
                   class="w-14 h-14 rounded-md object-cover border-2 shadow-[0_2px_0_#000] {{ ['equipo' => 'border-indigo-500', 'entrenamiento' => 'border-yellow-400', 'accesorio' => 'border-pink-500'][$parteSacada['tipo']] ?? 'border-black' }}" />
              </x-marco-parte>
            @endif
          </div>
        @endif
        <span class="vs-animado text-4xl font-extrabold text-white tracking-wider italic [text-shadow:2px_2px_0_#000,-1px_-1px_0_#000]">
          VS
        </span>
      </div>

      {{-- Botones --}}
      @if($mostrarBotonesBatalla)
      <div class="absolute bottom-3 left-1/2 transform -translate-x-1/2 z-10 flex items-center gap-2">
        <button wire:click="atacar" wire:loading.attr="disabled"
          class="metal-boton bg-gradient-to-b from-[#2f5470] to-[#0a1a26] text-white font-bold py-2 px-4 text-sm rounded">
          Atacar
        </button>
        <button wire:click="huir" wire:loading.attr="disabled"
          class="metal-boton bg-gradient-to-b from-[#2f5470] to-[#0a1a26] text-white font-bold py-2 px-4 text-sm rounded">
          Huir
        </button>
      </div>
      @endif

      <style>
        @keyframes vsPulso {
          0%   { transform: scale(1) rotate(-6deg);   filter: drop-shadow(0 0 4px rgba(255,80,80,0.6)); }
          50%  { transform: scale(1.25) rotate(-6deg); filter: drop-shadow(0 0 14px rgba(255,60,60,1)); }
          100% { transform: scale(1) rotate(-6deg);   filter: drop-shadow(0 0 4px rgba(255,80,80,0.6)); }
        }
        .vs-animado {
          display: inline-block;
          animation: vsPulso 1.2s ease-in-out infinite;
        }
      </style>
      @endif

      @else
      <p class="text-gray-400 text-xl">No hay ciudad actual asignada.</p>
      @endif
    </div>
  </div>

  {{-- Lo que va encontrando en la expedición y, al terminar, los hallazgos (App\Support\Exploracion) --}}
  <div wire:key="hallazgos" class="contents">
    @if (! $resultadosRondas && ($expedicion = $personaje->expedicion))
      @livewire('hallazgos', ['personajeId' => $personaje->id], key('hallazgos-' . $expedicion['inicio'] . ($expedicion['cobrada'] ? '-fin' : '')))
    @endif
  </div>

  {{-- Botón Explorar --}}
  <div class="{{ $resultadosRondas ? 'mt-4' : 'mt-3' }} text-center w-full">
    @php
      // Botones de la ciudad: ícono de pixel (x-icono-seccion) con el nombre abajo, del color --c. Al pasar el mouse se ilumina el fondo y salta el ícono
      $botonCiudad = 'boton-ciudad flex flex-col items-center justify-center gap-0.5 w-[4.75rem] h-[3.9rem] rounded-lg text-[color:var(--c)] text-[10px] font-extrabold uppercase tracking-wide disabled:opacity-40 disabled:grayscale disabled:cursor-not-allowed';
    @endphp
    {{-- 💰 El Comerciante Khonshu: su saludo y las partes que vende (hasta despedirse no hay botones de la ciudad) --}}
    @if (! $enemigo && ($oferta = $personaje->comerciante_oferta))
      @include('livewire.partials.comerciante', ['oferta' => $oferta])
    @endif

    {{-- Tarjeta transparente con los botones (en una pelea no hay botones, así que no se muestra) --}}
    @if (!$enemigo && ! $personaje->comerciante_oferta)
    <div class="inline-flex flex-wrap justify-center items-start gap-2 p-2 rounded-xl metal-panel">
      @if (!$mostrarOpciones && !$enemigo && !$tiempoExploracion)
      <button wire:click="toggleExplorar" class="{{ $botonCiudad }}" style="--c:#ef4444">
        <x-icono-seccion nombre="expedicion" />
        Expedición
      </button>
      @endif
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'descubrimientos' })" class="{{ $botonCiudad }} relative" style="--c:#2dd4bf">
        @if ($premiosListos = \App\Support\Exploracion::pendientes($personaje))<span class="aviso-numero" title="Premios para reclamar">{{ $premiosListos }}</span>@endif
        <x-icono-seccion nombre="descubrimientos" />
        Hallazgos
      </button>

      {{-- Caza y Misiones abren su sección del juego (no se muestran durante una pelea;
           mientras te recuperás quedan apagados y se prenden solos al terminar la espera) --}}
      @if (!$enemigo)
      @php $recupCiudad = $personaje->segundosRecuperacion(); @endphp
      <div class="contents" wire:key="botones-ciudad-{{ $recupCiudad }}"
           x-data="{ recup: {{ $recupCiudad }}, finRecup: Date.now() / 1000 + {{ $recupCiudad }} }"
           x-init="setInterval(() => recup = Math.max(0, Math.ceil(finRecup - Date.now() / 1000)), 500)">
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'caza' })" x-bind:disabled="recup > 0"
        x-bind:title="recup > 0 ? 'Te estás recuperando' : ''"
        class="{{ $botonCiudad }}" style="--c:#22c55e">
        <x-icono-seccion nombre="caza" />
        Caza
      </button>
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'misiones' })" x-bind:disabled="recup > 0"
        x-bind:title="recup > 0 ? 'Te estás recuperando' : ''"
        class="{{ $botonCiudad }} relative" style="--c:#f59e0b">
        @if ($premiosListos = count(\App\Support\MiniPase::pendientes($personaje, 'misiones')))<span class="aviso-numero" title="Premios para reclamar">{{ $premiosListos }}</span>@endif
        <x-icono-seccion nombre="misiones" />
        Misiones
      </button>
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'torre' })" x-bind:disabled="recup > 0"
        x-bind:title="recup > 0 ? 'Te estás recuperando' : ''"
        class="{{ $botonCiudad }} relative" style="--c:#a78bfa">
        @if ($premiosListos = count(\App\Support\MiniPase::pendientes($personaje, 'torre')))<span class="aviso-numero" title="Premios para reclamar">{{ $premiosListos }}</span>@endif
        <x-icono-seccion nombre="torre" />
        Torre
      </button>
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'mazmorra' })" x-bind:disabled="recup > 0"
        x-bind:title="recup > 0 ? 'Te estás recuperando' : ''"
        class="{{ $botonCiudad }}" style="--c:#f43f5e">
        <x-icono-seccion nombre="mazmorra" />
        Mazmorra
      </button>
      {{-- Jefe de la semana (al lado de la Mazmorra) --}}
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'jefe' })" x-bind:disabled="recup > 0"
        x-bind:title="recup > 0 ? 'Te estás recuperando' : ''"
        class="{{ $botonCiudad }}" style="--c:#e11d48">
        <x-icono-seccion nombre="jefe" />
        Jefe
      </button>
      {{-- Guerra de clanes (domingos) --}}
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'guerra' })"
        class="{{ $botonCiudad }}" style="--c:#f97316">
        <x-icono-seccion nombre="guerra" />
        Guerra
      </button>
      {{-- Entrenamiento con el maestro: se puede aunque te estés recuperando --}}
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'entrenar' })"
        class="{{ $botonCiudad }}" style="--c:#fb923c">
        <x-icono-seccion nombre="entrenar" />
        Entrenar
      </button>
      {{-- Trabajos y minijuegos: se puede mientras se entrena --}}
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: 'actividades' })"
        class="{{ $botonCiudad }} relative" style="--c:#eab308">
        @if ($trabajoListo = \App\Support\Actividades::pendientes($personaje->id))<span class="aviso-numero" title="Terminaste un trabajo">{{ $trabajoListo }}</span>@endif
        <x-icono-seccion nombre="actividades" />
        Actividades
      </button>
      </div>
      @endif
    </div>
    @endif

    @if ($mensajeExploracion)
    <p class="mt-2 text-red-500 font-semibold">{{ $mensajeExploracion }}</p>
    @endif
  </div>

@if($mostrarRanking)
<div class="mt-4 w-full max-w-4xl mx-auto flex flex-col md:flex-row md:justify-between md:items-start gap-4 px-2">
  {{-- Usuarios en la zona (esquina izquierda): el podio y las filas del Ranking --}}
  <div class="w-full md:w-[22rem] max-sm:px-9 text-white text-sm">
    @php $usuariosEnZona = count($rankingCiudad ?? []); @endphp
    <h2 class="text-lg font-bold text-yellow-300 text-center mb-2 [text-shadow:0_2px_0_#000]">
      {{ $usuariosEnZona }} {{ $usuariosEnZona === 1 ? 'usuario' : 'usuarios' }} en la zona
    </h2>

    @if($rankingCiudad && count($rankingCiudad) > 0)
      {{-- Todos los usuarios de la zona; con muchos aparece el scroll --}}
      <div class="max-h-[34rem] overflow-y-auto px-1 pt-3 [scrollbar-width:thin] [scrollbar-color:#4b5563_transparent]">
        @php
          // Nivel y peleas PvP ganadas / perdidas
          $filasZona = collect($rankingCiudad)->map(fn ($pj) => $pj->filaRanking(new \Illuminate\Support\HtmlString(
              '<span class="' . ($pj->claseNivel() ?: 'text-yellow-300') . '">Nivel ' . (int) $pj->nivel . '</span> <span class="ml-1.5 inline-block" title="PvP: ganadas / perdidas">' . \App\Models\Personaje::ganadasPerdidas($pj->pvp_ganadas, $pj->pvp_perdidas) . '</span>'
          ), $pj->id === $personaje->id));
        @endphp
        <x-ranking accion="mostrarModalPersonaje" :filas="$filasZona" />
      </div>
    @else
      <p class="text-center text-gray-400 italic mt-2">No hay jugadores en esta ciudad.</p>
    @endif
  </div>

  {{-- Anuncios (esquina derecha): los publican los admins en Administración → Anuncios --}}
  @php
    $anuncios = \App\Models\Anuncio::activos()->with('autor')->withCount('likes')
      ->withExists(['likes as me_gusta' => fn ($q) => $q->where('users.id', auth()->id())])
      ->take(\App\Models\Anuncio::MAXIMO_EN_PANEL)->get();
  @endphp
  {{-- Anuncios: panel 3D con tarjetas (foto del autor, título, detalle, texto, llamado y "me gusta") --}}
  <div class="metal-panel w-full md:w-[24rem] rounded-xl p-4 text-white text-sm border-yellow-600">
    <h2 class="text-xl font-bold text-yellow-300 text-center mb-3 [text-shadow:0_2px_0_#000]">Anuncios</h2>

    @if($anuncios->isNotEmpty())
      <div class="max-h-[26rem] overflow-y-auto sidebar-pj pr-1 pl-3 pt-3 space-y-5">
        @foreach($anuncios as $anuncio)
          @php $fotoAutor = $anuncio->fotoAutor(); @endphp
          <div wire:key="anuncio-{{ $anuncio->id }}" class="metal-caja relative pl-7 pr-3 pt-2 pb-2 rounded-xl">
            {{-- Foto del autor, asomando por la esquina --}}
            <div class="absolute -left-3 -top-3 w-10 h-10 rounded-full overflow-hidden bg-black shadow-[0_2px_0_#000]">
              @if ($fotoAutor)
                <img src="{{ asset('storage/' . $fotoAutor) }}" alt="{{ $anuncio->autor?->name }}" class="w-full h-full object-cover">
              @else
                <span class="w-full h-full flex items-center justify-center text-sm font-bold text-yellow-300">{{ mb_substr($anuncio->autor?->name ?? 'A', 0, 1) }}</span>
              @endif
            </div>

            {{-- Autor · me gusta --}}
            <div class="flex items-center justify-between gap-2">
              <p class="min-w-0 truncate font-bold text-yellow-300 [text-shadow:0_1px_0_#000]">{{ $anuncio->autor?->name ?? 'Admin' }}</p>
              <button type="button" wire:click="meGustaAnuncio({{ $anuncio->id }})" aria-label="Me gusta"
                      class="shrink-0 flex items-center gap-1 text-sm font-bold transition-transform active:scale-90 {{ $anuncio->me_gusta ? 'text-red-500' : 'text-gray-300 hover:text-red-400' }}">
                <i class="{{ $anuncio->me_gusta ? 'fa-solid' : 'fa-regular' }} fa-heart"></i>
                @if ($anuncio->likes_count > 0)<span class="text-white">{{ $anuncio->likes_count }}</span>@endif
              </button>
            </div>

            <p class="mt-0.5 font-bold text-orange-400 [text-shadow:0_1px_0_#000]">{{ $anuncio->titulo }}</p>
            @if ($anuncio->detalle)
              <p class="mt-1 text-xs font-bold text-white">{{ $anuncio->detalle }}</p>
            @endif
            <p class="text-xs text-gray-200 whitespace-pre-line">{{ $anuncio->texto }}</p>
            @if ($anuncio->llamado)
              <p class="mt-1 font-bold text-orange-400 [text-shadow:0_1px_0_#000]">{{ $anuncio->llamado }}</p>
            @endif
            <p class="mt-1 text-right text-[10px] text-gray-400">{{ $anuncio->created_at->format('d/m/Y H:i') }}</p>
          </div>
        @endforeach
      </div>
    @else
      <p class="text-center text-gray-400 italic mt-2">No hay anuncios por ahora.</p>
    @endif
  </div>
</div>

{{-- Personajes, Poderes y Equipos: centrados en la pantalla, en una tarjeta transparente --}}
<div class="mt-4 flex justify-center px-2">
  <div class="inline-flex justify-center gap-2 p-1.5 rounded-xl border border-white/10 bg-black/20 backdrop-blur-[2px] shadow-[0_4px_12px_rgba(0,0,0,0.5)]">
    @foreach (['sets' => 'Personajes', 'poderes' => 'Poderes', 'equipos' => 'Equipos'] as $seccionBoton => $nombreBoton)
      <button type="button" x-on:click="Livewire.dispatch('cambiarSeccion', { nuevaSeccion: '{{ $seccionBoton }}' })"
        class="metal-boton px-2.5 py-1 text-xs rounded-md font-semibold uppercase text-white bg-gradient-to-b from-neutral-700 to-black">
        {{ $nombreBoton }}
      </button>
    @endforeach
  </div>
</div>
@endif


@if($mostrarModal && $personajeSeleccionadoModal)
  @php
    $esMiPersonaje = $personajeSeleccionadoModal->user_id === auth()->id();
  @endphp
  <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2"
       wire:click="$set('mostrarModal', false)">
    {{-- Modal 3D del jugador (mismo estilo que el del enemigo) --}}
    <div class="metal-panel relative w-full max-w-sm max-h-[85vh] overflow-auto p-4 rounded-xl text-white"
         wire:click.stop>

      <!-- Botón cerrar -->
      <button wire:click="$set('mostrarModal', false)"
              class="metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800">&times;</button>

      <x-ficha-jugador :jugador="$personajeSeleccionadoModal" :gif="$gifPersonajeEquipado" :stats="$personajeSeleccionadoModalStats"
          :ver-datos="$esMiPersonaje || auth()->user()?->puedeVerDatosDeOtros()" class="mb-4" />

      <!-- Botón atacar (no a uno mismo; los novatos no atacan ni son atacados) -->
      @if (! $esMiPersonaje && ($personaje->esNovato() || $personajeSeleccionadoModal->esNovato()))
        <p class="w-full text-center py-2 rounded-lg border border-black text-xs font-bold text-gray-300 bg-gradient-to-b from-gray-600 to-gray-800 shadow-[0_3px_0_#000]">
          🛡️ {{ $personaje->esNovato() ? 'Podés atacar jugadores desde el nivel ' . (\App\Livewire\Explorar::NIVEL_MAX_ENEMIGO_ESPECIAL + 1) : 'Jugador nuevo: todavía no se lo puede atacar' }}
        </p>
      @elseif (! $esMiPersonaje)
        <x-boton-atacar :personaje="$personaje" :objetivo="$personajeSeleccionadoModal"
            :href="route('atacar.personaje', ['personajeId' => $personaje->id, 'objetivoId' => $personajeSeleccionadoModal->id])" />
      @endif
      @if (! $esMiPersonaje)
        <x-botones-desafio :objetivo-id="$personajeSeleccionadoModal->id" />
      @endif
    </div>
  </div>
@endif

{{-- Modal del enemigo --}}
@if($modalEnemigoVisible && $enemigo)
  <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2"
       wire:click="$set('modalEnemigoVisible', false)">
    {{-- Modal 3D (mismo estilo que los paneles del juego) --}}
    <div class="metal-panel relative w-full max-w-xs max-h-[85vh] overflow-auto p-4 rounded-xl text-white"
         wire:click.stop>

      <!-- Botón cerrar -->
      <button wire:click="$set('modalEnemigoVisible', false)"
              class="metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800">&times;</button>

      <!-- GIF del enemigo -->
      <div class="mx-auto mb-3 h-32 w-40 flex items-end justify-center overflow-hidden rounded-lg border-2 border-black bg-black/50
                  shadow-[inset_0_4px_10px_rgba(0,0,0,0.9)]">
        <img src="{{ asset('storage/' . ($this->gifEnemigo() ?? 'default_enemigo.gif')) }}" alt="Enemigo"
             style="{{ \App\Models\Post::estiloGif($this->gifEnemigo() ?? null, (int) ($enemigo->es_enemigo ?? 0) === \App\Models\Post::BESTIA ? 0.5 : 0.8) }}" class="block max-w-none scale-x-[-1]">
      </div>

      <!-- Nombre y nivel -->
      <h2 class="text-xl font-bold text-center mb-1 [text-shadow:0_2px_0_#000]">{{ $enemigo->nombre ?? $enemigo->titulo }} <x-poder-rival :forja="$this->forjaRival()" class="!text-sm" /></h2>
      <p class="text-center mb-3">
        <span class="metal-etiqueta inline-block px-2 py-0.5 rounded-full text-xs font-bold text-yellow-300 bg-gradient-to-b from-[#2f5470] to-[#0a1a26]">
          Nivel {{ $this->nivelEnemigo() }}
        </span>
      </p>

      <!-- Stats: los mismos con los que te pelea (refuerzo, sus poderes y tu Anulación de poder) -->
      @php
        $anuladosModalEnemigo = \App\Support\AnulacionPoder::anulados($this->poderesDelEnemigo(), $personaje->postDeCombate()?->poderes ?? []);
      @endphp
      <p class="text-center text-[11px] text-gray-400 -mt-1 mb-1">Poder con el que te pelea</p>
      <div class="metal-caja font-mono rounded-lg p-2 space-y-1.5 mb-3">
        <x-poder-batalla :stats="$enemigoModalStats" />
        @if ($forjaEnModal = $this->forjaRival())<p class="text-center text-xs font-bold text-green-400">Premio: {{ \App\Support\PoderRival::textoPremio($forjaEnModal) }}</p>@endif
      </div>

      <!-- Poderes -->
      @php $anillosEnemigo = $enemigo instanceof \App\Models\Personaje ? array_filter([$enemigo->joya, $enemigo->joya2]) : []; @endphp
      @if($this->poderesDelEnemigo()->isNotEmpty() || $anillosEnemigo)
        <div class="metal-caja rounded-lg p-2 text-left">
          {{-- Solo los iconos: el nombre y la descripción aparecen al pasar el mouse o al tocar --}}
          <div class="flex flex-wrap justify-center gap-2">
            @foreach ($this->poderesDelEnemigo() as $poder)
              <x-icono-poder :poder="$poder" tam="w-11 h-11" class="cursor-pointer {{ in_array($poder->nombre, $anuladosModalEnemigo, true) ? 'grayscale opacity-40' : '' }}" />
            @endforeach
            @foreach ($anillosEnemigo as $anillo)
              <x-icono-joya :joya="$anillo" tam="w-11 h-11" class="cursor-pointer" />
            @endforeach
          </div>
        </div>
      @endif
    </div>
  </div>
@endif



  {{-- Resultados de las rondas de combate y recompensas (fuera del overflow-hidden para no cortarse) --}}
  @include('livewire.partials.resultado-pelea', ['idPeleaCompartir' => $ultimaPeleaId, 'poderesRepEn' => $enemigo ? $this->poderesDelEnemigo() : null])

</div>