<div class="text-white">
 
  {{-- Clave fija: si cambia al equipar, se rehace toda la pantalla y en el celular salta para abajo --}}
  <div wire:key="inventario">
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
    {{-- Como en los MMO: el personaje con sus ranuras y, al lado si entra, la bolsa. Tocar un objeto abre su descripción (x-tarjeta-objeto) --}}
    <div class="inventario-dos">
    <div x-data="{ detalle: null, ver: $persist('luchador').as('inventario-ver') }" data-soltar="equipar" class="panel-metal {{ \App\Support\Herreria::brillo((int) $forjaSet) }} mt-5 mb-4 mx-1 xl:mx-auto max-w-6xl p-2 sm:p-4 text-white">
      <h2 class="panel-placa !-mt-6 sm:!-mt-8 !text-lg !px-6">Inventario</h2>

      {{-- Quién es y con cuánto pelea --}}
      <div class="mt-3 mb-3 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 sm:justify-between">
        <div class="min-w-0 text-center sm:text-left">
          <p class="truncate text-xl font-bold text-yellow-400 [text-shadow:0_2px_0_#000]">{{ $personaje->nombre }}
            <span class="text-sm font-semibold text-gray-400">{{ $clan->nombre ?? '(Sin clan)' }}</span></p>
          <p class="text-sm font-semibold">Nivel <span class="text-yellow-400">{{ $personaje->nivel }}</span> · {{ $nombrePostEquipado ?? $personaje->post->nombre ?? 'Ninguno' }}</p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2 text-xs text-gray-300">
          {{-- Tipo de daño y poderes: solo iconos (el nombre aparece al pasar el mouse o al tocar) --}}
          <x-icono-tipo :tipo="$tipoFinal" tam="w-10 h-10" class="cursor-pointer" />
          @foreach ($postCombate?->poderes ?? [] as $poder)
            <x-icono-poder :poder="$poder" tam="w-10 h-10" class="cursor-pointer" />
          @endforeach
          <p class="equipo-cifra">Poder de<br>Batalla <b class="text-orange-400">{{ number_format(\App\Support\PoderBatalla::total($personaje->statsDeCombate()), 0, ',', '.') }}</b></p>
          <p class="equipo-cifra">Set<br>completo <b class="{{ $bonusSet ? 'text-yellow-300' : 'text-gray-500' }}">{{ $bonusSet ? '+' . $bonusSet['porcentaje'] . '%' : 'No' }}</b></p>
        </div>
      </div>

      {{-- Las ranuras alrededor del personaje: 5 de cada lado y 4 abajo (.equipo-grilla en app.css) --}}
      @php
        $deDonde = array_fill_keys(['joya', 'joya2'], 'se gana en la Torre y en las Misiones') + ['guantes' => 'solo de equipamientos', 'botas' => 'solo de equipamientos']
          + array_fill_keys(['arma', 'casco', 'armadura', 'reliquia'], 'expediciones, cofres, Mazmorra y jefe');
      @endphp
      <div class="equipamiento">
        <div class="equipo-grilla">
          <div class="equipo-escena">
            {{-- Mostrar u ocultar todo el equipamiento puesto (para todos); cada pieza tiene su ojo abajo. Solo si lleva algo que se vea en este personaje --}}
            @php
              $conOjo = \App\Support\Equipamiento::dibujables($personaje, $gifPersonaje);
              $piezasOcultas = \App\Support\Equipamiento::ocultas($personaje);
              $todoOculto = ! array_diff($conOjo, $piezasOcultas);
            @endphp
            @if ($conOjo)
            @php $textoOjo = $todoOculto ? 'Mostrar todo el equipamiento' : 'Ocultar todo el equipamiento'; @endphp
            <button type="button" wire:click="alternarEquipamientoVisible" wire:loading.attr="disabled" wire:target="alternarEquipamientoVisible" title="{{ $textoOjo }}" aria-label="{{ $textoOjo }}"
                    class="metal-boton absolute top-2 right-2 z-20 flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-b {{ $todoOculto ? 'from-gray-600 to-gray-800 text-gray-300' : 'from-sky-500 to-sky-800 text-white' }}">
              <i class="fa-solid {{ $todoOculto ? 'fa-eye-slash' : 'fa-eye' }}"></i>
            </button>
            @endif
            @if ($personaje->ciudadActual?->gif)
            <img src="{{ asset('storage/posts/' . $personaje->ciudadActual->gif) }}" alt="" class="absolute inset-0 h-full w-full object-cover object-bottom">
            @endif
            {{-- Se elige a quién ver, y queda recordado en este navegador --}}
            @if ($caraPropia = $personaje->cara())
            <div class="absolute inset-x-0 top-2 z-20 flex justify-center gap-1">
              @foreach (['luchador' => 'Luchador', 'heroe' => 'Mi personaje'] as $quien => $texto)
              <button type="button" @click="ver = '{{ $quien }}'" :class="ver === '{{ $quien }}' ? 'from-yellow-300 to-yellow-600 text-black' : 'from-gray-600 to-gray-800 text-white'"
                      class="metal-boton rounded bg-gradient-to-b px-2 py-1 text-xs font-bold">{{ $texto }}</button>
              @endforeach
            </div>
            <x-heroe suelto :jugador="$personaje" x-show="ver === 'heroe'" x-cloak />
            {{-- El ojo de la skin: con ella no se ve la armadura --}}
            @if (isset(\App\Support\Cosmeticos::heroes()[$personaje->heroe ?? '']) && \App\Support\Muneco::hay())
            @php $sinSkin = $personaje->skin() === null; $textoOjo = $sinSkin ? 'Mostrar la skin' : 'Ocultar la skin y ver la armadura'; @endphp
            <button type="button" wire:click="alternarSkin" wire:loading.attr="disabled" wire:target="alternarSkin" x-show="ver === 'heroe'" x-cloak title="{{ $textoOjo }}" aria-label="{{ $textoOjo }}"
                    class="metal-boton absolute top-12 right-2 z-20 flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-b {{ $sinSkin ? 'from-gray-600 to-gray-800 text-gray-300' : 'from-sky-500 to-sky-800 text-white' }}">
              <i class="fa-solid {{ $sinSkin ? 'fa-eye-slash' : 'fa-eye' }}"></i>
            </button>
            @endif
            @endif
            @if ($gifPersonaje)
            <div class="contents" @if ($caraPropia) x-show="ver !== 'heroe'" @endif>
            <x-con-aura :aura="$personaje->dibujoAura()" :gif="$gifPersonaje"><x-gif-personaje :jugador="$personaje" :gif="$gifPersonaje" :alt="$personaje->nombre"
                 class="relative z-10 block max-w-none {{ $personaje->orientacion_gif === 'derecha' ? 'scale-x-[-1]' : '' }}" /></x-con-aura>
            </div>
            @endif
          </div>
          @foreach (\App\Support\Equipamiento::RANURAS as $lado => $lugares)
          <div class="equipo-columna {{ $lado }}">
          @foreach ($lugares as $lugar => $titulo)
          @php $puesto = $personaje->$lugar; @endphp
          <div class="relative grid min-w-0">
          <x-casilla-equipada :titulo="$titulo" :tipo="$lugar" :objeto="$puesto" :abrir="$lugar" :vacio="$deDonde[$lugar] ?? null" />
          @if (in_array($lugar, $conOjo, true))
          @php $piezaOculta = in_array($lugar, $piezasOcultas, true); $textoOjo = ($piezaOculta ? 'Mostrar ' : 'Ocultar ') . $puesto->nombre; @endphp
          <button type="button" wire:click="alternarEquipamientoVisible('{{ $lugar }}')" wire:loading.attr="disabled" wire:target="alternarEquipamientoVisible" title="{{ $textoOjo }}" aria-label="{{ $textoOjo }}"
                  class="metal-boton absolute top-1 right-1 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-b text-xs {{ $piezaOculta ? 'from-gray-600 to-gray-800 text-gray-300' : 'from-sky-500 to-sky-800 text-white' }}">
            <i class="fa-solid {{ $piezaOculta ? 'fa-eye-slash' : 'fa-eye' }}"></i>
          </button>
          @endif
          </div>
          @endforeach
          </div>
          @endforeach
          {{-- La mascota se ve volando al tocarla (x-tarjeta-objeto) --}}
          <div class="equipo-abajo">
            <x-casilla-equipada titulo="Poción" tipo="pocion" :objeto="$pocionPuesta" carpeta="images/" />
            <x-casilla-equipada titulo="Mascota" tipo="mascota" :objeto="$personaje->mascota" abrir="mascota" vacio="te acompaña y suma poder" />
            <x-casilla-equipada titulo="Reliquia" tipo="reliquia" :objeto="$personaje->reliquia" abrir="reliquia" :vacio="$deDonde['reliquia']" />
            <x-casilla-equipada titulo="Recurso" tipo="recurso" :objeto="$pocionRecurso" carpeta="images/" vacio="poción de oro o de esmeraldas" />
          </div>
        </div>
        {{-- Piezas del mismo equipamiento (App\Support\Equipamiento) --}}
        @foreach (\App\Support\Equipamiento::puestos($personaje) as $equipamiento)
        @php $proximo = collect(array_keys(\App\Support\Equipamiento::BONUS))->filter(fn ($n) => $n > $equipamiento['piezas'])->min(); @endphp
        <p class="mt-2 text-center text-xs text-gray-300">Equipamiento <b class="{{ $equipamiento['texto'] }}">{{ $equipamiento['nombre'] }}</b> {{ $equipamiento['piezas'] }}/6
          @if ($equipamiento['porcentaje'])· <b class="text-yellow-300">+{{ $equipamiento['porcentaje'] }}%</b> (+{{ $equipamiento['poder'] }} de poder)@endif
          @if ($proximo)· con {{ $proximo }} piezas pasa a <b class="text-yellow-300">+{{ \App\Support\Equipamiento::BONUS[$proximo] }}%</b>@endif
        </p>
        @endforeach
      </div>

      {{-- Descripción de la poción puesta que se tocó --}}
      @if ($pocionPuesta)
      <x-tarjeta-objeto :objeto="$pocionPuesta" :personaje="$personaje" x-show="detalle === 'pocion'" x-cloak>
        <button type="button" wire:click="desequiparPocion" class="boton-metal boton-rojo">Desequipar</button>
      </x-tarjeta-objeto>
      @endif
      @if ($pocionRecurso)
      <x-tarjeta-objeto :objeto="$pocionRecurso" :personaje="$personaje" x-show="detalle === 'recurso'" x-cloak>
        <button type="button" wire:click="desequiparPocionRecurso" class="boton-metal boton-rojo">Desequipar</button>
      </x-tarjeta-objeto>
      @endif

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
            {{-- Por defecto: la foto del set que llevás puesto --}}
            <button wire:click="elegirFotoChat(null)"
                    class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition hover:brightness-125
                           {{ ! $usaImagenSubida ? 'border-yellow-400 bg-yellow-500/10' : 'border-black bg-black/30' }}">
              <img src="{{ asset('storage/' . $personaje->fotoRanking()) }}" alt="" class="w-16 h-16 rounded-full object-cover">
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
<div wire:key="aviso-{{ uniqid() }}" class="fixed top-4 right-4 z-[100] max-w-xs w-full"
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

    @php
    // Lugares: 100 + los comprados (hasta 200)
    $totalSlots = $personaje->capacidadInventario();
    $espaciosDisponibles = max($totalSlots - $cantidadGuardados, 0);
    $precioSlots = $personaje->precioProximosSlots();
    $sumaSlots = min(\App\Models\Personaje::SLOTS_POR_COMPRA, \App\Models\Personaje::SLOTS_MAX - $totalSlots);
    @endphp

    <div data-soltar="desequipar" class="panel-metal marco-neutro inventario-bolsa mt-8 mx-1 xl:mx-auto max-w-7xl p-3 sm:p-5"
         x-data="{ comprarLugares: false }">

      <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
        <h3 class="text-lg font-extrabold uppercase tracking-wide text-yellow-400 [text-shadow:1px_1px_0_#000]">
          📦 Bolsa ({{ $cantidadGuardados }}/{{ $totalSlots }})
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

      @if ($espaciosDisponibles === 0)
      <p class="mb-2 text-xs font-bold text-red-400">¡Bolsa llena! Los objetos que caigan se pierden.</p>
      @endif

      {{-- El banco (tocar para guardar o sacar oro), lo que lleva encima y las gemas de la Herrería --}}
      <div class="bolsa-recursos">
        <button type="button" wire:click="abrirModalGuardarOro" title="Guardar o sacar oro del banco" class="metal-etiqueta flex items-center justify-center gap-1.5 rounded-md bg-[#07090d] px-1 py-1 font-semibold text-yellow-400 hover:brightness-150"><i class="fa-solid fa-building-columns"></i>Banco {{ number_format($oroGuardado, 0, ',', '.') }}</button>
        <div title="Oro" class="metal-etiqueta flex items-center justify-center gap-1.5 rounded-md bg-[#07090d] px-1 py-1"><img src="{{ asset('images/oro.png?v=3') }}" alt="Oro" class="h-3.5"><span class="font-semibold text-yellow-400">{{ number_format($personaje->oro, 0, ',', '.') }}</span></div>
        <div title="Esmeraldas" class="metal-etiqueta flex items-center justify-center gap-1.5 rounded-md bg-[#07090d] px-1 py-1"><img src="{{ asset('images/diamante.png?v=3') }}" alt="Esmeraldas" class="h-4"><span class="num-esmeralda">{{ number_format($personaje->diamante, 0, ',', '.') }}</span></div>
        <x-gemas-personaje :personaje="$personaje" class="!contents" />
      </div>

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

      <div class="mb-3 flex flex-wrap gap-2">
      <button wire:click="abrirModalTirarObjetosSeleccionados"
        class="boton-metal boton-rojo" x-bind:disabled="! $wire.objetosSeleccionadosParaTirar.length">
         <span x-text="`Tirar seleccionados (${$wire.objetosSeleccionadosParaTirar.length})`">Tirar seleccionados ({{ count($objetosSeleccionadosParaTirar) }})</span>
      </button>

      {{-- Admin: marcar / desmarcar todo para tirarlo de una (lo equipado y lo que está en venta no se marca) --}}
      @if (auth()->user()?->isAdmin())
        <button type="button" wire:click="seleccionarTodoParaTirar" wire:loading.attr="disabled"
          class="boton-metal boton-azul">
          Seleccionar todo
        </button>
        <button type="button" wire:click="deseleccionarTodoParaTirar" wire:loading.attr="disabled"
          class="boton-metal">
          Deseleccionar
        </button>
      @endif
      </div>

{{-- <script>
    window.addEventListener('mensaje', event => {
     
    });
</script> --}}



{{-- Las pociones se muestran más abajo, dentro de la grilla de slots --}}

@if ($modalEquiparPocionAbierto && $pocionSeleccionada)
<x-tarjeta-objeto :objeto="$pocionSeleccionada" :personaje="$personaje" cerrar="$set('modalEquiparPocionAbierto', false)" :cantidad="$igualesAbierto" :aviso="$mensajeErrorEquiparPocion">
  @if ($pocionSeleccionada->precio_venta)
  @include('livewire.partials.vender-objeto', ['objeto' => $pocionSeleccionada])
  @else
  <button type="button" wire:click="equiparPocion" class="boton-metal boton-verde tarjeta-principal">Equipar</button>
  @include('livewire.partials.vender-objeto', ['objeto' => $pocionSeleccionada])
  <button type="button" wire:click="eliminarPocion" class="boton-metal boton-rojo">Tirar{{ $igualesAbierto > 1 ? ' una' : '' }}</button>
  @if ($igualesAbierto > 1)
  <x-confirmar titulo="¿Tirar las {{ $igualesAbierto }}?" texto="Te dan el oro de cada una. No se puede deshacer." accion="eliminarPocion" :parametros="[true]" boton="Sí, tirar todas"><button type="button" class="boton-metal boton-rojo w-full">Tirar las {{ $igualesAbierto }}</button></x-confirmar>
  @endif
  <button type="button" wire:click="guardarEnClan({{ $pocionSeleccionada->id }})" class="boton-metal">Guardar en clan</button>
  @endif
</x-tarjeta-objeto>
@endif

      {{-- Pociones + espacios vacíos (slots del inventario).
           Solo el ícono, como en los MMO: el nombre y los datos, al tocarlo o al pasar el mouse --}}
      <p class="mb-1 hidden text-center text-xs text-gray-400 [@media(hover:hover)]:block">Click derecho o arrastrar hasta el personaje: equipar (o comer). Al revés, desequipar.</p>
      {{-- data-huella: si la bolsa no cambió, llega vacía y app.js deja la que ya está --}}
      <div class="bolsa" wire:key="bolsa" data-huella="{{ $huellaBolsa }}">
        @if ($bolsa)
        @php
        $lugarAnillo = $personaje->lugarParaAnillo();
        $abreviaturasSlot = ['fuerza' => 'FUE', 'ataque' => 'ATA', 'velocidad' => 'VEL', 'resistencia' => 'RES', 'defensa' => 'DEF', 'energia' => 'ENE'];
        @endphp
        @foreach ($bolsa as ['objeto' => $objeto, 'cantidad' => $cantidad])
          @php
          $esPocion = $objeto->tipo === 'pocion';
          $comida = \App\Support\Cocina::deObjeto($objeto);
          $detalleSlot = $esPocion ? $objeto->descripcion : ($comida ? \App\Support\Cocina::texto($comida) : $objeto->etiqueta() . collect($objeto->stats)->filter(fn($v) => is_numeric($v) && $v > 0)
              ->map(fn($v, $s) => ($abreviaturasSlot[strtolower($s)] ?? strtoupper(substr($s, 0, 3))) . ' +' . $v)->whenNotEmpty(fn($c) => collect([' — ' . $c->implode(', ')]))->implode(''));
          $vaEn = $esPocion ? (in_array($objeto->stats['afecta'] ?? null, \App\Models\Objeto::POCIONES_RECURSO, true) ? 'recurso' : 'pocion') : ($objeto->tipo === 'joya' ? $lugarAnillo : $objeto->tipo);
          @endphp
          <div class="relative w-full select-none cursor-pointer hover:brightness-125"
               wire:key="slot-{{ $objeto->id }}" draggable="true" data-guardado="{{ $objeto->id }}" data-va-en="{{ $vaEn }}"
               title="{{ $objeto->nombre }}{{ $cantidad > 1 ? " ×{$cantidad}" : '' }} — {{ $detalleSlot }}{{ $objeto->tipo === 'cofre' ? '' : "\nClick derecho: " . ($comida ? 'comer' : 'equipar') }}">

            <input type="checkbox" value="{{ $objeto->id }}" wire:model="objetosSeleccionadosParaTirar" aria-label="Marcar para tirar"
                   @if($objeto->precio_venta) disabled title="No se puede tirar algo en venta" @endif
                   class="absolute -bottom-1.5 -left-1.5 w-4 h-4 z-10 text-indigo-600 bg-gray-700 border-gray-300 rounded focus:ring-indigo-500 disabled:cursor-not-allowed" />

            @if($objeto->precio_venta)
              <div class="absolute top-[38%] inset-x-0 z-10 bg-yellow-500 border-y border-black text-black text-center text-[9px] font-extrabold uppercase pointer-events-none">
                En venta
              </div>
            @endif

            <div class="{{ $objeto->precio_venta ? 'opacity-60' : '' }}" wire:click="mostrarOpciones({{ $objeto->id }})">
              @if ($esPocion)
              <x-marco-parte marco tipo="pocion" class="w-full aspect-square">
                <img src="{{ asset('images/' . $objeto->imagen) }}" alt="{{ $objeto->nombre }}" loading="lazy" decoding="async">
              </x-marco-parte>
              <span class="bolsa-dato text-teal-300">{{ $objeto->stats['usos_restantes'] ?? 'N/A' }}/{{ $objeto->stats['usos_totales'] ?? 'N/A' }}</span>
              @else
              <x-marco-parte marco :tipo="$objeto->tipo" :forja="$objeto->forja" :rareza="$objeto->rareza" :nivel="$objeto->nivel" class="w-full aspect-square">
                <img src="{{ asset($objeto->rutaImagen()) }}" alt="{{ $objeto->nombre }}" loading="lazy" decoding="async" class="w-full h-full object-cover rounded-full sm:rounded" />
              </x-marco-parte>
              @endif
              @if ($cantidad > 1)<span class="bolsa-cuantos">×{{ $cantidad }}</span>@endif
            </div>
          </div>
        @endforeach

        {{-- Los peces sin cortar (App\Support\Cocina::peces): no se equipan ni se marcan para tirar --}}
        @foreach ($peces as $clave => $pez)
          <div class="relative w-full select-none cursor-pointer hover:brightness-125" wire:key="slot-pez-{{ $clave }}" wire:click="verPez('{{ $clave }}')"
               title="{{ $pez['nombre'] }}{{ $pez['cantidad'] > 1 ? " ×{$pez['cantidad']}" : '' }} — Pez">
            <x-marco-parte marco tipo="recurso" :rareza="$pez['rareza']" class="w-full aspect-square">
              <img src="{{ asset($pez['imagen']) }}" alt="{{ $pez['nombre'] }}" loading="lazy" decoding="async">
            </x-marco-parte>
            @if ($pez['cantidad'] > 1)<span class="bolsa-cuantos">×{{ $pez['cantidad'] }}</span>@endif
          </div>
        @endforeach

        {{-- Espacios vacíos --}}
        @for($i = 0; $i < $espaciosDisponibles; $i++)
          <div class="ranura-vacia">+</div>
        @endfor
        @endif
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
      <div class="panel-metal max-h-[90vh] w-full max-w-sm overflow-y-auto p-5 text-white" x-on:click.stop>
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

        @foreach (array_filter(\App\Support\Equipamiento::TODOS, fn ($e) => ! empty($e['exclusivo'])) as $clave => $equipamiento)
        <button wire:click="agregarExclusivoAdmin('{{ $clave }}')" wire:loading.attr="disabled" class="boton-metal mt-3 w-full">Mi equipo <span class="{{ $equipamiento['texto'] }}">{{ $equipamiento['nombre'] }}</span> con alas</button>
        @endforeach
        <p class="mt-4 mb-2 border-t border-white/10 pt-3 text-center text-xs text-gray-400">O las 6 piezas de un equipamiento, del nivel que podés usar:</p>
        <div class="grid grid-cols-2 gap-2">
        @foreach (\App\Support\Equipamiento::disponibles() as $clave => $equipamiento)
        <button wire:click="agregarEquipamientoAdmin('{{ $clave }}')" wire:loading.attr="disabled" class="boton-metal w-full"><span class="{{ $equipamiento['texto'] }}">{{ $equipamiento['nombre'] }}</span></button>
        @endforeach
        </div>
        <p class="mt-3 mb-2 text-center text-xs text-gray-400">O una mascota:</p>
        <div class="grid grid-cols-2 gap-2">
        @foreach (\App\Support\Mascota::disponibles() as $clave => $mascota)
        <button wire:click="agregarMascotaAdmin('{{ $clave }}')" wire:loading.attr="disabled" class="boton-metal w-full"><span class="{{ $mascota['texto'] }}">{{ $mascota['nombre'] }}</span></button>
        @endforeach
        </div>
      </div>
    </div>
    @endif
    @endif

    </div>{{-- .inventario-bolsa --}}
    </div>{{-- .inventario-dos --}}

    {{-- El pez tocado en la bolsa --}}
    @if ($pez = $peces[$pezAbierto] ?? null)
    <div class="fixed inset-0 z-50 flex justify-center overflow-y-auto bg-black/60 p-3" wire:key="pez-{{ $pezAbierto }}" wire:click.self="verPez(null)">
      <div class="tarjeta-objeto panel-metal marco-recurso rareza-{{ $pez['rareza'] }}" role="dialog" aria-label="{{ $pez['nombre'] }}">
        <button type="button" wire:click="verPez(null)" aria-label="Cerrar" class="metal-boton absolute right-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-md bg-gradient-to-b from-red-500 to-red-800 font-bold text-white">&times;</button>
        <div class="tarjeta-cabeza">
          <x-marco-parte marco vitrina tipo="recurso" :rareza="$pez['rareza']" class="h-20 w-20 shrink-0"><img src="{{ asset($pez['imagen']) }}" alt=""></x-marco-parte>
          <div class="min-w-0 pr-7">
            <p class="text-base font-extrabold leading-tight text-white [text-shadow:0_1px_0_#000]">{{ $pez['nombre'] }}</p>
            <p class="mt-1 text-xs font-bold {{ \App\Support\Botin::RAREZAS[$pez['rareza']]['texto'] }}">Pez · {{ \App\Support\Botin::RAREZAS[$pez['rareza']]['nombre'] }}</p>
          </div>
        </div>
        <dl class="tarjeta-datos">
          <div><dt>Tenés</dt><dd class="text-yellow-300">{{ $pez['cantidad'] }}</dd></div>
          <div><dt>Si lo cortás</dt><dd>{{ $pez['cortes'] }} cortes</dd></div>
          <div><dt>Si lo vendés</dt><dd class="text-yellow-300">{{ $pez['precio'] }} de oro</dd></div>
        </dl>
        <p class="tarjeta-texto">Con los cortes preparás comidas y pociones en la Cocina, en Actividades.</p>
        <div class="tarjeta-botones">
          <button type="button" wire:click="usarPez(false, false)" wire:loading.attr="disabled" class="boton-metal boton-verde">Cortar uno</button>
          <button type="button" wire:click="usarPez(true, false)" wire:loading.attr="disabled" class="boton-metal boton-oro">Vender uno</button>
          @if ($pez['cantidad'] > 1)
          <button type="button" wire:click="usarPez(false, true)" wire:loading.attr="disabled" class="boton-metal boton-verde">Cortar los {{ $pez['cantidad'] }}</button>
          <button type="button" wire:click="usarPez(true, true)" wire:loading.attr="disabled" class="boton-metal boton-oro">Vender los {{ $pez['cantidad'] }}</button>
          @endif
        </div>
      </div>
    </div>
    @endif

    {{-- Descripción del objeto tocado en la bolsa --}}
    @if ($objetoSeleccionado)
    <x-tarjeta-objeto :objeto="$objetoSeleccionado" :personaje="$personaje" cerrar="cerrarModal" :cantidad="$igualesAbierto" :aviso="$mensajeErrorEquipar">
      @if ($objetoSeleccionado->precio_venta)
      @include('livewire.partials.vender-objeto', ['objeto' => $objetoSeleccionado])
      @else
      @if ($objetoSeleccionado->tipo === 'cofre')
      @php $costoCofre = \App\Support\RecompensasTorre::costoCofre($objetoSeleccionado); @endphp
      <button type="button" wire:click="abrirCofre({{ $objetoSeleccionado->id }})" wire:loading.attr="disabled" class="boton-metal boton-oro tarjeta-principal">Abrir cofre ({{ $costoCofre > 0 ? number_format($costoCofre, 0, ',', '.') . ' de oro' : 'gratis' }})</button>
      @elseif ($objetoSeleccionado->tipo === 'comida')
      @php $activa = \App\Support\Cocina::activa($personaje); @endphp
      @if ($activa && $activa['clave'] !== $objetoSeleccionado->stats['comida'])
      <x-confirmar titulo="¿Cambiar de comida?" texto="Perdés lo que le queda a: {{ $activa['nombre'] }}." accion="comer" :parametros="[$objetoSeleccionado->id]" boton="Sí, comer"><button type="button" class="boton-metal boton-verde tarjeta-principal">Comer</button></x-confirmar>
      @else
      <button type="button" wire:click="comer({{ $objetoSeleccionado->id }})" wire:loading.attr="disabled" class="boton-metal boton-verde tarjeta-principal">Comer</button>
      @endif
      @else
      <button type="button" wire:click="equiparObjeto({{ $objetoSeleccionado->id }})" class="boton-metal boton-verde tarjeta-principal">Equipar</button>
      @endif
      @if ($objetoSeleccionado->tipo !== 'cofre' && ! \App\Support\Equipamiento::esExclusivo($objetoSeleccionado->equipamiento))
      @include('livewire.partials.vender-objeto', ['objeto' => $objetoSeleccionado])
      @endif
      <button type="button" wire:click="tirarObjetoDesdeModal({{ $objetoSeleccionado->id }})" class="boton-metal boton-rojo">Tirar{{ $objetoSeleccionado->tipo === 'comida' && $igualesAbierto > 1 ? ' una' : '' }}</button>
      @if ($objetoSeleccionado->tipo === 'comida' && $igualesAbierto > 1)
      <x-confirmar titulo="¿Tirar las {{ $igualesAbierto }}?" texto="Te dan el oro de cada una. No se puede deshacer." accion="tirarIguales" :parametros="[$objetoSeleccionado->id]" boton="Sí, tirar todas"><button type="button" class="boton-metal boton-rojo w-full">Tirar las {{ $igualesAbierto }}</button></x-confirmar>
      @endif
      @if ($objetoSeleccionado->tipo !== 'cofre' && ! \App\Support\Equipamiento::esExclusivo($objetoSeleccionado->equipamiento))
      <button type="button" wire:click="guardarEnClan({{ $objetoSeleccionado->id }})" class="boton-metal">Guardar en clan</button>
      @endif
      @endif
    </x-tarjeta-objeto>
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
          {{ $cantidadMarcados }} objeto{{ $cantidadMarcados === 1 ? '' : 's' }}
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
                <img src="{{ asset($objetoSeleccionado->rutaImagen()) }}" alt="{{ $objetoSeleccionado->nombre }}"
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
          ¿Estás seguro que querés tirar {{ $cantidadMarcados === 1 ? 'este objeto' : "estos {$cantidadMarcados} objetos" }}?
          Si marcaste algo repetido, se tiran todos los iguales.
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


    {{-- Descripción de lo que lleva puesto --}}
    @if ($modalDesequiparAbierto && $objetoADesequipar)
    <x-tarjeta-objeto :objeto="$objetoADesequipar" :personaje="$personaje" cerrar="cerrarModalDesequipar">
      <button type="button" wire:click="confirmarDesequipar" class="boton-metal boton-rojo">Desequipar</button>
    </x-tarjeta-objeto>
    @endif


  </div>
</div>