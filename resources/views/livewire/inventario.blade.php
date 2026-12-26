<div class="text-white">
 
  <div wire:key="inventario-{{ $reloadInventario }}">
    @php
    $equipo = $personaje->equipo;
    $entrenamiento = $personaje->entrenamiento;
    $accesorio = $personaje->accesorio;

    $mostrarImagenCompleta = false;
    $imagen = null;
    $nombrePostEquipado = null;

    if ($equipo && $entrenamiento && $accesorio) {
    if (
    $equipo->origen_post_id &&
    $equipo->origen_post_id === $entrenamiento->origen_post_id &&
    $equipo->origen_post_id === $accesorio->origen_post_id
    ) {
    $mostrarImagenCompleta = true;
    $postEquipado = \App\Models\Post::find($equipo->origen_post_id);
    $imagen = $postEquipado?->imagen ?? null;
    $nombrePostEquipado = $postEquipado?->nombre ?? null;
    }
    }

    if (! $mostrarImagenCompleta && $personaje->post?->imagen) {
    $imagen = $personaje->post->imagen;
    }

    $tipoPersonaje = $personaje->post->tipo ?? 'Desconocido';
    // Mismo tipo que usa la pelea: el del set completo equipado o, si no, el del set base (una parte suelta no lo cambia)
    $tipoFinal = $personaje->postDeCombate()?->tipo ?? $tipoPersonaje;
    @endphp

    {{-- El personaje en el medio, en la ciudad donde está, con lo que lleva puesto a los costados --}}
    @php
      $forjaSet = $mostrarImagenCompleta ? min($equipo->forja, $entrenamiento->forja, $accesorio->forja) : 0;
      $bonusSet = $personaje->bonusSet();
      $postCombate = $personaje->postDeCombate();
      $gifPersonaje = $postCombate?->gif ?? $personaje->gif;
      $statsPocion = $objetoEquipado ? (is_array($objetoEquipado->stats) ? $objetoEquipado->stats : (json_decode($objetoEquipado->stats, true) ?: [])) : [];
      $pocionPuesta = $objetoEquipado && $objetoEquipado->pocion && ($statsPocion['usos_restantes'] ?? 1) > 0 ? $objetoEquipado : null;
      // Poción de oro o de esmeraldas (lugar aparte)
      $pocionRecurso = $personaje->pocion_recurso_id ? \App\Models\Objeto::find($personaje->pocion_recurso_id) : null;
      $statsRecurso = $pocionRecurso ? \App\Models\Personaje::decodificarStats($pocionRecurso->stats) : [];
    @endphp
    <div x-data="{ detalle: null }" class="panel-metal {{ \App\Support\Herreria::brillo((int) $forjaSet) }} mt-5 mb-4 mx-1 xl:mx-auto max-w-6xl p-2 sm:p-4 text-white">
      <h2 class="panel-placa !-mt-6 sm:!-mt-8 !text-lg !px-6">Inventario</h2>

      {{-- Quién es y con cuánto pelea --}}
      <div class="mt-3 mb-3 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 sm:justify-between">
        <div class="min-w-0 text-center sm:text-left">
          <p class="truncate text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]">{{ $personaje->nombre }}
            <span class="text-sm font-semibold text-gray-400">{{ $clan->nombre ?? '(Sin clan)' }}</span></p>
          <p class="text-sm font-semibold">Nivel <span class="text-yellow-400">{{ $personaje->nivel }}</span> · {{ $nombrePostEquipado ?? $personaje->post->nombre ?? 'Ninguno' }}</p>
        </div>
        <div class="flex flex-wrap justify-center gap-2 text-xs text-gray-300">
          <p class="equipo-cifra">Poder de<br>Batalla <b class="text-orange-400">{{ number_format(\App\Support\PoderBatalla::total($personaje->statsDeCombate()), 0, ',', '.') }}</b></p>
          <p class="equipo-cifra">Set<br>completo <b class="{{ $bonusSet ? 'text-yellow-300' : 'text-gray-500' }}">{{ $bonusSet ? '+' . $bonusSet['porcentaje'] . '%' : 'No' }}</b></p>
        </div>
      </div>

      <div class="equipamiento">
        <div class="equipo-grilla">
          @foreach ([['equipo' => 'Equipo', 'entrenamiento' => 'Entrenamiento', 'accesorio' => 'Accesorio'], null, ['joya' => 'Joya']] as $columna)
          @if ($columna === null)
          <div class="equipo-escena">
            {{-- Mostrar u ocultar el equipamiento puesto (para todos). Solo si lleva algo que se vea en este personaje --}}
            @if (\App\Support\Equipamiento::visual($personaje, $gifPersonaje, true))
            @php $textoOjo = $personaje->ocultar_equipamiento ? 'Mostrar el equipamiento' : 'Ocultar el equipamiento'; @endphp
            <button type="button" wire:click="alternarEquipamientoVisible" wire:loading.attr="disabled" wire:target="alternarEquipamientoVisible" title="{{ $textoOjo }}" aria-label="{{ $textoOjo }}"
                    class="metal-boton absolute top-2 right-2 z-20 flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-b {{ $personaje->ocultar_equipamiento ? 'from-gray-600 to-gray-800 text-gray-300' : 'from-sky-500 to-sky-800 text-white' }}">
              <i class="fa-solid {{ $personaje->ocultar_equipamiento ? 'fa-eye-slash' : 'fa-eye' }}"></i>
            </button>
            @endif
            @if ($personaje->ciudadActual?->gif)
            <img src="{{ asset('storage/posts/' . $personaje->ciudadActual->gif) }}" alt="" class="absolute inset-0 h-full w-full object-cover object-bottom">
            @endif
            @if ($gifPersonaje)
            <x-con-aura :aura="$personaje->dibujoAura()" :gif="$gifPersonaje"><x-gif-personaje :jugador="$personaje" :gif="$gifPersonaje" :alt="$personaje->nombre"
                 class="relative z-10 block max-w-none {{ $personaje->orientacion_gif === 'derecha' ? 'scale-x-[-1]' : '' }}" /></x-con-aura>
            @endif
          </div>
          @else
          <div class="equipo-columna">
            @foreach ($columna as $lugar => $titulo)
            @php $puesto = $personaje->$lugar; @endphp
            <x-casilla-equipada :titulo="$titulo" :tipo="$lugar" :objeto="$puesto" :abrir="$lugar" :vacio="$lugar === 'joya' ? 'Se gana en la Torre' : null">
              <span class="casilla-extra text-gray-300">Nivel {{ $puesto?->nivel }}</span>
              <span class="casilla-forja">Forja +{{ (int) $puesto?->forja }}</span>
              <span class="casilla-poder">Poder +{{ $puesto ? number_format(\App\Support\PoderBatalla::total($puesto->stats), 0, ',', '.') : 0 }}</span>
            </x-casilla-equipada>
            @endforeach
            @if (isset($columna['joya']))
            <x-casilla-equipada titulo="Poción" tipo="pocion" :objeto="$pocionPuesta" carpeta="images/">
              <span class="casilla-poder">Usos {{ $statsPocion['usos_restantes'] ?? '?' }}/{{ $statsPocion['usos_totales'] ?? '?' }}</span>
            </x-casilla-equipada>
            <x-casilla-equipada titulo="Oro / Esmeraldas" tipo="recurso" :objeto="$pocionRecurso" carpeta="images/" vacio="Poción de oro o de esmeraldas">
              <span class="casilla-poder">Usos {{ $statsRecurso['usos_restantes'] ?? 1 }}/{{ $statsRecurso['usos_totales'] ?? 1 }}</span>
            </x-casilla-equipada>
            @endif
          </div>
          @endif
          @endforeach
        </div>

        {{-- Botín (App\Support\Botin): se equipa aparte del set --}}
        <div class="equipo-botin">
          @foreach (\App\Support\Botin::LUGARES as $lugar => $datosLugar)
          @php $puesto = $personaje->$lugar; $rarezaPuesto = \App\Support\Botin::RAREZAS[$puesto?->rareza ?? 'comun']; @endphp
          <x-casilla-equipada :titulo="$datosLugar['nombre']" :tipo="$lugar" :objeto="$puesto" :abrir="$lugar" :vacio="in_array($lugar, ['guantes', 'botas'], true) ? 'Solo de equipamientos' : 'Expediciones, cofres, Mazmorra y jefe'">
            <span class="casilla-forja">{{ $rarezaPuesto['nombre'] }} +{{ (int) $puesto?->forja }}</span>
            <span class="casilla-poder">Poder +{{ $puesto ? \App\Support\PoderBatalla::total($puesto->stats) : 0 }}</span>
          </x-casilla-equipada>
          @endforeach
        </div>
        {{-- Piezas del mismo equipamiento (App\Support\Equipamiento) --}}
        @foreach (\App\Support\Equipamiento::puestos($personaje) as $equipamiento)
        @php $proximo = collect(array_keys(\App\Support\Equipamiento::BONUS))->filter(fn ($n) => $n > $equipamiento['piezas'])->min(); @endphp
        <p class="mt-2 text-center text-xs text-gray-300">Equipamiento <b class="text-red-400">{{ $equipamiento['nombre'] }}</b> {{ $equipamiento['piezas'] }}/6
          @if ($equipamiento['porcentaje'])· <b class="text-yellow-300">+{{ $equipamiento['porcentaje'] }}%</b> (+{{ $equipamiento['poder'] }} de poder)@endif
          @if ($proximo)· con {{ $proximo }} piezas pasa a <b class="text-yellow-300">+{{ \App\Support\Equipamiento::BONUS[$proximo] }}%</b>@endif
        </p>
        @endforeach
      </div>

      {{-- Detalle de la poción tocada --}}
      @if ($pocionPuesta)
      <div x-show="detalle === 'pocion'" x-cloak class="metal-caja mt-3 rounded-lg p-3 text-center">
        <p class="font-bold">{{ $pocionPuesta->nombre }}</p>
        {{-- Mismo texto que la poción en el inventario (su descripción); las viejas decían "diamantes" --}}
        <p class="text-sm text-gray-200">{{ str_ireplace(['diamantes', 'diamante'], ['esmeraldas', 'esmeralda'], (string) $pocionPuesta->descripcion) }}</p>
        <div class="mt-2 flex justify-center gap-2">
          <button type="button" wire:click="desequiparPocion" class="boton-metal boton-rojo">Desequipar</button>
          <button type="button" wire:click="compartirEnChat({{ $pocionPuesta->id }})" wire:loading.attr="disabled" wire:target="compartirEnChat" class="boton-metal boton-azul"><i class="fa-solid fa-share-nodes"></i> Compartir</button>
        </div>
      </div>
      @endif
      @if ($pocionRecurso)
      <div x-show="detalle === 'recurso'" x-cloak class="metal-caja mt-3 rounded-lg p-3 text-center">
        <p class="font-bold">{{ $pocionRecurso->nombre }}</p>
        <p class="text-sm text-gray-200">{{ ($statsRecurso['afecta'] ?? '') === 'oro' ? 'Duplica el oro de la próxima victoria' : '+100 esmeraldas en la próxima victoria' }}</p>
        <button type="button" wire:click="desequiparPocionRecurso" class="boton-metal boton-rojo mt-2">Desequipar</button>
      </div>
      @endif

      {{-- Tipo de daño y poderes: solo iconos en una fila (el nombre aparece al pasar el mouse o al tocar) --}}
      <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
        <x-icono-tipo :tipo="$tipoFinal" tam="w-12 h-12" class="cursor-pointer" />
        @foreach ($postCombate?->poderes ?? [] as $poder)
          <x-icono-poder :poder="$poder" tam="w-12 h-12" class="cursor-pointer" />
        @endforeach
      </div>
      {{-- Bonus por llevar las 3 partes del mismo set; sube con la parte menos forjada --}}
      @if ($bonusSet && ($proximoBonus = collect(\App\Support\PoderBatalla::BONUS_SET)->filter(fn ($p, $desde) => $desde > $forjaSet)->keys()->min()))
      <p class="mt-2 text-center text-xs text-gray-300">Con las 3 partes en +{{ $proximoBonus }} el set pasa a <b class="text-yellow-300">+{{ \App\Support\PoderBatalla::BONUS_SET[$proximoBonus] }}%</b></p>
      @endif

      {{-- Formulario para editar la frase --}}
      <div class="mt-4 w-full text-center">
        {{-- Frase + foto del chat en una fila (la frase no ocupa todo el ancho) --}}
        <form wire:submit.prevent="actualizarFrase">
          <div class="flex flex-wrap items-center justify-center gap-2">
            <input type="text" wire:model.defer="nuevaFrase"
              class="campo-metal w-60 max-w-full"
              placeholder="Escribí una nueva frase..." maxlength="100">
            <button type="submit"
              class="boton-metal boton-violeta">
              Guardar frase
            </button>
            {{-- Imagen que se ve en el chat: la de tu set (por defecto) o una subida --}}
            <button type="button" wire:click="abrirModalFotoChat"
              class="boton-metal boton-azul !py-[3px] !pl-1.5">
              <img src="{{ asset('storage/' . $personaje->fotoChat()) }}" alt="" class="w-6 h-6 rounded-full object-cover border border-white/40">
              Subir imagen
            </button>
          </div>
        </form>
      </div>

      @if ($modalFotoChatAbierto)
      @php $usaImagenSubida = $personaje->foto_chat_post_id === 0 && $personaje->foto_chat_propia; @endphp
      <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2" wire:click="cerrarModalFotoChat">
        <div class="panel-metal w-full max-w-xs p-5 text-white" wire:click.stop>
          <button wire:click="cerrarModalFotoChat"
                  class="metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800">&times;</button>

          <h3 class="text-lg font-bold text-center text-yellow-400 mb-1 [text-shadow:0_2px_0_#000]">Imagen del chat</h3>
          <p class="text-xs text-center text-gray-400 mb-4">La que ven los demás en tus mensajes.</p>
          @error('fotoChatSubida') <p class="mb-3 text-center text-sm text-red-400">{{ $message }}</p> @enderror

          <div class="grid grid-cols-2 gap-3">
            {{-- Por defecto: la foto de tu set --}}
            <button wire:click="elegirFotoChat(null)"
                    class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition hover:brightness-125
                           {{ ! $usaImagenSubida ? 'border-yellow-400 bg-yellow-500/10' : 'border-black bg-black/30' }}">
              <img src="{{ asset('storage/' . ($personaje->postDeCombate()?->imagen ?? $personaje->imagen)) }}" alt="" class="w-16 h-16 rounded-full object-cover">
              <span class="text-xs font-semibold leading-tight text-center">Por defecto<br><span class="font-normal text-gray-400">(tu set)</span></span>
            </button>

            {{-- Subir una imagen (se recorta cuadrada); si ya está usando una, se ve acá --}}
            <label class="flex flex-col items-center gap-1.5 p-3 rounded-lg border cursor-pointer transition hover:brightness-125
                          {{ $usaImagenSubida ? 'border-yellow-400 bg-yellow-500/10' : 'border-dashed border-indigo-400 bg-indigo-500/10' }}">
              <div class="w-16 h-16 rounded-full flex items-center justify-center overflow-hidden bg-black/40 border border-indigo-400">
                <span wire:loading wire:target="fotoChatSubida" class="text-[10px] text-indigo-200">Subiendo…</span>
                <span wire:loading.remove wire:target="fotoChatSubida" class="contents">
                  @if ($usaImagenSubida)
                    <img src="{{ asset('storage/' . $personaje->foto_chat_propia) }}" alt="" class="w-full h-full object-cover">
                  @else
                    <span class="text-2xl">📷</span>
                  @endif
                </span>
              </div>
              <span class="text-xs font-semibold leading-tight text-center">Subir imagen<br><span class="font-normal text-gray-400">{{ $usaImagenSubida ? '(cambiar)' : '(JPG, PNG, GIF)' }}</span></span>
              <input type="file" wire:model="fotoChatSubida" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden">
            </label>
          </div>
        </div>
      </div>
      @endif

    </div>


@if (session('mensaje'))
<div class="fixed top-4 right-4 z-[100] max-w-xs w-full"
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 3000)"
    x-show="show"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-x-8"
    x-transition:enter-end="opacity-100 translate-x-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-x-0"
    x-transition:leave-end="opacity-0 translate-x-8">

    <div
        class="relative px-4 py-3 rounded-lg shadow-2xl text-white w-full border-l-4
            {{ session('error') ? 'bg-red-600 border-red-300' : 'bg-green-600 border-green-300' }}">

        <div class="flex items-center gap-3 pr-5">
            <i class="fas {{ session('error') ? 'fa-times-circle' : 'fa-check-circle' }} text-xl"></i>
            <p class="text-sm font-semibold">{{ session('mensaje') }}</p>
        </div>

        <button @click="show = false"
            class="absolute top-1.5 right-2 text-white/70 hover:text-white transition text-sm">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>
@endif


<style>
@keyframes shake {
    0% { transform: translateX(0); }
    25% { transform: translateX(-6px); }
    50% { transform: translateX(6px); }
    75% { transform: translateX(-4px); }
    100% { transform: translateX(0); }
}
.animate-shake {
    animation: shake 0.4s ease-in-out;
}
</style>

    {{-- Oro del banco, lo que lleva encima y gemas --}}
    <div
      class="panel-metal mt-8 p-3 text-white text-center max-w-lg mx-auto">
      <p class="panel-placa !-mt-6 !mb-3">Oro y gemas</p>

     <p wire:click="abrirModalGuardarOro"
   class="flex items-center justify-center gap-1 font-semibold text-yellow-400 mb-3 cursor-pointer hover:underline select-none"
   title="Click para guardar tu oro actual en el oro guardado">
   <img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="w-5 h-5 inline-block" />
   Oro en el Banco:
   <strong>{{ number_format($oroGuardado, 0, ',', '.') }}</strong>
</p>

      {{-- Lo que lleva encima: oro, esmeraldas y las gemas de la Herrería --}}
      <div class="max-w-xs mx-auto mb-3 space-y-1">
        <div class="grid grid-cols-2 gap-1 font-mono text-sm">
          <div class="metal-etiqueta flex items-center justify-center gap-1.5 px-1 py-1 rounded-md bg-[#07090d]"><img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="h-3.5"><span class="text-yellow-400 font-semibold">{{ number_format($personaje->oro, 0, ',', '.') }}</span></div>
          <div class="metal-etiqueta flex items-center justify-center gap-1.5 px-1 py-1 rounded-md bg-[#07090d]"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4"><span class="num-esmeralda">{{ number_format($personaje->diamante, 0, ',', '.') }}</span></div>
        </div>
        <x-gemas-personaje :personaje="$personaje" />
      </div>
    </div>

    @php
    $objetosVisibles = $objetosGuardados ?? collect();

    // Las pociones también ocupan un lugar en el inventario (salvo la que está equipada)
    $pocionesEnInventario = collect($pociones ?? [])
        ->filter(fn($p) => (! $objetoEquipado || $objetoEquipado->id !== $p->id) && (int) $p->id !== (int) $personaje->pocion_recurso_id);

    $cantidadGuardados = $objetosVisibles->count() + $pocionesEnInventario->count();
    // Lugares: 100 + los comprados (hasta 200)
    $totalSlots = $personaje->capacidadInventario();
    $espaciosDisponibles = max($totalSlots - $cantidadGuardados, 0);
    $grupos = $objetosVisibles->groupBy('origen_post_id');
    $precioSlots = $personaje->precioProximosSlots();
    $sumaSlots = min(\App\Models\Personaje::SLOTS_POR_COMPRA, \App\Models\Personaje::SLOTS_MAX - $totalSlots);
    @endphp

    <div class="panel-metal marco-neutro mt-8 mx-1 xl:mx-auto max-w-7xl p-3 sm:p-5"
         x-data="{ comprarLugares: false }">

      <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
        <h3 class="text-lg font-extrabold uppercase tracking-wide text-yellow-400 [text-shadow:1px_1px_0_#000]">
          📦 Inventario ({{ $cantidadGuardados }}/{{ $totalSlots }})
        </h3>
        {{-- Comprar 3 lugares más --}}
        @if ($precioSlots !== null)
          <button type="button" x-on:click="comprarLugares = true"
            class="boton-metal boton-oro">
            ➕ {{ $sumaSlots }} lugares ·
            <img src="{{ asset('images/oro.png?v=3') }}" alt="" class="h-4">{{ number_format($precioSlots, 0, ',', '.') }}
          </button>
        @else
          <span class="text-xs font-bold text-emerald-300">Máximo de lugares ({{ \App\Models\Personaje::SLOTS_MAX }})</span>
        @endif
      </div>

      <p class="text-xs sm:text-sm mb-3 {{ $espaciosDisponibles > 0 ? 'text-green-400' : 'text-red-400' }}">
        Espacios disponibles: <strong>{{ $espaciosDisponibles }}</strong>
        @if ($espaciosDisponibles === 0) · ¡Inventario lleno! Los objetos que caigan se pierden. @endif
      </p>

      {{-- Aviso antes de comprar lugares --}}
      @if ($precioSlots !== null)
        <div x-show="comprarLugares" x-cloak x-transition.opacity x-on:click.self="comprarLugares = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 px-3">
          <div class="panel-metal w-full max-w-xs p-4 text-center text-white">
            <h3 class="text-lg font-extrabold text-yellow-300 [text-shadow:0_2px_0_#000]">¿Comprar {{ $sumaSlots }} lugares?</h3>
            <p class="mt-1 text-sm text-gray-300">
              Pasás de {{ $totalSlots }} a <b class="text-white">{{ $totalSlots + $sumaSlots }}</b> lugares por
              <b class="text-yellow-400">{{ number_format($precioSlots, 0, ',', '.') }} de oro</b>.
            </p>
            <p class="mt-1 text-[11px] text-gray-400">Cada compra cuesta {{ number_format(\App\Models\Personaje::SLOTS_PRECIO_AUMENTO, 0, ',', '.') }} de oro más. Máximo {{ \App\Models\Personaje::SLOTS_MAX }} lugares.</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
              <button type="button" wire:click="comprarSlots" x-on:click="comprarLugares = false" wire:loading.attr="disabled"
                      class="boton-metal boton-verde">Comprar</button>
              <button type="button" x-on:click="comprarLugares = false"
                      class="boton-metal boton-rojo">Cancelar</button>
            </div>
          </div>
        </div>
      @endif

      @if($mensajeOroObtenido)
      <div class="mt-3 text-yellow-400 text-base font-semibold text-center animate-pulse" x-data
        x-init="setTimeout(() => $wire.set('mensajeOroObtenido', null), 1000)">
        {{ $mensajeOroObtenido }}
      </div>
      @endif

      <button wire:click="abrirModalTirarObjetosSeleccionados"
        class="boton-metal boton-rojo mt-2 mb-5 w-full max-w-xs"
        @if(count($objetosSeleccionadosParaTirar)===0) disabled @endif>
         Tirar objetos seleccionados ({{ count($objetosSeleccionadosParaTirar) }})
      </button>

      {{-- Admin: marcar / desmarcar todo para tirarlo de una (lo equipado y lo que está en venta no se marca) --}}
      @if (auth()->user()?->isAdmin())
      <div class="-mt-2 mb-4 w-full max-w-xs grid grid-cols-2 gap-2">
        <button type="button" wire:click="seleccionarTodoParaTirar" wire:loading.attr="disabled"
          class="boton-metal boton-azul">
          Seleccionar todo
        </button>
        <button type="button" wire:click="deseleccionarTodoParaTirar" wire:loading.attr="disabled"
          class="boton-metal">
          Deseleccionar
        </button>
      </div>
      @endif

{{-- <script>
    window.addEventListener('mensaje', event => {
     
    });
</script> --}}



{{-- Las pociones se muestran más abajo, dentro de la grilla de slots --}}

@if ($modalEquiparPocionAbierto && $pocionSeleccionada)
  <div class="fixed inset-0 bg-black bg-opacity-70 flex justify-center overflow-y-auto z-50 p-2" wire:click.self="$set('modalEquiparPocionAbierto', false)">
    <div class="my-auto flex flex-col items-center w-full max-w-[220px]">

      {{-- CARD 1: info de la poción --}}
      <div class="panel-metal marco-pocion w-full p-3">

        {{-- Compartir en el chat (esquina de la tarjeta) --}}
          <button type="button" wire:click="compartirEnChat({{ $pocionSeleccionada->id }})" wire:loading.attr="disabled" wire:target="compartirEnChat"
            title="Compartir en el chat" aria-label="Compartir en el chat"
            class="metal-boton absolute -top-3 -left-3 z-20 w-9 h-9 flex items-center justify-center rounded-full text-white text-sm bg-gradient-to-b from-red-700 to-red-950 disabled:opacity-50">
            <i class="fa-solid fa-share-nodes"></i>
          </button>

        {{-- Cerrar modal --}}
        <button wire:click="$set('modalEquiparPocionAbierto', false)"
                class="absolute top-2 right-2 text-gray-400 hover:text-white transition"
                aria-label="Cerrar modal">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
               viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>

        <div class="flex flex-col items-center text-center">
          <p class="text-sm font-bold text-white mb-2 px-4 truncate max-w-full">{{ $pocionSeleccionada->nombre }}</p>

          <x-marco-parte marco vitrina tipo="pocion" class="w-24 h-24 mt-1 mb-4">
            <img src="{{ asset('images/' . $pocionSeleccionada->imagen) }}" alt="{{ $pocionSeleccionada->nombre }}">
          </x-marco-parte>

          <div class="w-full">

            <p class="text-[11px] text-pink-400">
              Usos: {{ $pocionSeleccionada->stats['usos_restantes'] ?? 'N/A' }} / {{ $pocionSeleccionada->stats['usos_totales'] ?? 'N/A' }}
            </p>

            <p class="text-gray-300 text-xs">{{ $pocionSeleccionada->descripcion }}</p>
          </div>
        </div>

        @if($pocionSeleccionada->precio_venta)
          <p class="text-red-500 font-semibold text-center text-xs mt-2">
            Esta poción está en venta y no puede ser equipada ni guardada en clan.
          </p>
        @endif

        @if($mensajeErrorEquiparPocion)
          <p class="text-red-500 font-semibold text-center text-xs mt-2">{{ $mensajeErrorEquiparPocion }}</p>
        @endif
      </div>

      {{-- CARD 2: menú de acciones (separado) --}}
      <div class="flex flex-col gap-2 w-[88%] mt-4">

        @if(!$pocionSeleccionada->precio_venta)
          <button type="button" wire:click="equiparPocion"
                  class="boton-metal boton-verde w-full">
             Equipar
          </button>

          <button type="button" wire:click="guardarEnClan({{ $pocionSeleccionada->id }})"
                  class="boton-metal w-full">
             Guardar en Clan
          </button>
        @endif

        @if($pocionSeleccionada->precio_venta)
          <div class="space-y-1">
            <label for="nuevoPrecioPocion" class="text-yellow-400 text-center font-semibold text-[10px] block">Modificar Precio:</label>
            <input id="nuevoPrecioPocion" type="number" min="1" step="1" wire:model.defer="nuevoPrecioVenta"
                   placeholder="Nuevo precio"
                   class="campo-metal w-full text-center" />
          </div>
          <button type="button" wire:click="actualizarPrecioVentaPocion({{ $pocionSeleccionada->id }})"
                  class="boton-metal w-full">
             Actualizar
          </button>

          <button type="button" wire:click="cancelarVentaPocion({{ $pocionSeleccionada->id }})"
                  class="boton-metal w-full">
             Quitar venta
          </button>
        @else
          <div class="space-y-1">
            <input type="number" min="1" step="1" wire:model="precioVentaPocion" placeholder="Precio de venta"
                   class="campo-metal w-full text-center" />
            <p class="text-gray-300 text-[10px] text-center">Precio actual: {{ $precioVentaPocion }}</p>
          </div>
          <button type="button" wire:click="venderPocion"
                  class="boton-metal w-full boton-oro">
                  Vender
          </button>
        @endif

        @if(!$pocionSeleccionada->precio_venta)
          <button type="button" wire:click="eliminarPocion"
                  class="boton-metal boton-rojo w-full">
           Tirar poción
          </button>
        @endif
      </div>
    </div>
  </div>
@endif






      {{-- Pociones + espacios vacíos (slots del inventario).
           Celular: casilleros de a 5 por fila, a todo el ancho; en pantallas grandes, de 84 px, con el nombre abajo --}}
      <div class="grid grid-cols-5 gap-x-3 gap-y-4 sm:grid-cols-[repeat(auto-fill,84px)] sm:justify-center sm:gap-x-5 sm:gap-y-5">

        {{-- Partes ocupando slots --}}
        @php
        $abreviaturasSlot = ['fuerza' => 'FUE', 'ataque' => 'ATA', 'velocidad' => 'VEL', 'resistencia' => 'RES', 'defensa' => 'DEF', 'energia' => 'ENE'];
        @endphp
        @foreach($objetosVisibles->where('tipo', '!=', 'pocion') as $objeto)
          @php
          $tipoPost = $objeto->post->tipo ?? 'desconocido';
          $colorClase = match(strtolower($tipoPost)) {
            'fisico' => 'text-red-500',
            'elemental' => 'text-blue-500',
            'hibrido' => 'text-purple-500',
            default => 'text-gray-400',
          };
          // Mismo color que la ranura de cada parte (Equipo índigo, Entrenamiento verde, Accesorio rosa)
          [$bordeParte, $textoParte] = match($objeto->tipo) {
            'equipo' => ['border-indigo-500', 'text-indigo-400'],
            'entrenamiento' => ['border-yellow-400', 'text-yellow-300'],
            'accesorio' => ['border-pink-500', 'text-pink-400'],
            'joya' => ['border-orange-500', 'text-orange-300'],
            default => ['border-black', \App\Support\Botin::RAREZAS[$objeto->rareza]['texto'] ?? $colorClase],
          };
          $statsSlot = is_array($objeto->stats) ? collect($objeto->stats)->filter(fn($v) => $v > 0) : collect();
          $tooltipStats = $statsSlot->map(fn($v, $s) => ($abreviaturasSlot[strtolower($s)] ?? strtoupper(substr($s, 0, 3))) . ' +' . $v)->implode(', ');
          @endphp
          <div class="relative w-full select-none cursor-pointer hover:brightness-125"
               wire:key="slot-objeto-{{ $objeto->id }}"
               title="{{ $objeto->nombre }} — {{ $objeto->etiqueta() }}{{ $tooltipStats ? ' — ' . $tooltipStats : '' }}">

            <input type="checkbox"
                   value="{{ $objeto->id }}"
                   wire:model="objetosSeleccionadosParaTirar"
                   wire:key="checkbox-{{ $objeto->id }}"
                   wire:change="$refresh"
                   @if($objeto->precio_venta) disabled @endif
                   class="absolute -top-1 -right-1 w-4 h-4 z-10 text-indigo-600 bg-gray-700 border-gray-300 rounded focus:ring-indigo-500
                   @if($objeto->precio_venta) cursor-not-allowed @endif"
                   @if($objeto->precio_venta) title="No se puede tirar un objeto en venta" @endif
            />

            @if($objeto->precio_venta)
              <div class="absolute top-[38%] inset-x-0 z-10 bg-yellow-500 border-y border-black text-black text-center text-[9px] font-extrabold uppercase pointer-events-none">
                En venta
              </div>
            @endif

            <div class="@if($objeto->precio_venta) opacity-60 @endif"
                 wire:click="mostrarOpciones({{ $objeto->id }})">
              <x-marco-parte marco :tipo="$objeto->tipo" :forja="$objeto->forja" :rareza="$objeto->rareza" :nivel="$objeto->nivel" class="w-full aspect-square">
            <img src="{{ asset('storage/posts/' . $objeto->imagen) }}" alt="{{ $objeto->nombre }}"
                  class="w-full h-full object-cover rounded-full sm:rounded" />
            </x-marco-parte>

              <p class="hidden sm:block mt-2 text-white text-[10px] font-semibold truncate text-center">{{ $objeto->nombre }}</p>
              <p class="mt-1.5 sm:mt-0 text-[10px] leading-tight text-center font-bold text-yellow-300">
                <span class="hidden sm:inline text-[9px] uppercase {{ $textoParte }}">{{ $objeto->tipo === 'entrenamiento' && $objeto->forja > 0 ? 'Entren.' : $objeto->tipo }}</span>
                {{ $objeto->forja > 0 ? '+' . $objeto->forja : '' }}
              </p>
            </div>
          </div>
        @endforeach

        {{-- Pociones ocupando slots --}}
        @foreach($pocionesEnInventario as $pocion)
          <div class="relative w-full select-none cursor-pointer hover:brightness-125"
               wire:key="slot-pocion-{{ $pocion->id }}"
               title="{{ $pocion->nombre }} — {{ $pocion->descripcion }}">

            <input type="checkbox"
                   value="{{ $pocion->id }}"
                   wire:model="objetosSeleccionadosParaTirar"
                   wire:key="checkbox-{{ $pocion->id }}"
                   wire:change="$refresh"
                   @if($pocion->precio_venta) disabled @endif
                   class="absolute -top-1 -right-1 w-4 h-4 z-10 text-indigo-600 bg-gray-700 border-gray-300 rounded focus:ring-indigo-500
                   @if($pocion->precio_venta) cursor-not-allowed @endif"
                   @if($pocion->precio_venta) title="No se puede tirar una poción en venta" @endif
            />

            @if($pocion->precio_venta)
              <div class="absolute top-[38%] inset-x-0 z-10 bg-yellow-500 border-y border-black text-black text-center text-[9px] font-extrabold uppercase pointer-events-none">
                En venta
              </div>
            @endif

            <div class="@if($pocion->precio_venta) opacity-60 @endif"
                 wire:click="abrirModalEquiparPocion({{ $pocion->id }})">
              <x-marco-parte marco tipo="pocion" class="w-full aspect-square">
                <img src="{{ asset('images/' . $pocion->imagen) }}" alt="{{ $pocion->nombre }}" loading="lazy">
              </x-marco-parte>

              <p class="hidden sm:block mt-2 text-white text-[10px] font-semibold truncate text-center">{{ $pocion->nombre }}</p>
              <p class="mt-1.5 sm:mt-0 text-[10px] leading-tight text-center font-bold text-teal-300">{{ $this->obtenerStat($pocion, 'usos_restantes') }}/{{ $this->obtenerStat($pocion, 'usos_totales') }}</p>
            </div>
          </div>
        @endforeach

        {{-- Espacios vacíos --}}
        @for($i = 0; $i < $espaciosDisponibles; $i++)
          <div class="ranura-vacia">+</div>
        @endfor
      </div>

    {{-- Admin: agregarse partes de cualquier set para probarlas --}}
    @if (auth()->user()?->isAdmin())
    <div class="mt-4 max-w-xs mx-auto">
      <button wire:click="guardarObjetoEjemplo"
        class="boton-metal boton-azul w-full">
        Guardar nuevo objeto
      </button>
    </div>

    @if ($modalAgregarParteAbierto)
    @php $setElegido = $parteSetId ? $setsAdmin->firstWhere('id', (int) $parteSetId) : null; @endphp
    <div class="fixed inset-0 bg-black/80 flex items-center justify-center z-50 px-2" wire:click="cerrarModalAgregarParte">
      <div class="panel-metal w-full max-w-sm p-5 text-white" wire:click.stop>
        <button wire:click="cerrarModalAgregarParte"
                class="metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-md text-white font-bold bg-gradient-to-b from-red-500 to-red-800">&times;</button>

        <h3 class="text-lg font-bold text-center text-yellow-400 mb-1 [text-shadow:0_2px_0_#000]">Agregar partes (admin)</h3>
        <p class="text-xs text-center text-gray-400 mb-4">Para probar sets: se agregan a tu inventario como si te hubieran caído.</p>

        <label class="block text-sm font-semibold mb-1">Set</label>
        <select wire:model.live="parteSetId"
                class="metal-campo w-full p-2 mb-3 rounded-lg text-white text-sm">
          <option value="">Elegí un set…</option>
          @php
            $esEspecialAdmin = fn ($s) => in_array((int) $s->es_enemigo, [\App\Models\Post::ENEMIGO_ESPECIAL, \App\Models\Post::RIVAL_MISION], true);
          @endphp
          @foreach ($setsAdmin->reject($esEspecialAdmin)->groupBy('nivel') as $nivelSet => $setsDelNivel)
            <optgroup label="Nivel {{ $nivelSet }}">
              @foreach ($setsDelNivel as $setOpcion)
                <option value="{{ $setOpcion->id }}">{{ $setOpcion->titulo }}</option>
              @endforeach
            </optgroup>
          @endforeach
          {{-- Personajes especiales: rivales de misión y enemigo de bienvenida --}}
          <optgroup label="★ Personajes especiales">
            @foreach ($setsAdmin->filter($esEspecialAdmin) as $setOpcion)
              <option value="{{ $setOpcion->id }}">{{ $setOpcion->titulo }} (Nv {{ $setOpcion->nivel }}{{ $setOpcion->es_enemigo == \App\Models\Post::ENEMIGO_ESPECIAL ? ', bienvenida' : ', misión' }})</option>
            @endforeach
          </optgroup>
        </select>

        @if ($setElegido)
        <div class="metal-caja flex items-center gap-3 mb-3 p-2 rounded-lg">
          <img src="{{ asset('storage/' . $setElegido->imagen) }}" alt="" class="w-12 h-12 rounded-md object-cover border border-black">
          <div class="text-sm">
            <p class="font-bold">{{ $setElegido->titulo }}</p>
            <p class="text-xs text-gray-300 flex items-center gap-1">Nivel {{ $setElegido->nivel }} · <x-icono-tipo :tipo="$setElegido->tipo" tam="w-4 h-4" :con-nombre="true" /></p>
          </div>
        </div>
        @endif

        <label class="block text-sm font-semibold mb-1">Parte</label>
        <div class="grid grid-cols-2 gap-2 mb-3 text-sm">
          @foreach (['completo' => 'Set completo (3)', 'equipo' => 'Equipo', 'entrenamiento' => 'Entrenamiento', 'accesorio' => 'Accesorio'] as $valorParte => $nombreParte)
          <label class="flex items-center gap-2 p-2 rounded-lg border border-black cursor-pointer {{ $parteTipo === $valorParte ? 'bg-indigo-700' : 'bg-black/40 hover:bg-black/60' }}">
            <input type="radio" wire:model.live="parteTipo" value="{{ $valorParte }}" class="text-indigo-500">
            {{ $nombreParte }}
          </label>
          @endforeach
        </div>

        <label class="flex items-start gap-2 mb-4 text-sm cursor-pointer">
          <input type="checkbox" wire:model="parteSinRequisitos" class="mt-0.5 rounded text-indigo-500">
          <span>Para probar: <b>sin nivel ni requisitos</b> <span class="block text-xs text-gray-400">Así la podés equipar con cualquier personaje.</span></span>
        </label>

        <button wire:click="agregarParteAdmin" @disabled(! $parteSetId)
                class="boton-metal boton-verde w-full">
          Agregar al inventario
        </button>

        <p class="mt-4 mb-2 border-t border-white/10 pt-3 text-center text-xs text-gray-400">O las 6 piezas de un equipamiento, del nivel que podés usar:</p>
        @foreach (\App\Support\Equipamiento::TODOS as $clave => $equipamiento)
        <button wire:click="agregarEquipamientoAdmin('{{ $clave }}')" wire:loading.attr="disabled" class="boton-metal boton-rojo w-full">Equipamiento {{ $equipamiento['nombre'] }}</button>
        @endforeach
      </div>
    </div>
    @endif
    @endif


    {{-- Modal objeto seleccionado --}}
    @if ($objetoSeleccionado)
    {{-- overflow-y-auto + my-auto: centrado si entra; si es más alto que la pantalla (celular) se puede bajar, en vez de quedar cortado arriba --}}
    <div class="fixed inset-0 bg-black bg-opacity-70 flex justify-center overflow-y-auto z-50 p-3" wire:click.self="cerrarModal">
      <div class="my-auto flex flex-col items-center w-full max-w-[220px] text-white">

        {{-- CARD 1: info del objeto --}}
        <div class="panel-metal marco-{{ $objetoSeleccionado->tipo }} {{ $objetoSeleccionado->rareza ? 'rareza-' . $objetoSeleccionado->rareza : '' }} {{ $objetoSeleccionado->brillo() }} p-3 w-full">
          <button wire:click="cerrarModal"
            class="absolute top-1 right-2 text-gray-400 hover:text-white text-2xl leading-none transition">&times;</button>
          {{-- Compartir en el chat (esquina de la tarjeta) --}}
          <button type="button" wire:click="compartirEnChat({{ $objetoSeleccionado->id }})" wire:loading.attr="disabled" wire:target="compartirEnChat"
            title="Compartir en el chat" aria-label="Compartir en el chat"
            class="metal-boton absolute -top-3 -left-3 z-20 w-9 h-9 flex items-center justify-center rounded-full text-white text-sm bg-gradient-to-b from-red-700 to-red-950 disabled:opacity-50">
            <i class="fa-solid fa-share-nodes"></i>
          </button>

          <div class="flex flex-col items-center text-center">
          <p class="text-sm font-bold text-white mb-0.5 px-4 truncate max-w-full">{{ $objetoSeleccionado->nombre }}</p>
          {{-- Qué es (Equipo, Entrenamiento, Accesorio, Joya...) con el color de su lugar, y la imagen con ese borde --}}
          @php
            [$bordeSel, $textoSel] = ['equipo' => ['border-indigo-500', 'text-indigo-300'], 'entrenamiento' => ['border-yellow-400', 'text-yellow-300'], 'accesorio' => ['border-pink-500', 'text-pink-300'], 'joya' => ['border-orange-500', 'text-orange-300'], 'cofre' => ['border-yellow-600', 'text-yellow-300']][$objetoSeleccionado->tipo] ?? ['border-gray-700', \App\Support\Botin::RAREZAS[$objetoSeleccionado->rareza]['texto'] ?? 'text-gray-300'];
          @endphp
          <p class="text-[11px] font-bold uppercase mb-2 {{ $textoSel }}">{{ $objetoSeleccionado->etiqueta() }}</p>

          <x-marco-parte marco vitrina :tipo="$objetoSeleccionado->tipo" :forja="$objetoSeleccionado->forja" :rareza="$objetoSeleccionado->rareza" :nivel="$objetoSeleccionado->nivel" class="w-24 h-24 mt-1 mb-4">
            <img src="{{ asset('storage/posts/' . $objetoSeleccionado->imagen) }}" alt="{{ $objetoSeleccionado->nombre }}"
            class="w-20 h-20 {{ in_array($objetoSeleccionado->tipo, ['equipo', 'entrenamiento', 'accesorio'], true) ? 'object-cover' : 'object-contain' }} rounded-lg bg-black/50 border-2 {{ $bordeSel }} shadow-[inset_0_0_0_1px_rgba(0,0,0,0.6),0_3px_0_#000]" />
            </x-marco-parte>

          <div class="w-full">

          @php
          $tipoPost = match ($objetoSeleccionado->tipo) { 'joya' => 'Joya', 'cofre' => 'Cofre', default => $objetoSeleccionado->post->tipo ?? ($objetoSeleccionado->rareza ? '' : 'desconocido') };
          $colorClase = match(strtolower($tipoPost)) {
          'fisico' => 'text-red-500',
          'elemental' => 'text-blue-500',
          'hibrido' => 'text-purple-500',
          default => 'text-gray-400',
          };
          @endphp

          {{-- Partes: el icono del tipo de daño del set (el nombre aparece al tocarlo). Joyas y cofres: el texto --}}
          <p class="text-xs font-semibold {{ $colorClase }} mb-1 flex justify-center">
            @if (in_array(strtolower($tipoPost), ['fisico', 'elemental', 'hibrido'], true))
              <x-icono-tipo :tipo="$tipoPost" tam="w-8 h-8" />
            @else
              {{ ucfirst($tipoPost) }}
            @endif
          </p>

          @php
          $statsModal = [];
          if (is_string($objetoSeleccionado->stats)) {
          $statsModal = json_decode($objetoSeleccionado->stats, true) ?: [];
          } elseif (is_array($objetoSeleccionado->stats)) {
          $statsModal = $objetoSeleccionado->stats;
          }
          @endphp

          <x-forja-parte :objeto="$objetoSeleccionado" class="mb-2" />

          @if ($objetoSeleccionado->tipo === 'cofre')
          <p class="text-amber-200 text-xs">{{ $objetoSeleccionado->descripcion }}</p>
          @else
          <p class="panel-dato mx-auto w-fit">Poder +{{ \App\Support\PoderBatalla::total($statsModal) }}</p>
          @if ($equipamientoModal = \App\Support\Equipamiento::TODOS[$objetoSeleccionado->equipamiento ?? ''] ?? null)
          <p class="mt-1 text-center text-xs font-bold text-red-400">Equipamiento {{ $equipamientoModal['nombre'] }}</p>
          @endif
          @endif

          {{-- Requisito para equipar: el nivel (verde si cumple, rojo si no) --}}
          @if (in_array($objetoSeleccionado->tipo, \App\Models\Personaje::LUGARES_EQUIPO, true))
          <div class="mt-2 pt-2 border-t border-white/10 text-xs">
            <p class="text-gray-400 font-semibold mb-1 text-center">Requiere:</p>
            <div class="flex flex-wrap justify-center gap-1.5">
              <span class="px-1.5 py-0.5 rounded border border-black font-bold {{ $personaje->nivel >= ($objetoSeleccionado->nivel ?? 1) ? 'text-green-400' : 'text-red-400' }} bg-black/40">
                Nivel {{ $objetoSeleccionado->nivel ?? 1 }}
              </span>
            </div>
          </div>
          @endif
          </div>
          </div>

          @if($objetoSeleccionado->precio_venta)
          <p class="text-red-500 font-semibold text-center text-xs mt-2">
            Este objeto está en venta y no puede ser equipado.
          </p>
          @endif

          @if ($mensajeErrorEquipar)
          <p class="text-red-500 font-semibold text-center text-xs mt-2">{{ $mensajeErrorEquipar }}</p>
          @endif
        </div>

        {{-- CARD 2: menú de acciones (separado) --}}
        <div class="flex flex-col gap-2 w-[88%] mt-4">

          @if(!$objetoSeleccionado->precio_venta && $objetoSeleccionado->tipo === 'cofre')
          <button wire:click="abrirCofre({{ $objetoSeleccionado->id }})" wire:loading.attr="disabled"
            class="boton-metal w-full boton-oro">
             @php $costoCofre = \App\Support\RecompensasTorre::costoCofre($objetoSeleccionado); @endphp
             🎁 Abrir cofre ({{ $costoCofre > 0 ? number_format($costoCofre, 0, ',', '.') . ' oro' : 'gratis' }})
          </button>
          @endif

          @if(!$objetoSeleccionado->precio_venta && $objetoSeleccionado->tipo !== 'cofre')
          <button wire:click="equiparObjeto({{ $objetoSeleccionado->id }})"
            class="boton-metal boton-verde w-full">
             Equipar
          </button>

          <button wire:click="guardarEnClan({{ $objetoSeleccionado->id }})"
            class="boton-metal w-full">
             Guardar en Clan
          </button>
          @endif

          @if($objetoSeleccionado->precio_venta)
          <div class="space-y-1">
            <label for="nuevoPrecio" class="text-yellow-400 text-center font-semibold text-[10px] block">Modificar Precio de Venta:</label>
            <input id="nuevoPrecio" type="number" min="1" step="1" wire:model.defer="nuevoPrecioVenta"
              placeholder="Nuevo precio" class="campo-metal w-full text-center" />
          </div>
          <button wire:click="actualizarPrecioVenta({{ $objetoSeleccionado->id }})"
            class="boton-metal w-full">
             Actualizar Precio
          </button>

          <button wire:click="quitarVentaObjeto({{ $objetoSeleccionado->id }})"
            class="boton-metal w-full">
             Quitar de la venta
          </button>
          @else
          <div class="space-y-1">
            <input type="number" min="1" step="1" wire:model="precioVenta" placeholder="Precio de venta"
              class="campo-metal w-full text-center" />
            <p class="text-gray-300 text-[10px] text-center">Precio actual: {{ $precioVenta }}</p>
          </div>
          <button wire:click="venderObjeto({{ $objetoSeleccionado->id }})"
            class="boton-metal w-full boton-oro">
             Vender
          </button>
          @endif

          @if(!$objetoSeleccionado->precio_venta)
          <button wire:click="tirarObjetoDesdeModal({{ $objetoSeleccionado->id }})"
            class="boton-metal boton-rojo w-full">
             Tirar
          </button>
          @endif
        </div>
      </div>
    </div>

    @endif
<style>
    @keyframes fadeInScale {
        0% {
            opacity: 0;
            transform: scale(0.8);
        }
        100% {
            opacity: 1;
            transform: scale(1);
        }
    }

    .animate-fade-in-scale {
        animation: fadeInScale 0.3s ease forwards;
    }
</style>

    {{-- Modal guardar oro --}}
    @if($modalGuardarOroAbierto)
    <div class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 p-3"
      wire:click.self="cerrarModalGuardarOro">
      <div class="panel-metal p-4 max-w-xs w-full text-white">
        <h3 class="text-xl font-bold mb-3 text-yellow-300 text-center">💰 Gestión de Oro</h3>

        <div class="mb-3 text-sm">
          <p class="mb-1">Oro actual: <span class="font-bold text-green-400">{{ number_format($personaje->oro, 0, ',',
              '.') }}</span></p>
          <input type="number" min="1" max="{{ $personaje->oro }}" wire:model="oroAGuardar"
            placeholder="Cantidad a guardar"
            class="campo-metal w-full" />
          <button wire:click="guardarOro"
            class="boton-metal boton-oro mt-2 w-full">Guardar
            Oro</button>
        </div>

        <div class="mb-3 border-t border-gray-600 pt-3 text-sm">
          <p class="mb-1">Oro guardado: <span class="font-bold text-yellow-500">{{
              number_format($personaje->oro_guardado, 0, ',', '.') }}</span></p>
          <input type="number" min="1" max="{{ $personaje->oro_guardado }}" wire:model="oroARetirar"
            placeholder="Cantidad a retirar" class="campo-metal w-full" />
          <button wire:click="retirarOro"
            class="boton-metal boton-verde mt-2 w-full">Retirar
            Oro</button>
        </div>

        <div class="flex justify-end mt-3">
          <button wire:click="cerrarModalGuardarOro"
            class="boton-metal">Cerrar</button>
        </div>
      </div>
    </div>
    @endif



    {{-- Modal tirar objeto --}}
    @if($modalTirarObjetosAbierto)
    <div class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 p-3" wire:click.self="cerrarModalTirarObjetos">
      <div class="panel-metal p-4 max-w-sm w-full text-white">
        <button wire:click="cerrarModalTirarObjetos" aria-label="Cerrar"
          class="metal-boton absolute top-2 right-2 w-7 h-7 flex items-center justify-center rounded-full bg-gradient-to-b from-red-600 to-red-900 text-white text-sm font-bold">&times;</button>

        <h3 class="text-lg font-bold mb-3 text-yellow-400 text-center [text-shadow:1px_1px_2px_rgba(0,0,0,0.9)]">
          ❌ Confirmar tirar
          @if($objetoParaTirarId)
          este objeto
          @else
          {{ count($objetosSeleccionadosParaTirar) }} objeto{{ count($objetosSeleccionadosParaTirar) > 1 ? 's' : '' }}
          @endif
        </h3>

        @if($objetoParaTirarId && $objetoSeleccionado)
        @php
        $statsModal = [];
        if (is_array($objetoSeleccionado->stats)) {
        $statsModal = $objetoSeleccionado->stats;
        } elseif (is_string($objetoSeleccionado->stats)) {
        $decoded = json_decode($objetoSeleccionado->stats, true);
        $statsModal = is_array($decoded) ? $decoded : [];
        }
        @endphp

        <div class="mb-3 text-center">
          <div class="mx-auto w-28 h-28 mt-2 mb-5">
            <x-marco-parte marco :tipo="$objetoSeleccionado->tipo" :forja="$objetoSeleccionado->forja" :rareza="$objetoSeleccionado->rareza" :nivel="$objetoSeleccionado->nivel" class="w-full h-full">
                <img src="{{ asset('storage/posts/' . $objetoSeleccionado->imagen) }}" alt="{{ $objetoSeleccionado->nombre }}"
              class="w-full h-full object-cover rounded" />
            </x-marco-parte>
          </div>

          <h4 class="text-lg font-semibold text-indigo-300 mb-2 truncate">{{ $objetoSeleccionado->nombre }}</h4>

          @if(!empty($statsModal))
          @foreach($statsModal as $stat => $valor)
          @if($valor > 0)
          <p class="text-green-400 text-xs uppercase">{{ $stat }} +{{ $valor }}</p>
          @endif
          @endforeach
          @else
          <p class="text-gray-400 italic text-xs">Sin stats</p>
          @endif

          <p class="text-gray-500 text-xs mt-1">Nivel {{ $objetoSeleccionado->nivel }}</p>
        </div>
        @else
        <p class="mb-3 text-gray-300 text-sm text-center">
          ¿Estás seguro que querés tirar estos {{ count($objetosSeleccionadosParaTirar) }} objeto{{
          count($objetosSeleccionadosParaTirar) > 1 ? 's' : '' }}?
          Esta acción no se puede deshacer.
        </p>
        @endif

        <div class="flex justify-center gap-3 mt-4">
          <button wire:click="cerrarModalTirarObjetos"
            class="boton-metal flex-1">Cancelar</button>
          <button wire:click="confirmarTirarObjeto" wire:loading.attr="disabled"
            class="boton-metal flex-1 boton-rojo">Tirar</button>
        </div>
      </div>
    </div>
    @endif


    {{-- Modal desequipar --}}
    @if($modalDesequiparAbierto && $objetoADesequipar)
    <div class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 p-3" wire:click.self="cerrarModalDesequipar">
      <div class="flex flex-col items-center w-full max-w-[290px] text-white">

      {{-- CARD 1: info del objeto --}}
      <div class="panel-metal marco-{{ $objetoADesequipar->tipo }} {{ $objetoADesequipar->rareza ? 'rareza-' . $objetoADesequipar->rareza : '' }} {{ $objetoADesequipar->brillo() }} p-4 w-full">
        <button wire:click="cerrarModalDesequipar"
          class="absolute top-2 right-2 text-gray-400 hover:text-white text-2xl leading-none">&times;</button>
        {{-- Compartir en el chat (esquina de la tarjeta) --}}
        <button type="button" wire:click="compartirEnChat({{ $objetoADesequipar->id }})" wire:loading.attr="disabled" wire:target="compartirEnChat"
          title="Compartir en el chat" aria-label="Compartir en el chat"
          class="metal-boton absolute -top-3 -left-3 z-20 w-9 h-9 flex items-center justify-center rounded-full text-white text-sm bg-gradient-to-b from-red-700 to-red-950 disabled:opacity-50">
          <i class="fa-solid fa-share-nodes"></i>
        </button>

        <p class="text-sm font-bold text-white text-center mb-3 px-4 truncate">{{ $objetoADesequipar->nombre }}</p>

        @php
          // Misma tarjeta que la de las partes guardadas: borde del color de la parte, tipo de daño, stats 3D y requisitos
          [$bordeDeseq, $textoDeseq] = ['equipo' => ['border-indigo-500', 'text-indigo-300'], 'entrenamiento' => ['border-yellow-400', 'text-yellow-300'], 'accesorio' => ['border-pink-500', 'text-pink-300'], 'joya' => ['border-orange-500', 'text-orange-300']][$objetoADesequipar->tipo] ?? ['border-gray-700', \App\Support\Botin::RAREZAS[$objetoADesequipar->rareza]['texto'] ?? 'text-gray-300'];
          $abreviaturas = ['fuerza' => 'FUE', 'ataque' => 'ATA', 'velocidad' => 'VEL', 'resistencia' => 'RES', 'defensa' => 'DEF', 'energia' => 'ENE'];
          $stats = is_array($objetoADesequipar->stats) ? $objetoADesequipar->stats : (json_decode($objetoADesequipar->stats, true) ?? []);
          $tipoDanioDeseq = $objetoADesequipar->post->tipo ?? null;
        @endphp

        <p class="text-[11px] font-bold uppercase text-center -mt-2 mb-2 {{ $textoDeseq }}">{{ $objetoADesequipar->etiqueta() }}</p>

        @if($objetoADesequipar->imagen)
        <x-marco-parte marco vitrina :tipo="$objetoADesequipar->tipo" :forja="$objetoADesequipar->forja" :rareza="$objetoADesequipar->rareza" :nivel="$objetoADesequipar->nivel" class="w-24 h-24 mx-auto mt-1 mb-4">
            <img src="{{ asset('storage/posts/' . $objetoADesequipar->imagen) }}" alt="{{ $objetoADesequipar->nombre }}"
          class="w-20 h-20 {{ $objetoADesequipar->tipo === 'joya' ? 'object-contain' : 'object-cover' }} rounded-lg bg-black/50 border-2 {{ $bordeDeseq }} shadow-[inset_0_0_0_1px_rgba(0,0,0,0.6),0_3px_0_#000]" />
            </x-marco-parte>
        @endif

        @if (in_array(strtolower((string) $tipoDanioDeseq), ['fisico', 'elemental', 'hibrido'], true))
        <div class="mb-2 flex justify-center"><x-icono-tipo :tipo="$tipoDanioDeseq" tam="w-8 h-8" /></div>
        @endif

        <x-forja-parte :objeto="$objetoADesequipar" class="mb-2" />
        <p class="panel-dato mx-auto w-fit">Poder +{{ \App\Support\PoderBatalla::total($stats) }}</p>

        {{-- Requisito: el nivel (verde si cumple, rojo si no) --}}
        <div class="mt-2 pt-2 border-t border-white/10 text-xs">
          <p class="text-gray-400 font-semibold mb-1 text-center">Requiere:</p>
          <div class="flex flex-wrap justify-center gap-1.5">
            <span class="px-1.5 py-0.5 rounded border border-black font-bold {{ $personaje->nivel >= ($objetoADesequipar->nivel ?? 1) ? 'text-green-400' : 'text-red-400' }} bg-black/40">Nivel {{ $objetoADesequipar->nivel ?? 1 }}</span>
          </div>
        </div>
      </div>

      {{-- CARD 2: menú de acciones (separado) --}}
      <div class="flex flex-col gap-2 w-[88%] mt-4">
        <button wire:click="confirmarDesequipar"
          class="boton-metal boton-rojo w-full">Desequipar</button>
        <button wire:click="cerrarModalDesequipar"
          class="boton-metal w-full">Cancelar</button>
      </div>
      </div>
    </div>
    @endif


  </div>
</div>