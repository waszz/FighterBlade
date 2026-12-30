<?php
namespace App\Livewire;

use App\Models\Clan;
use App\Models\ClanInventario;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Inventario extends Component
{
    use \Livewire\WithFileUploads;

    // Nivel mínimo para equipar pociones de drop (Poción de Búsqueda)
    const NIVEL_POCION_DROP = 20;

    public $personaje;
    public $objetoSeleccionado = null;
    public $objetoEquipado     = null;
    public $precioVenta        = null;
    public $monedaVenta        = 'oro'; // Objeto::MONEDAS
    public $clan;
    public $nuevaFrase;

    public $modalEquiparPocionAbierto = false;
    public $pocionSeleccionada        = null;
    public $mensajeErrorEquiparPocion = null;

    public $modalGuardarOroAbierto        = false;
    public $oroAGuardar                   = 0;
    public $oroARetirar                   = 0;
    public $objetosSeleccionadosParaTirar = [];
    public $modalTirarObjetosAbierto      = false;
    public $objetoParaTirarId             = null;
    public $mensajeOroObtenido            = null;
    public $mensajeErrorEquipar           = null;
    public $modalDesequiparAbierto        = false;
    public $tipoDesequipar                = null; // 'equipo', 'entrenamiento' o 'accesorio'
    public $objetoADesequipar             = null;
    public $reloadInventario              = 0;

    // El pez de la bolsa que está mirando (personajes.peces)
    #[\Livewire\Attributes\Locked]
    public $pezAbierto = null;

    // Cómo estaba la bolsa la última vez que se dibujó. Si no cambió nada, no se vuelve a mandar (resources/js/app.js deja la que está)
    #[\Livewire\Attributes\Locked]
    public $bolsaDibujada = null;

    protected $listeners                  = ['actualizarInventario' => 'actualizarObjetoEquipado'];

    // Objeto del inventario de este personaje (los ids vienen del navegador: nunca buscar objetos de otros)
    private function miObjeto($objetoId): ?Objeto
    {
        return Objeto::where('personaje_id', $this->personaje->id)->find($objetoId);
    }

    public function mount($personajeId)
    {
        $this->personaje = Personaje::with('post')->findOrFail($personajeId);
        // Obtener clan del personaje por su clan_id
        $this->clan = null;
        if ($this->personaje->clan_id) {
            $this->clan = Clan::find($this->personaje->clan_id);
        }
        $this->objetoEquipado = $this->personaje->objeto_consumible_id ? $this->procesarObjeto(Objeto::find($this->personaje->objeto_consumible_id)) : null;

        // Inicializar la frase editable
        $this->nuevaFrase = $this->personaje->frase ?? '';
    }

    public function abrirModalEquiparPocion($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        if (! $objeto) {
            $this->mensajeErrorEquiparPocion = '❌ Poción no encontrada.';
            return;
        }

        $this->pocionSeleccionada        = $this->procesarObjeto($objeto);
        $this->mensajeErrorEquiparPocion = null;
        $this->modalEquiparPocionAbierto = true;
        $this->cargarPrecio($objeto);
    }

    public function obtenerStat($objeto, $clave, $default = 'N/A')
    {
        $stats = is_array($objeto->stats)
        ? $objeto->stats
        : (is_string($objeto->stats) ? json_decode($objeto->stats, true) : []);

        return $stats[$clave] ?? $default;
    }

    // Admin: agregarse partes de cualquier set para probarlas ("Guardar nuevo objeto")
    public $modalAgregarParteAbierto = false;
    public $parteSetId               = null;
    public $parteTipo                = 'completo'; // equipo | entrenamiento | accesorio | completo
    public $parteSinRequisitos       = true;       // para probar: sin nivel ni requisitos

    public function guardarObjetoEjemplo()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->modalAgregarParteAbierto = true;
    }

    // Comparte en el chat general un objeto propio (parte de set, poción, joya o cofre)
    public function compartirEnChat($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        if (! $objeto) {
            return;
        }
        \App\Support\ChatCompartir::objeto($this->personaje, $objeto);
        $this->dispatch('chatCompartido');
        $this->dispatch('success', ['message' => 'Compartiste ' . $objeto->nombre . ' en el chat.']);
    }

    // Cofre de la Torre: se abre y deja su contenido en el inventario
    public function abrirCofre($objetoId)
    {
        $cofre = Objeto::where('personaje_id', $this->personaje->id)->where('tipo', 'cofre')->find($objetoId);
        if (! $cofre) {
            return;
        }

        // Da hasta 3 objetos. El último cofre libera su lugar; si quedan más iguales, no
        $lugares = $cofre->iguales()->count() > 1 ? 3 : 2;
        if (! Personaje::find($this->personaje->id)->tieneLugar($lugares)) {
            $this->dispatch('error', ['message' => "🎒 Necesitás {$lugares} lugares libres en el inventario para abrir el cofre."]);
            return;
        }

        // Abrirlo cuesta oro según su nivel (se descuenta solo si alcanza, en una sola consulta). El de bienvenida es gratis
        $costo = \App\Support\RecompensasTorre::costoCofre($cofre);
        if ($costo > 0) {
            $pagado = Personaje::whereKey($this->personaje->id)->where('oro', '>=', $costo)->decrement('oro', $costo);
            if (! $pagado) {
                $this->dispatch('error', ['message' => 'Necesitás ' . number_format($costo, 0, ',', '.') . ' de oro para abrir este cofre.']);
                return;
            }
            $this->dispatch('statsActualizados'); // el oro del panel lateral
        }

        $texto = \App\Support\RecompensasTorre::abrirCofre($cofre, Personaje::find($this->personaje->id));
        $this->objetoSeleccionado = null;
        $this->actualizarObjetos();
        $this->dispatch('success', ['message' => $texto]);
    }

    // Comprar 3 lugares más en el inventario (5000 de oro la primera vez y 1000 más cada vez, hasta 200)
    public function comprarSlots()
    {
        $pj = Personaje::where('user_id', auth()->id())->find($this->personaje->id);
        if (! $pj) {
            return;
        }
        $precio = $pj->precioProximosSlots();
        if ($precio === null) {
            $this->dispatch('error', ['message' => 'Ya tenés el máximo de ' . Personaje::SLOTS_MAX . ' lugares.']);
            return;
        }
        $suma = min(Personaje::SLOTS_POR_COMPRA, Personaje::SLOTS_MAX - $pj->capacidadInventario());

        // Se descuenta solo si alcanza (en una sola consulta, así no se paga dos veces con dos clicks)
        $pagado = Personaje::whereKey($pj->id)->where('oro', '>=', $precio)->where('slots_extra', $pj->slots_extra)
            ->update(['oro' => DB::raw('oro - ' . (int) $precio), 'slots_extra' => DB::raw('slots_extra + ' . (int) $suma)]);
        if (! $pagado) {
            $this->dispatch('error', ['message' => 'Necesitás ' . number_format($precio, 0, ',', '.') . ' de oro.']);
            return;
        }

        $this->personaje = $this->personaje->fresh();
        $this->dispatch('success', ['message' => "🎒 ¡+{$suma} lugares! Ahora tenés " . $this->personaje->capacidadInventario() . '.']);
        $this->dispatch('statsActualizados'); // el oro del panel lateral
    }

    public function cerrarModalAgregarParte()
    {
        $this->modalAgregarParteAbierto = false;
    }

    public function agregarParteAdmin()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $set = Post::conRivales()->find($this->parteSetId);
        if (! $set) {
            $this->dispatch('error', ['message' => 'Elegí un set.']);
            return;
        }

        $tipos = $this->parteTipo === 'completo' ? ['equipo', 'entrenamiento', 'accesorio'] : [$this->parteTipo];
        $decodificar = fn ($v) => is_array($v) ? $v : (json_decode($v ?? '[]', true) ?: []);

        foreach ($tipos as $tipo) {
            // Igual que un drop de pelea (Explorar::asignarRecompensas)
            $requisitos = $this->parteSinRequisitos ? [] : $decodificar($set->{'requisitos_' . $tipo});
            $imagenParte = $set->{$tipo . '_imagen'} ?: preg_replace('#^posts/#', '', (string) $set->imagen);
            Objeto::create([
                'personaje_id'             => $this->personaje->id,
                'nombre'                   => $set->{$tipo . '_nombre'} ?: (ucfirst($tipo) . ' de ' . $set->titulo),
                'tipo'                     => $tipo,
                'nivel'                    => $this->parteSinRequisitos ? 1 : $set->nivel,
                'stats'                    => $decodificar($set->{'ajustes_manuales_' . $tipo}),
                'imagen'                   => $imagenParte ?: ('default_' . $tipo . '.png'),
                'origen_post_id'           => $set->id,
                'requisitos_equipo'        => $tipo === 'equipo' ? $requisitos : [],
                'requisitos_entrenamiento' => $tipo === 'entrenamiento' ? $requisitos : [],
                'requisitos_accesorio'     => $tipo === 'accesorio' ? $requisitos : [],
                'pocion'                   => false,
                'usos_restantes'           => 1,
                'usos_totales'             => 1,
            ]);
        }

        $this->modalAgregarParteAbierto = false;
        $this->actualizarObjetos();
        $this->dispatch('success', ['message' => (count($tipos) === 3 ? 'Set completo' : ucfirst($tipos[0])) . " de {$set->titulo} agregado al inventario."]);
    }

    // El ojo de la skin: oculta, todos ven su muñeco con la armadura que lleva puesta
    public function alternarSkin()
    {
        $pj = Personaje::where('user_id', auth()->id())->find($this->personaje->id);
        if (! $pj?->heroe || ! \App\Support\Muneco::hay()) {
            return;
        }
        $pj->skin_oculta = ! $pj->skin_oculta;
        $pj->save();
        $this->personaje = $pj->fresh(['equipo', 'entrenamiento', 'accesorio']);
        $this->dispatch('statsActualizados'); // su cara en el panel lateral
        $this->dispatch('success', ['message' => $pj->skin_oculta ? 'Skin oculta: ahora todos ven tu armadura.' : 'Ahora todos ven tu skin.']);
    }

    // Los ojos: mostrar u ocultar, para todos, una pieza puesta sobre el personaje (sin $lugar, todas). El poder no cambia
    public function alternarEquipamientoVisible(?string $lugar = null)
    {
        $pj = Personaje::where('user_id', auth()->id())->find($this->personaje->id);
        $todas = \App\Support\Equipamiento::VISIBLES;
        if (! \App\Support\Equipamiento::$seVen || ! $pj || ($lugar !== null && ! in_array($lugar, $todas, true))) {
            return;
        }
        $ocultas = \App\Support\Equipamiento::ocultas($pj);
        if ($lugar === null) {
            // Si se ve alguna de las que lleva, las oculta todas; si no, las muestra todas
            $ocultar = (bool) array_diff(\App\Support\Equipamiento::visiblesPuestas($pj), $ocultas);
            $ocultas = $ocultar ? $todas : [];
        } else {
            $ocultar = ! in_array($lugar, $ocultas, true);
            $ocultas = $ocultar ? [...$ocultas, $lugar] : array_diff($ocultas, [$lugar]);
        }
        Personaje::whereKey($pj->id)->update(['piezas_ocultas' => implode(',', $ocultas) ?: null]);

        $this->personaje = $pj->fresh(['equipo', 'entrenamiento', 'accesorio']);
        $this->dispatch('statsActualizados'); // el personaje del panel lateral
        $que = $lugar === null ? 'Equipamiento' : \App\Support\Botin::LUGARES[$lugar]['nombre'];
        $this->dispatch('success', ['message' => $que . ($ocultar ? ': ya no se ve en tu personaje, pero sigue sumando poder.' : ': ahora se ve en tu personaje.')]);
    }

    // Admin: las 6 piezas de un equipamiento (App\Support\Equipamiento), para probarlo
    public function agregarEquipamientoAdmin($clave)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $equipamiento = \App\Support\Equipamiento::buscar($clave);
        if (! $equipamiento || \App\Support\Equipamiento::esExclusivo($clave)) {
            return;
        }

        foreach (array_keys($equipamiento['objetos']) as $tipo) {
            $pieza = \App\Support\Equipamiento::pieza($clave, $tipo, (int) $this->personaje->nivel, 'epico');
            // Por debajo del nivel 5 no hay objetos de su nivel: se bajan para que los pueda equipar
            $pieza['nivel'] = min($pieza['nivel'], (int) $this->personaje->nivel);
            \App\Support\Botin::dar($this->personaje, $pieza);
        }

        $this->modalAgregarParteAbierto = false;
        $this->actualizarObjetos();
        $this->dispatch('success', ['message' => "Equipamiento {$equipamiento['nombre']} agregado al inventario."]);
    }

    // Admin: su equipo exclusivo, legendario y de su nivel, con su capa, su mascota y sus 2 anillos iguales. Lo que ya tiene sube a su nivel y conserva los +
    public function agregarExclusivoAdmin($clave)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $personaje = Personaje::where('user_id', auth()->id())->find($this->personaje->id);
        if (! $personaje || ! \App\Support\Equipamiento::esExclusivo($clave)) {
            return;
        }

        $equipamiento = \App\Support\Equipamiento::buscar($clave);
        $piezas = array_map(fn ($tipo) => \App\Support\Equipamiento::pieza($clave, $tipo, (int) $personaje->nivel, 'legendario'), array_keys($equipamiento['objetos']));
        if ($conMascota = \App\Support\Mascota::tieneDibujos($equipamiento['mascota'])) {
            $piezas[] = \App\Support\Mascota::objeto($equipamiento['mascota'], (int) $personaje->nivel, 'legendario');
        }
        if ($anillo = \App\Support\Equipamiento::anillo($clave, (int) $personaje->nivel)) {
            array_push($piezas, $anillo, $anillo); // uno para cada lugar
        }
        $vistos = [];
        foreach ($piezas as $pieza) {
            $pieza['nivel'] = min($pieza['nivel'], (int) $personaje->nivel);
            $tiene = Objeto::where('personaje_id', $personaje->id)->where('tipo', $pieza['tipo'])->where('imagen', $pieza['imagen'])->whereNotIn('id', $vistos)->orderByDesc('forja')->first();
            $vistos[] = $tiene?->id ?? \App\Support\Botin::dar($personaje, $pieza)->id;
            if ($tiene && $tiene->nivel < $pieza['nivel']) {
                // Directo: el modelo no deja cambiar el poder con el que salió una pieza
                Objeto::whereKey($tiene->id)->update(['nivel' => $pieza['nivel'], 'rareza' => $pieza['rareza'], 'stats' => json_encode($pieza['stats'])]);
            }
        }
        $alas = $equipamiento['alas'];
        if (! in_array($alas, $personaje->cosmeticosComprados(), true)) {
            \Illuminate\Support\Facades\DB::table('personaje_cosmeticos')->insert(['personaje_id' => $personaje->id, 'clave' => $alas, 'created_at' => now(), 'updated_at' => now()]);
            $personaje->alas = $alas;
            $personaje->save();
        }

        $this->personaje = $personaje->fresh();
        $this->modalAgregarParteAbierto = false;
        $this->actualizarObjetos();
        $this->dispatch('statsActualizados');
        $this->dispatch('success', ['message' => "{$equipamiento['nombre']}: tenés las 6 piezas de tu nivel, " . collect(['su capa', $conMascota ? 'su mascota' : null, $anillo ? 'sus 2 anillos' : null])->filter()->join(', ', ' y ') . '.']);
    }

    // Admin: una mascota (App\Support\Mascota), para probarla
    public function agregarMascotaAdmin($clave)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        if (! isset(\App\Support\Mascota::disponibles()[$clave])) {
            return;
        }

        $mascota = \App\Support\Mascota::objeto($clave, (int) $this->personaje->nivel, 'epico');
        $mascota['nivel'] = min($mascota['nivel'], (int) $this->personaje->nivel);
        \App\Support\Botin::dar($this->personaje, $mascota);

        $this->modalAgregarParteAbierto = false;
        $this->actualizarObjetos();
        $this->dispatch('success', ['message' => "{$mascota['nombre']} agregado al inventario."]);
    }

    public function equiparPocion()
    {
        if (! $this->pocionSeleccionada) {
            return;
        }

        if ($this->personaje->nivel < ($this->pocionSeleccionada->nivel ?? 1)) {
            $this->mensajeErrorEquiparPocion = '❌ No tenés el nivel necesario para equipar esta poción.';
            return;
        }

        // Pociones de drop (Búsqueda): se pueden tener a cualquier nivel, pero se equipan desde el nivel 20
        $statsPocion = is_array($this->pocionSeleccionada->stats)
            ? $this->pocionSeleccionada->stats
            : json_decode($this->pocionSeleccionada->stats ?? '[]', true);
        if (($statsPocion['afecta'] ?? null) === 'drop_partes' && $this->personaje->nivel < self::NIVEL_POCION_DROP) {
            $this->mensajeErrorEquiparPocion = '❌ Necesitás nivel ' . self::NIVEL_POCION_DROP . ' para equipar la Poción de Búsqueda.';
            return;
        }

        if ($this->pocionSeleccionada->precio_venta) {
            $this->mensajeErrorEquiparPocion = '❌ No podés equipar una poción que está en venta.';
            return;
        }

        // Poción de oro o de esmeraldas: va en su lugar aparte (pocion_recurso_id); el resto, en el de siempre
        if (in_array($statsPocion['afecta'] ?? null, Objeto::POCIONES_RECURSO, true)) {
            $this->personaje->pocion_recurso_id = $this->pocionSeleccionada->id;
            if ((int) $this->personaje->objeto_consumible_id === (int) $this->pocionSeleccionada->id) {
                $this->personaje->objeto_consumible_id = null;
            }
            $this->personaje->save();
            $this->pocionSeleccionada = null;
            $this->modalEquiparPocionAbierto = false;
            $this->dispatch('statsActualizados');
            return;
        }

        // Guardar poción equipada usando el campo `objeto_consumible_id`
        $this->personaje->objeto_consumible_id = $this->pocionSeleccionada->id;

        // Solo guardar los stats modificados si no existen
        if (! $this->personaje->stats_modificados) {
            $this->personaje->stats_modificados = $this->personaje->stats;
        }

        $this->personaje->save();

        // Refrescar relaciones
        $this->personaje->refresh();
        $this->pocionSeleccionada->refresh();

        // Procesar para vista
        $this->pocionSeleccionada = $this->procesarObjeto($this->pocionSeleccionada);
        $this->objetoEquipado     = $this->pocionSeleccionada;

        // Mensaje de feedback
        $this->dispatch('mensaje', [
            'type' => 'success',
            'text' => '✅ Poción equipada correctamente.',
        ]);
        $this->mensajeErrorEquiparPocion = null;

        // Recargar objetos/inventario
        $this->actualizarObjetos();
        $this->reloadInventario++;

        // Cerrar modal
        $this->modalEquiparPocionAbierto = false;
    }

    public function cerrarModalEquiparPocion()
    {
        $this->modalEquiparPocionAbierto = false;
        $this->pocionSeleccionada        = null;
    }
    // Quita la poción de oro o de esmeraldas de su lugar (vuelve al inventario)
    public function desequiparPocionRecurso()
    {
        $this->personaje->pocion_recurso_id = null;
        $this->personaje->save();
        $this->dispatch('statsActualizados');
    }

    public function desequiparPocion()
    {
        // Obtener la poción antes de quitarla del personaje
        $pocion = \App\Models\Objeto::find($this->personaje->objeto_consumible_id);

        // ❌ Ya no restauramos stats_modificados
        $this->personaje->objeto_consumible_id = null;
        $this->personaje->save();

        // Si la poción existe, devolverla al inventario
        if ($pocion) {
            $pocion->personaje_id = $this->personaje->id; // Asegura que quede asociada al personaje
            $pocion->save();
        }

        // Feedback
        session()->flash('mensaje', '✅ Poción desequipada correctamente.');

        $this->actualizarObjetos();
        $this->reloadInventario++;
        $this->modalEquiparPocionAbierto = false;
    }

    // $todas: también las que son iguales
    public function eliminarPocion($todas = false)
    {
        if (! $this->pocionSeleccionada) {
            return;
        }

        // Si la poción está equipada, la desvinculamos
        if ($this->personaje->objeto_consumible_id === $this->pocionSeleccionada->id) {
            $this->personaje->objeto_consumible_id = null;

            if (is_array($this->pocionSeleccionada->stats)) {
                foreach ($this->pocionSeleccionada->stats as $stat => $valor) {
                    if (isset($this->personaje->$stat)) {
                        $this->personaje->$stat -= $valor;
                    }
                }
            }
        }

        // Calcular oro ganado
        $tiradas   = $todas ? $this->pocionSeleccionada->iguales() : collect([$this->pocionSeleccionada]);
        $oroGanado = $tiradas->sum(fn ($pocion) => $this->calcularOroPorObjeto($pocion));
        $this->personaje->oro += $oroGanado;
        $this->personaje->save();

        // Eliminar poción
        Objeto::whereIn('id', $tiradas->pluck('id'))->delete();

        // Reset y refrescar
        $this->modalEquiparPocionAbierto = false;
        $this->cerrarModalEquiparPocion();
        $this->actualizarObjetos();
        $this->reloadInventario++;

        $this->mensajeOroObtenido = "🪙 Obtuviste " . number_format($oroGanado, 0, ',', '.') . " de oro.";
    }

    public function usarPocionEquipada()
    {
        if (! $this->objetoEquipado || $this->objetoEquipado->tipo !== 'pocion') {
            $this->dispatch('error', ['message' => 'No tenés una poción equipada.']);
            return;
        }

        $pocion = Objeto::find($this->objetoEquipado->id);
        if (! $pocion) {
            return;
        }

        $stats         = $pocion->stats ?? [];
        $usosRestantes = $stats['usos_restantes'] ?? 1;

        if ($usosRestantes <= 0) {
            // Ya no tiene usos, eliminarla si no se hizo antes
            $pocion->delete();
            $this->objetoEquipado                  = null;
            $this->personaje->objeto_consumible_id = null;
            $this->personaje->save();

            $this->dispatch('success', ['message' => 'La poción se terminó y fue eliminada.']);
            $this->actualizarObjetos();
            $this->reloadInventario++;
            return;
        }

        // Restar solo un uso por vez
        $usosRestantes--;
        if ($usosRestantes <= 0) {
            $pocion->delete();
            $this->objetoEquipado                  = null;
            $this->personaje->objeto_consumible_id = null;
            $this->personaje->save();

            $this->dispatch('success', ['message' => 'Usaste la última dosis de la poción. Fue eliminada.']);
        } else {
            $stats['usos_restantes'] = $usosRestantes;
            $pocion->stats           = $stats;
            $pocion->save();

            $this->dispatch('success', ['message' => "Usaste la poción. Quedan $usosRestantes usos."]);
        }

        $this->actualizarObjetos();

// Aquí actualizo $objetoEquipado para que la vista refleje que ya no hay poción equipada si se eliminó
        $this->objetoEquipado = $this->personaje->objeto_consumible_id ? $this->procesarObjeto(Objeto::find($this->personaje->objeto_consumible_id)) : null;

        $this->reloadInventario++;
    }

    // Foto del chat: se elige entre los sets desbloqueados (null = automática, la del set con el que pelea)
    public $modalFotoChatAbierto = false;

    public function abrirModalFotoChat()
    {
        $this->modalFotoChatAbierto = true;
    }

    public function cerrarModalFotoChat()
    {
        $this->modalFotoChatAbierto = false;
    }

    // Imagen propia para el chat: se recorta cuadrada al centro y se guarda chica (128px, webp)
    public $fotoChatSubida;

    public function updatedFotoChatSubida()
    {
        $this->validate(['fotoChatSubida' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:3072'], [], ['fotoChatSubida' => 'imagen']);

        $origen = @imagecreatefromstring(file_get_contents($this->fotoChatSubida->getRealPath()));
        if (! $origen) {
            $this->addError('fotoChatSubida', 'No se pudo leer la imagen.');
            return;
        }
        $lado = min(imagesx($origen), imagesy($origen));
        $x = (int) ((imagesx($origen) - $lado) / 2);
        $y = (int) ((imagesy($origen) - $lado) / 2);
        $final = imagecreatetruecolor(128, 128);
        imagealphablending($final, false); imagesavealpha($final, true);
        imagefill($final, 0, 0, imagecolorallocatealpha($final, 0, 0, 0, 127));
        imagecopyresampled($final, $origen, 0, 0, $x, $y, 128, 128, $lado, $lado);

        $personaje = Personaje::find($this->personaje->id);
        $ruta = 'chat/' . $personaje->id . '_' . time() . '.webp';
        \Illuminate\Support\Facades\Storage::disk('public')->makeDirectory('chat');
        imagewebp($final, storage_path('app/public/' . $ruta), 85);

        // Borra la imagen anterior
        if ($personaje->foto_chat_propia && str_starts_with($personaje->foto_chat_propia, 'chat/')) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($personaje->foto_chat_propia);
        }
        $personaje->foto_chat_propia = $ruta;
        $personaje->foto_chat_post_id = 0;
        $personaje->save();
        $this->personaje->foto_chat_propia = $ruta;
        $this->personaje->foto_chat_post_id = 0;
        $this->fotoChatSubida = null;
        $this->modalFotoChatAbierto = false;
        $this->dispatch('success', ['message' => 'Tu imagen del chat se actualizó.']);
    }

    public function elegirFotoChat($postId = null)
    {
        $personaje = Personaje::find($this->personaje->id);
        // 0 = la imagen subida (si tiene una)
        if ((string) $postId === '0') {
            if (! $personaje->foto_chat_propia) {
                return;
            }
        }
        $personaje->foto_chat_post_id = (string) $postId === '0' ? 0 : null; // null: la del set que lleva puesto
        $personaje->save();
        $this->personaje->foto_chat_post_id = $personaje->foto_chat_post_id;
        $this->modalFotoChatAbierto = false;
        $this->dispatch('success', ['message' => $personaje->foto_chat_post_id === null ? 'Foto del chat: la de tu set.' : 'Foto del chat actualizada.']);
    }

    public function actualizarFrase()
    {
        $this->validate([
            'nuevaFrase' => 'nullable|string|max:100',
        ]);

        $this->personaje->frase = $this->nuevaFrase;
        $this->personaje->save();

        session()->flash('mensaje', 'Frase actualizada correctamente.');
    }

    public function guardarEnClan($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);

        if (! $objeto) {
            session()->flash('error', '❌ Objeto no encontrado.');
            return;
        }
        if ($objeto->esExclusivo()) {
            $this->dispatch('error', ['message' => 'Este equipo es solo tuyo: no se puede guardar en el clan.']);
            return;
        }

        $personaje = Personaje::where('user_id', auth()->id())->first();

        if (! $personaje || ! $personaje->clan_id) {
            session()->flash('error', '❌ No perteneces a ningún clan.');
            return;
        }

        $registro = ClanInventario::where('clan_id', $personaje->clan_id)
            ->where('objeto_id', $objeto->id)
            ->first();

        if ($registro) {
            $registro->cantidad += 1;
            $registro->save();
        } else {
            ClanInventario::create([
                'clan_id'   => $personaje->clan_id,
                'objeto_id' => $objeto->id,
                'cantidad'  => 1,
            ]);
        }

        // Guardar una parte de set en el clan le da prestigio según su nivel (nivel 5 → 5), una sola vez por parte
        $prestigio = 0;
        if (in_array($objeto->tipo, ['equipo', 'entrenamiento', 'accesorio'], true) && ! $objeto->prestigio_clan_dado) {
            $prestigio = max(1, (int) $objeto->nivel);
            \App\Models\Clan::whereKey($personaje->clan_id)->increment('prestigio', $prestigio);
            $objeto->prestigio_clan_dado = true;
        }

        $objeto->personaje_id = null;
        $objeto->save();

        // Refrescar el inventario según el tipo
        if ($objeto->tipo === 'pocion') {
            $this->pocionSeleccionada = null;
        } else {
            $this->actualizarObjetos();
            $this->objetoSeleccionado = null;
        }

        session()->flash('mensaje', "✅ Guardaste {$objeto->nombre} en el clan." . ($prestigio ? " +{$prestigio} de prestigio para el clan." : ''));
        $this->reloadInventario++;
    }

    protected function procesarObjeto($objeto)
    {
        if (! $objeto) {
            return null;
        }

        // Procesar stats desde JSON si es string
        if (is_string($objeto->stats)) {
            $decoded       = json_decode($objeto->stats, true);
            $objeto->stats = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($objeto->stats)) {
            $objeto->stats = [];
        }

        // Procesar requisitos si son JSON strings
        $objeto->requisitos_equipo        = $this->decodeJsonField($objeto->requisitos_equipo ?? []);
        $objeto->requisitos_entrenamiento = $this->decodeJsonField($objeto->requisitos_entrenamiento ?? []);
        $objeto->requisitos_accesorio     = $this->decodeJsonField($objeto->requisitos_accesorio ?? []);

        // Agregar color según estilo (si existe)
        $estilo  = strtolower($objeto->estilo ?? '');
        $colores = [
            'fisico'    => 'text-red-600',
            'elemental' => 'text-blue-600',
            'hibrido'   => 'text-purple-600',
        ];
        $objeto->color_estilo = $colores[$estilo] ?? 'text-gray-600';

        return $objeto;
    }

    protected function decodeJsonField($field)
    {
        if (empty($field)) {
            return [];
        }

        if (is_array($field)) {
            return $field;
        }

        $req = trim($field, '"');
        $req = stripslashes($req);

        $decoded = json_decode($req, true);

        // Si sigue siendo string (doble codificación)
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }

        return is_array($decoded) ? $decoded : [];
    }

    // Lo de la bolsa (sin lo puesto), con las pociones, las comidas y los cofres iguales juntos: [['objeto', 'cantidad'], ...]
    // Ordenado por set (nivel y nombre) y, en cada set, Equipo → Entrenamiento → Accesorio; después las joyas, el botín, las pociones y las comidas
    private function pilas(\Illuminate\Support\Collection $objetos): \Illuminate\Support\Collection
    {
        $ordenParte = ['equipo' => 0, 'entrenamiento' => 1, 'accesorio' => 2, 'joya' => 3];
        $grupo = fn ($objeto) => $objeto->tipo === 'comida' ? 4 : ($objeto->tipo === 'pocion' ? 3 : (\App\Support\Botin::es($objeto->tipo) ? 2 : (int) ($objeto->tipo === 'joya')));

        return $objetos
            ->sortBy(fn ($objeto) => [
                $grupo($objeto),
                $objeto->post->nivel ?? $objeto->nivel ?? 0,
                mb_strtolower($objeto->post->titulo ?? $objeto->nombre ?? ''),
                $objeto->origen_post_id ?? 0,
                $ordenParte[$objeto->tipo] ?? 9,
                $objeto->id,
            ])
            ->groupBy(fn ($objeto) => $objeto->pila())
            ->map(fn ($iguales) => ['objeto' => $iguales->first(), 'cantidad' => $iguales->count()])
            ->values();
    }

    // Lo que va a tirar: cada marca es un lugar de la bolsa, con todos los iguales que tenga
    private function marcados(): \Illuminate\Support\Collection
    {
        return Objeto::with('personaje')->where('personaje_id', $this->personaje->id)->where(fn ($q) => $q->whereNull('precio_venta')->orWhere('precio_venta', 0))
            ->whereIn('id', array_filter((array) $this->objetosSeleccionadosParaTirar, 'is_scalar'))->get()
            ->flatMap(fn ($objeto) => $objeto->iguales())->unique('id')->values();
    }

    public function actualizarObjetos()
    {
        $this->personaje = Personaje::with(['post', 'equipo', 'entrenamiento', 'accesorio'])->find($this->personaje->id);

        $this->objetoEquipado = $this->personaje->objeto_consumible_id
        ? $this->procesarObjeto(Objeto::find($this->personaje->objeto_consumible_id))
        : null;

        $this->reloadInventario++;
    }

    public function actualizarObjetoEquipado()
    {
        $this->objetoEquipado = \App\Models\Objeto::find($this->personaje->objeto_consumible_id);
    }

    public function mostrarOpciones($objetoId)
    {
        $objeto                          = $this->procesarObjeto($this->miObjeto($objetoId));
        $this->mensajeErrorEquipar       = null;
        $this->mensajeErrorEquiparPocion = null; // si usás para pociones

        if (! $objeto) {
            return;
        }

        $this->cargarPrecio($objeto);

        // Abrir modal según tipo de objeto
        if ($objeto->tipo === 'pocion') {
            $this->pocionSeleccionada        = $objeto;
            $this->modalEquiparPocionAbierto = true;
            $this->objetoSeleccionado        = null;
        } else {
            $this->objetoSeleccionado        = $objeto;
            $this->modalEquiparPocionAbierto = false;
            $this->pocionSeleccionada        = null;
        }
    }

    // Por si la bolsa quedó sin dibujar (la llama resources/js/app.js)
    public function redibujarBolsa()
    {
        $this->bolsaDibujada = null;
    }

    public function verPez($clave)
    {
        $this->pezAbierto = is_string($clave) && isset($this->personaje->peces[$clave]) ? $clave : null;
    }

    // Cortarlo para la Cocina o venderlo por oro: uno o todos los iguales
    public function usarPez($vender = false, $todos = false)
    {
        if (! $this->pezAbierto) {
            return;
        }
        $r = \App\Support\Cocina::usarPeces($this->personaje->id, $this->pezAbierto, (bool) $todos, (bool) $vender);
        $this->personaje = $this->personaje->fresh();
        if (isset($r['error'])) {
            $this->dispatch('error', ['message' => $r['error']]);
        } else {
            $cuantos = $r['peces'] === 1 ? '1 pez' : "{$r['peces']} peces";
            $this->dispatch('success', ['message' => isset($r['oro']) ? "Vendiste {$cuantos}: +" . number_format($r['oro'], 0, ',', '.') . ' de oro.' : "Cortaste {$cuantos}: +{$r['cortes']} cortes para la Cocina."]);
            $this->dispatch('statsActualizados');
        }
        if (! isset($this->personaje->peces[$this->pezAbierto])) {
            $this->pezAbierto = null;
        }
    }

    public function cerrarModal()
    {
        $this->objetoSeleccionado = null;
    }

    public function equiparObjeto($objetoId)
    {
        $objeto = $this->procesarObjeto($this->miObjeto($objetoId));
        if (! $objeto) {
            return;
        }

        // Reset mensaje error al intentar equipar
        $this->mensajeErrorEquipar = null;

        // NUEVO: No permitir equipar si el objeto está en venta
        if ($objeto->precio_venta) {
            $this->mensajeErrorEquipar = '❌ No podés equipar un objeto que está en venta.';
            return;
        }

        if ($this->personaje->nivel < ($objeto->nivel ?? 1)) {
            $this->mensajeErrorEquipar = '❌ No tenés el nivel necesario para equipar este objeto.';
            return;
        }

        // Solo se pide el nivel: con el Poder de Batalla ya no hay atributos para cumplir los requisitos de las partes
        $campoEquipadoId = match ($objeto->tipo) {
            'equipo' => 'equipo_id',
            'entrenamiento' => 'entrenamiento_id',
            'accesorio' => 'accesorio_id',
            // Si ya lo tenía puesto, no se mueve
            'joya' => in_array($objeto->id, [(int) $this->personaje->joya_id, (int) $this->personaje->joya2_id], true) ? null : $this->personaje->lugarParaAnillo() . '_id',
            default => \App\Support\Botin::es($objeto->tipo) ? "{$objeto->tipo}_id" : null,
        };

        if (! $campoEquipadoId) {
            return;
        }

        // Quitar stats de objeto anterior si hay
        if ($this->personaje->$campoEquipadoId) {
            $objetoAnterior = Objeto::find($this->personaje->$campoEquipadoId);
            if ($objetoAnterior && is_array($objetoAnterior->stats)) {
                foreach ($objetoAnterior->stats as $stat => $valor) {
                    if (isset($this->personaje->$stat)) {
                        $this->personaje->$stat -= $valor;
                    }
                }
            }
        }

        // Sumar stats del nuevo objeto
        foreach ($objeto->stats as $stat => $valor) {
            if (isset($this->personaje->$stat)) {
                $this->personaje->$stat += $valor;
            }
        }

        // Guardar objeto equipado
        $this->personaje->$campoEquipadoId = $objeto->id;
        $this->personaje->save();

        // "Mis personajes": el set queda desbloqueado recién cuando tiene las 3 partes de ese set equipadas a la vez
        $partesDelSet = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio']);
        $setCompleto = $objeto->origen_post_id
            && $partesDelSet->equipo?->origen_post_id === $objeto->origen_post_id
            && $partesDelSet->entrenamiento?->origen_post_id === $objeto->origen_post_id
            && $partesDelSet->accesorio?->origen_post_id === $objeto->origen_post_id;
        if ($setCompleto) {
    // Se mira la tabla del historial directo: la relación oculta a los personajes especiales y daba "no usado" → duplicado
    $yaUsado = \Illuminate\Support\Facades\DB::table('personaje_post_historial')
        ->where('personaje_id', $this->personaje->id)->where('post_id', $objeto->origen_post_id)->exists();
    if (! $yaUsado) {
        $this->personaje->postsUsados()->attach($objeto->origen_post_id);
    }
}

// Actualizar inventario y relaciones sin recargar todo el modelo
        $this->actualizarObjetos();
        $this->reloadInventario++;
        $this->personaje = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio']);

        $this->objetoSeleccionado = null;
        $this->dispatch('statsActualizados'); // el personaje y el poder del panel lateral
    }

    public function abrirModalTirarObjeto($objetoId)
    {
        $this->objetosSeleccionadosParaTirar = [];
        $this->objetoParaTirarId             = $objetoId;
        $this->objetoSeleccionado            = $this->procesarObjeto($this->miObjeto($objetoId));
        $this->modalTirarObjetosAbierto      = true;
    }

// Abre modal para tirar varios
    public function abrirModalTirarObjetosSeleccionados()
    {
        if (count($this->objetosSeleccionadosParaTirar) > 0) {
            $this->objetoSeleccionado       = null; // Asegurarte de que no quede el objeto de otro modal
            $this->modalTirarObjetosAbierto = true;
        }
    }

// Cerrar modal y limpiar todo
    public function cerrarModalTirarObjetos()
    {
        $this->modalTirarObjetosAbierto      = false;
        $this->objetoParaTirarId             = null;
        $this->objetoSeleccionado            = null;
        $this->objetosSeleccionadosParaTirar = []; // limpia selección múltiple también aquí
        $this->mensajeOroObtenido            = null;
    }

    public function calcularOroPorObjeto($objeto)
    {
        if (! $objeto) {
            return 0;
        }

        $nivel = $objeto->nivel ?? 1;
        return 10 + ($nivel * 2); // Ajustá la fórmula si querés otro valor
    }

// Confirmar tirar (uno o varios)
    public function confirmarTirarObjeto()
    {
        $oroGanado = 0;

        if ($this->objetoParaTirarId) {
            $objeto = $this->miObjeto($this->objetoParaTirarId);
            if (! $objeto) {
                return;
            }

            if ($this->personaje->objeto_consumible_id === $objeto->id) {
                $this->personaje->objeto_consumible_id = null;

                if (is_array($objeto->stats)) {
                    foreach ($objeto->stats as $stat => $valor) {
                        if (isset($this->personaje->$stat)) {
                            $this->personaje->$stat -= $valor;
                        }
                    }
                }
            }

            $oroGanado = $this->calcularOroPorObjeto($objeto);
            $this->personaje->oro += $oroGanado;
            $this->personaje->save();

            $objeto->delete();
            $this->objetoParaTirarId = null;
        } else {
            $oroGanado = $this->tirarObjetosSeleccionados(); // 🔑 Modificamos este para devolver el oro ganado
        }

        $this->mensajeOroObtenido       = "🪙 Obtuviste " . number_format($oroGanado, 0, ',', '.') . " de oro.";
        $this->modalTirarObjetosAbierto = false;
        $this->objetoSeleccionado       = null;
        $this->actualizarObjetos();
        $this->reloadInventario++;
    }
    public function tirarObjetoDesdeModal($objetoId)
    {
        $this->objetoParaTirarId = $objetoId;
        $this->confirmarTirarObjeto();
        $this->reloadInventario++;
    }

    // Las comidas iguales, todas juntas
    public function tirarIguales($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        if ($objeto?->tipo !== 'comida' || $objeto->precio_venta) {
            return;
        }
        $this->objetoParaTirarId = null;
        $this->objetosSeleccionadosParaTirar = [$objeto->id];
        $this->confirmarTirarObjeto();
    }

    // Admin: marcar para tirar todo lo del inventario (lo equipado y lo que está en venta no), o desmarcar todo
    public function seleccionarTodoParaTirar()
    {
        if (! auth()->user()?->isAdmin()) {
            return;
        }
        $pj = $this->personaje;
        $sueltos = Objeto::with('post')->where('personaje_id', $pj->id)
            ->whereNotIn('id', $pj->idsEquipados())
            ->where(fn ($q) => $q->whereNull('precio_venta')->orWhere('precio_venta', 0))->get();
        $this->objetosSeleccionadosParaTirar = $this->pilas($sueltos)->map(fn ($pila) => (string) $pila['objeto']->id)->all();
    }

    public function deseleccionarTodoParaTirar()
    {
        $this->objetosSeleccionadosParaTirar = [];
    }

    public function tirarObjetosSeleccionados()
    {
        if (empty($this->objetosSeleccionadosParaTirar)) {
            return 0;
        }

        $oroTotal = 0;

        foreach ($this->marcados() as $objeto) {
            if ($objeto) {
                if ($this->personaje->objeto_consumible_id === $objeto->id) {
                    $this->personaje->objeto_consumible_id = null;

                    if (is_array($objeto->stats)) {
                        foreach ($objeto->stats as $stat => $valor) {
                            if (isset($this->personaje->$stat)) {
                                $this->personaje->$stat -= $valor;
                            }
                        }
                    }
                }

                $oroTotal += $this->calcularOroPorObjeto($objeto);
                $objeto->delete();
            }
        }

        $this->personaje->oro += $oroTotal;
        $this->personaje->save();

        $this->objetosSeleccionadosParaTirar = [];
        $this->modalTirarObjetosAbierto      = false;

        $this->actualizarObjetos();

        $this->reloadInventario++;

        return $oroTotal; // 🔑 Ahora devuelve el total de oro ganado

    }

    public function abrirModalDesequipar($tipo)
    {
        $this->tipoDesequipar = $tipo;

        switch ($tipo) {
            case 'equipo':
                $this->objetoADesequipar = $this->personaje->equipo;
                break;
            case 'entrenamiento':
                $this->objetoADesequipar = $this->personaje->entrenamiento;
                break;
            case 'accesorio':
                $this->objetoADesequipar = $this->personaje->accesorio;
                break;
            case 'joya':
            case 'joya2':
                if (! $this->objetoADesequipar = $this->personaje->$tipo) {
                    return;
                }
                break;
            default:
                if (! \App\Support\Botin::es($tipo) || ! $this->personaje->$tipo) {
                    return;
                }
                $this->objetoADesequipar = $this->personaje->$tipo;
        }

        $this->modalDesequiparAbierto = true;
    }

    // Click derecho o arrastrar hasta el personaje (resources/js/app.js): equipa sin abrir la tarjeta, con las mismas reglas
    public function equiparRapido($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        if (! $objeto) {
            return;
        }
        if ($objeto->tipo === 'cofre') {
            $this->mostrarOpciones($objetoId); // no se equipa: se abre desde su tarjeta
            return;
        }
        if ($objeto->tipo === 'comida') {
            // Se come, salvo que se pierda lo que queda de otra: ahí se abre su tarjeta, que lo avisa
            $activa = \App\Support\Cocina::activa($this->personaje->fresh());
            $activa && $activa['clave'] !== ($objeto->stats['comida'] ?? null) || $objeto->precio_venta ? $this->mostrarOpciones($objetoId) : $this->comer($objetoId);
            return;
        }

        if ($objeto->pocion || $objeto->tipo === 'pocion') {
            $this->mensajeErrorEquiparPocion = null;
            $this->pocionSeleccionada = $this->procesarObjeto($objeto);
            $this->equiparPocion();
            $error = $this->mensajeErrorEquiparPocion;
            $this->mensajeErrorEquiparPocion = $this->pocionSeleccionada = null;
        } else {
            $this->equiparObjeto($objetoId);
            $error = $this->mensajeErrorEquipar;
            $this->mensajeErrorEquipar = null;
        }
        if ($error) {
            $this->dispatch('error', ['message' => trim(str_replace('❌', '', $error))]);
            return;
        }
        $this->dispatch('statsActualizados');
    }

    public function comer($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        $r = \App\Support\Cocina::comer($this->personaje->id, (string) ($objeto?->stats['comida'] ?? ''), (int) $objetoId);
        if (isset($r['error'])) {
            $this->dispatch('error', ['message' => $r['error']]);
        } else {
            $this->dispatch('success', ['message' => "Comiste: {$r['nombre']}. ¡Ya está haciendo efecto!"]);
            $this->dispatch('statsActualizados');
        }
        $this->cerrarModal();
        $this->actualizarObjetos();
    }

    // Lo mismo al revés: click derecho en una ranura o arrastrar lo puesto hasta la bolsa
    public function desequiparRapido($lugar)
    {
        if ($lugar === 'pocion') {
            $this->desequiparPocion();
            $this->dispatch('statsActualizados');
        } elseif ($lugar === 'recurso') {
            $this->desequiparPocionRecurso();
        } elseif (in_array($lugar, Personaje::LUGARES_EQUIPO, true) && $this->personaje->$lugar) {
            $this->tipoDesequipar = $lugar;
            $this->confirmarDesequipar();
        }
    }

    public function cerrarModalDesequipar()
    {
        $this->modalDesequiparAbierto = false;
        $this->tipoDesequipar         = null;
    }

    protected function desequiparEquipoReal()
    {
        if ($this->personaje->equipo) {
            if (is_array($this->personaje->equipo->stats)) {
                foreach ($this->personaje->equipo->stats as $stat => $valor) {
                    if (isset($this->personaje->$stat)) {
                        $this->personaje->$stat -= $valor;
                    }
                }
            }
            $this->personaje->equipo_id = null;
            $this->personaje->save();
            $this->personaje = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio']);
            $this->actualizarObjetos();
        }
    }

    protected function desequiparEntrenamientoReal()
    {
        if ($this->personaje->entrenamiento) {
            if (is_array($this->personaje->entrenamiento->stats)) {
                foreach ($this->personaje->entrenamiento->stats as $stat => $valor) {
                    if (isset($this->personaje->$stat)) {
                        $this->personaje->$stat -= $valor;
                    }
                }
            }
            $this->personaje->entrenamiento_id = null;
            $this->personaje->save();
            $this->personaje = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio']);
            $this->actualizarObjetos();

        }
    }

    protected function desequiparAccesorioReal()
    {
        if ($this->personaje->accesorio) {
            if (is_array($this->personaje->accesorio->stats)) {
                foreach ($this->personaje->accesorio->stats as $stat => $valor) {
                    if (isset($this->personaje->$stat)) {
                        $this->personaje->$stat -= $valor;
                    }
                }
            }
            $this->personaje->accesorio_id = null;
            $this->personaje->save();
            $this->personaje = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio']);
            $this->actualizarObjetos();
        }
    }
    public function confirmarDesequipar()
    {
        if (! $this->tipoDesequipar) {
            return;
        }

        switch ($this->tipoDesequipar) {
            case 'equipo':
                $this->desequiparEquipoReal();
                break;
            case 'entrenamiento':
                $this->desequiparEntrenamientoReal();
                break;
            case 'accesorio':
                $this->desequiparAccesorioReal();
                break;
            case 'joya':
            case 'joya2':
                $this->personaje->{$this->tipoDesequipar . '_id'} = null;
                $this->personaje->save();
                $this->personaje = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio', 'joya']);
                $this->actualizarObjetos();
                break;
            default:
                if (\App\Support\Botin::es($this->tipoDesequipar)) {
                    $this->personaje->{$this->tipoDesequipar . '_id'} = null;
                    $this->personaje->save();
                    $this->personaje = $this->personaje->fresh(['equipo', 'entrenamiento', 'accesorio', 'joya']);
                    $this->actualizarObjetos();
                }
        }

        $this->cerrarModalDesequipar();
        $this->reloadInventario++;
        $this->dispatch('statsActualizados'); // el personaje y el poder del panel lateral
    }

    public function abrirModalGuardarOro()
    {
        $this->modalGuardarOroAbierto = true;
    }

    public function cerrarModalGuardarOro()
    {
        $this->modalGuardarOroAbierto = false;
    }

    public function guardarOro()
    {
        $cantidad = intval($this->oroAGuardar);

        if ($cantidad > 0 && $cantidad <= $this->personaje->oro) {
            $this->personaje->oro_guardado += $cantidad;
            $this->personaje->oro -= $cantidad;
            $this->personaje->save();
            $this->personaje->refresh();
        }

        $this->oroAGuardar            = 0;
        $this->modalGuardarOroAbierto = false;
        $this->dispatch('refreshComponent');
    }

    public function retirarOro()
    {
        $cantidad = intval($this->oroARetirar);

        if ($cantidad > 0 && $cantidad <= $this->personaje->oro_guardado) {
            $this->personaje->oro_guardado -= $cantidad;
            $this->personaje->oro += $cantidad;
            $this->personaje->save();
            $this->personaje->refresh();
        }

        $this->oroARetirar            = 0;
        $this->modalGuardarOroAbierto = false;
        $this->dispatch('refreshComponent');
    }

    // Pone en venta un objeto o una poción, en oro o en esmeraldas, o le cambia el precio si ya lo estaba
    public function venderObjeto($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        $precio = filter_var($this->precioVenta, FILTER_VALIDATE_INT);
        $error = match (true) {
            ! $objeto => 'Objeto no encontrado.',
            $objeto->tipo === 'cofre' => 'Los cofres no se pueden vender.',
            $objeto->esExclusivo() => 'Este equipo es solo tuyo: no se puede vender.',
            in_array($objeto->id, $this->personaje->fresh()->idsEquipados()) => 'Lo tenés puesto: desequipalo antes de venderlo.',
            ! $precio || $precio < 1 || $precio > Objeto::PRECIO_MAXIMO => 'Poné un precio entero, de 1 a ' . number_format(Objeto::PRECIO_MAXIMO, 0, ',', '.') . '.',
            ! isset(Objeto::MONEDAS[$this->monedaVenta]) => 'Elegí si lo vendés por oro o por esmeraldas.',
            default => null,
        };
        if ($error) {
            $this->mensajeErrorEquipar = $this->mensajeErrorEquiparPocion = $error;
            return;
        }

        $objeto->update(['precio_venta' => $precio, 'moneda_venta' => $this->monedaVenta]);
        $this->dispatch('success', ['message' => "{$objeto->nombre} está en venta por {$objeto->textoPrecio()}."]);
        $this->trasVenta();
    }

    // Al abrir un objeto: si está en venta, el formulario arranca con su precio
    private function cargarPrecio(Objeto $objeto): void
    {
        $this->precioVenta = $objeto->precio_venta ?: null;
        $this->monedaVenta = $objeto->precio_venta ? $objeto->moneda_venta : 'oro';
    }

    private function trasVenta(): void
    {
        $this->precioVenta = null;
        $this->monedaVenta = 'oro';
        $this->cerrarModal();
        $this->cerrarModalEquiparPocion();
        $this->actualizarObjetos();
        $this->reloadInventario++;
    }

    public function quitarVentaObjeto($objetoId)
    {
        $objeto = $this->miObjeto($objetoId);
        if (! $objeto) {
            $this->dispatch('error', ['message' => 'Objeto no encontrado']);
            return;
        }

        $objeto->precio_venta = null;
        $objeto->save();

        $this->dispatch('success', ['message' => 'Objeto retirado de la venta']);
        $this->trasVenta();
    }

    public function render()
    {
        $puestos = array_map('intval', $this->personaje->idsEquipados());
        $objetos = Objeto::where('personaje_id', $this->personaje->id)->orderBy('id')->get()->whereNotIn('id', $puestos)->values();
        $pilas   = $objetos->groupBy(fn ($objeto) => $objeto->pila());

        // La bolsa se arma y se manda solo si cambió algo de lo que muestra
        $peces   = \App\Support\Cocina::peces($this->personaje);
        $huella = md5(json_encode([$objetos->map(fn ($o) => array_diff_key($o->getRawOriginal(), ['updated_at' => 1])), $this->personaje->peces, $this->personaje->capacidadInventario()]));
        // Solo si el navegador avisa que sabe conservarla: una pestaña abierta desde antes de una actualización puede no saber
        $cambio = $huella !== $this->bolsaDibujada || ! request()->hasHeader('X-Conserva-Bolsa');
        $this->bolsaDibujada = $huella;
        if ($cambio) {
            $objetos->load('post:id,titulo,nivel,tipo');
        }
        // Lo marcado que ya no está en la bolsa (se equipó, se vendió) deja de contar
        if ($this->objetosSeleccionadosParaTirar) {
            $this->objetosSeleccionadosParaTirar = array_values(array_intersect((array) $this->objetosSeleccionadosParaTirar, $pilas->map(fn ($iguales) => (string) $iguales->first()->id)->all()));
        }
        $abierto = $this->pocionSeleccionada ?? $this->objetoSeleccionado;

        return view('livewire.inventario', [
            // Sets para la herramienta de admin (agregarse partes)
            'setsAdmin'          => $this->modalAgregarParteAbierto ? Post::conRivales()->where('es_enemigo', '!=', Post::BESTIA)->orderBy('nivel')->orderBy('titulo')->get(['id', 'titulo', 'nivel', 'imagen', 'tipo', 'es_enemigo']) : collect(),
            'personaje'          => $this->personaje,
            'objetoEquipado'     => $this->objetoEquipado,
            'objetoSeleccionado' => $this->objetoSeleccionado,
            'bolsa'              => $cambio ? $this->pilas($objetos) : null,
            'huellaBolsa'        => $huella,
            'peces'              => $peces,
            'cantidadGuardados'  => $pilas->count() + count($peces),
            'igualesAbierto'     => $abierto ? max(1, ($pilas[$abierto->pila()] ?? collect())->count()) : 1,
            'cantidadMarcados'   => $this->modalTirarObjetosAbierto && ! $this->objetoParaTirarId ? $this->marcados()->count() : 0,
            'oroGuardado'        => $this->personaje->oro_guardado,
            'clan'               => $this->clan,
        ]);
    }

}
