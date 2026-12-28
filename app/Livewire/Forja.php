<?php

namespace App\Livewire;

use App\Models\Personaje;
use App\Models\Poder;
use App\Support\Herreria;
use Livewire\Component;

// Pantalla de la Herrería: forja (+0 a +100), pasar el + a otro objeto, fusión de poderes y destruir objetos. Las reglas y los costos están en App\Support\Herreria
class Forja extends Component
{
    public $personajeId;
    public $parteId = null; // forja
    public $setId = null;   // fusión
    public $pasaDe = null;  // pasar +: el que lo da y el que lo recibe
    public $pasaA = null;
    const PESTANAS = ['forja' => 'Forja', 'pasar' => 'Pasar +', 'fusion' => 'Fusión de poderes', 'destruir' => 'Destruir'];
    public $pestana = 'forja'; // una de PESTANAS
    public $inversion = 'normal';
    public $niveles = 1; // cuántos + subir de una
    public $piedra = false; // usar las piedras protectoras
    public $ultimo = null; // lo que pasó en el último intento: ['resultado', 'mensaje']

    public function mount($personaje)
    {
        $this->personajeId = $personaje->id;
    }

    public function elegirSet($postId)
    {
        $this->setId  = (int) $postId;
        $this->ultimo = null;
    }

    public function elegirParte($objetoId)
    {
        $this->parteId = (int) $objetoId;
        $this->ultimo  = null;
    }

    public function elegirPasaDe($objetoId)
    {
        $this->pasaDe = (int) $objetoId;
        $this->pasaA  = null;
        $this->ultimo = null;
    }

    public function elegirPasaA($objetoId)
    {
        $this->pasaA  = (int) $objetoId;
        $this->ultimo = null;
    }

    // $de, $a y $esperado vienen del botón: es lo que se vio al confirmar
    public function pasar($de, $a, $esperado)
    {
        $recibe = Herreria::partes($this->personaje())->firstWhere('id', (int) $a);
        $antes  = $recibe ? $this->piezas([$recibe]) : '';
        $resultado = Herreria::pasar((int) $this->personajeId, (int) $de, (int) $a, (int) $esperado);
        if ($recibe && $resultado['resultado'] === 'exito') {
            $recibe->refresh();
            $this->animar($resultado, $antes, $this->piezas([$recibe]), "¡+{$recibe->forja}!", (int) $recibe->forja);
            $this->pasaDe = $this->pasaA = null;
        }
        $this->terminar($resultado);
    }

    public function elegirPestana($pestana)
    {
        $this->pestana = isset(self::PESTANAS[$pestana]) ? $pestana : 'forja';
        $this->ultimo  = null;
    }

    public function elegirInversion($inversion)
    {
        $this->inversion = isset(Herreria::FORJA_INVERSION[$inversion]) ? $inversion : 'normal';
    }

    public function elegirNiveles($niveles)
    {
        $this->niveles = max(1, min(Herreria::FORJA_MAX, (int) $niveles));
        $this->ultimo  = null;
    }

    // $niveles y $piedra vienen del botón: es lo que se vio al confirmar
    public function forjar($esperado, $niveles = 1, $piedra = false)
    {
        $parte = Herreria::partes($this->personaje())->firstWhere('id', (int) $this->parteId);
        $antes = $parte ? $this->piezas([$parte]) : '';
        $resultado = Herreria::forjar((int) $this->personajeId, (int) $this->parteId, $this->inversion, (int) $esperado, max(1, (int) $niveles), (bool) $piedra);

        // La animación muestra la pieza como estaba y, si no se rompió, como quedó
        if ($parte && $resultado['resultado'] !== 'error') {
            $queda = $resultado['resultado'] === 'roto' ? null : $parte->fresh();
            $this->animar($resultado, $antes, $queda ? $this->piezas([$queda]) : '', match (true) {
                $resultado['resultado'] === 'roto'     => '¡Se rompió!',
                $resultado['resultado'] === 'exito'    => "¡+{$queda->forja}!",
                ! empty($resultado['salvada'])         => '¡Se salvó!',
                $queda->forja > (int) $esperado        => "Se frenó en +{$queda->forja}",
                default                                => 'Falló',
            }, (int) $queda?->forja);
        }
        $this->terminar($resultado);
    }

    public function fusionar()
    {
        $set = Herreria::sets($this->personaje())->get((int) $this->setId);
        $piezas = $set ? $this->piezas($set['partes']) : '';
        $resultado = Herreria::fusionar((int) $this->personajeId, (int) $this->setId, $this->inversion);

        if ($set && $resultado['resultado'] !== 'error') {
            $tocaron  = $resultado['poderes'] ?? [];
            $posibles = Herreria::poderesPosibles($set['post']->tipo)->shuffle()->take(14); // los que van pasando mientras se fusiona
            $this->animar($resultado, $piezas, $piezas, match (count($tocaron)) {
                0       => 'Falló',
                1       => '¡Poder obtenido!',
                default => '¡' . count($tocaron) . ' poderes!',
            }, 0, [
                'pasan'   => $posibles->map(fn ($p) => $this->iconoPoder($p->nombre, $p->imagen))->filter()->values()->all(),
                'tocaron' => array_map(fn ($p) => ['nombre' => $p['nombre'], 'descripcion' => $p['descripcion'], 'icono' => $this->iconoPoder($p['nombre'], $p['imagen'])], $tocaron),
            ]);
        }
        $this->terminar($resultado);
    }

    public function destruir($ids)
    {
        $resultado = Herreria::destruir((int) $this->personajeId, array_filter((array) $ids, 'is_numeric'));
        $mejor = $resultado['mejor'] ?? null;
        unset($resultado['mejor']); // es el modelo: no puede quedar guardado en $ultimo
        if ($mejor) {
            // La animación de romperse, con lo que recibió
            $this->animar(['resultado' => 'roto'] + $resultado, $this->piezas([$mejor]), '', empty($resultado['gemas']) ? '¡Destruido!' : '¡Salieron gemas!', 0);
        }
        $this->terminar($resultado);
    }

    private function personaje(): Personaje
    {
        return Personaje::where('user_id', auth()->id())->findOrFail($this->personajeId);
    }

    private function piezas($piezas): string
    {
        return view('livewire.partials.forja-piezas', ['piezas' => $piezas])->render();
    }

    private function iconoPoder(?string $nombre, ?string $imagen): ?string
    {
        $archivo = Poder::archivoIcono($nombre, $imagen);

        return $archivo ? asset('images/poderes/' . $archivo) : null;
    }

    // La recibe resources/js/forja.js. $fusion: los íconos de los poderes que pasan y los que tocaron
    private function animar(array $resultado, string $antes, string $despues, string $titulo, int $forja, ?array $fusion = null): void
    {
        $this->dispatch('forja-animacion', resultado: $resultado['resultado'], titulo: $titulo, mensaje: $resultado['mensaje'],
            antes: $antes, despues: $despues, forja: $forja, fusion: $fusion);
    }

    private function terminar(array $resultado): void
    {
        $this->ultimo = $resultado;
        if ($resultado['resultado'] === 'roto') {
            $this->parteId = null;
        }
        // El panel de al lado muestra el oro, las esmeraldas, el poder y los poderes
        if ($resultado['resultado'] !== 'error') {
            $this->dispatch('statsActualizados');
        }
    }

    public function render()
    {
        $personaje = $this->personaje();
        $esFusion  = $this->pestana === 'fusion';
        $destruibles = $this->pestana === 'destruir' ? Herreria::destruibles($personaje) : collect();

        // Pasar +: quién lo puede dar y, elegido uno, quién lo puede recibir
        $todas  = $this->pestana === 'pasar' ? Herreria::partes($personaje) : collect();
        $dan    = Herreria::puedenPasar($todas);
        $da     = $dan->firstWhere('id', $this->pasaDe) ?? $dan->first();
        $reciben = $da ? Herreria::reciben($todas, $da) : collect();
        $recibe = $reciben->firstWhere('id', $this->pasaA) ?? $reciben->first();
        $this->pasaDe = $da?->id;
        $this->pasaA  = $recibe?->id;

        $sets = $esFusion ? Herreria::sets($personaje) : collect();
        $set  = $sets->get($this->setId) ?? $sets->first();
        $this->setId = $set ? $set['post']->id : null;

        $partes = $this->pestana !== 'forja' ? collect() : Herreria::partes($personaje);
        $parte  = $partes->firstWhere('id', $this->parteId) ?? $partes->first();
        $this->parteId = $parte?->id ?? $this->parteId;

        // Los + que faltan para el tope pueden ser menos que los elegidos
        $subir = $parte ? max(1, min((int) $this->niveles, Herreria::FORJA_MAX - (int) $parte->forja)) : 1;

        $cuentas = $parte && ! $set ? Herreria::inversiones((int) $parte->forja, $subir) : [];
        if ($set) {
            foreach (Herreria::FUSION_INVERSION as $clave => $datos) {
                $cuentas[$clave] = ['nombre' => $datos['nombre']] + Herreria::fusion((int) $set['post']->nivel, $clave);
            }
        }
        // La que había elegido puede no aparecer para esta pieza: queda la mejor de las que hay
        if ($cuentas && ! isset($cuentas[$this->inversion])) {
            $this->inversion = array_key_last($cuentas);
        }

        // Los poderes que le pueden tocar al set
        $posibles = $set ? Herreria::poderesPosibles($set['post']->tipo) : collect();

        return view('livewire.forja', compact('dan', 'da', 'reciben', 'recibe', 'destruibles', 'posibles', 'personaje', 'sets', 'set', 'partes', 'parte', 'cuentas', 'subir'));
    }
}
