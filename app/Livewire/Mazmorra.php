<?php

namespace App\Livewire;

use App\Models\Caza;
use App\Models\Mazmorra as MazmorraModelo;
use App\Models\Personaje;
use App\Models\Post;
use Livewire\Component;

// Mazmorra: elegir dificultad, pelear contra 4 enemigos y el jefe gastando energía (ver App\Models\Mazmorra)
class Mazmorra extends Component
{
    public $personajeId;
    // El premio abierto para verlo: [rival, premio] (ver ficha)
    public ?array $viendo = null;

    public function mount($personaje)
    {
        $this->personajeId = $personaje->id;
    }

    private function personaje(): ?Personaje
    {
        $personaje = Personaje::with('estadosTemporales')->find($this->personajeId);
        return $personaje && $personaje->user_id === auth()->id() ? $personaje : null;
    }

    public function elegir($dificultad)
    {
        if (! $personaje = $this->personaje()) {
            return;
        }
        if ($personaje->nivel < MazmorraModelo::NIVEL_MINIMO) {
            $this->dispatch('error', ['message' => 'Necesitás nivel ' . MazmorraModelo::NIVEL_MINIMO . ' para entrar a la Mazmorra.']);
            return;
        }
        if (! isset(MazmorraModelo::DIFICULTADES[$dificultad])) {
            return;
        }
        $mazmorra = MazmorraModelo::de($personaje->id);
        if ($mazmorra->enCurso()) {
            $this->dispatch('error', ['message' => 'Ya estás en una mazmorra. Terminala o abandonala para elegir otra.']);
            return;
        }
        $mazmorra->empezar($personaje, $dificultad);
        $this->viendo = null;
    }

    // Pelear con el rival que toca: gasta la energía y abre la pelea
    public function pelear()
    {
        if (! $personaje = $this->personaje()) {
            return;
        }
        $mazmorra = MazmorraModelo::de($personaje->id);
        $rival = $mazmorra->enCurso() ? $mazmorra->rivalActual() : null;
        if (! $rival) {
            return;
        }
        if ($mazmorra->energia < MazmorraModelo::ENERGIA_POR_PELEA) {
            $this->dispatch('error', ['message' => '⚡ No te alcanza la energía. Se recarga mañana, o comprá +' . MazmorraModelo::ENERGIA_COMPRA . '.']);
            return;
        }
        if ($motivo = $this->motivoBloqueo($personaje)) {
            $this->dispatch('error', ['message' => $motivo]);
            return;
        }

        $mazmorra->energia -= MazmorraModelo::ENERGIA_POR_PELEA;
        $mazmorra->en_pelea = true;
        $mazmorra->save();

        $personaje->enemigo_actual_id = $rival['post_id'];
        $personaje->save();

        session([
            'enemigo'        => ['id' => $rival['post_id']],
            'combate_activo' => true,
        ]);

        $this->dispatch('cambiarSeccion', nuevaSeccion: 'inicio');
    }

    // +100 de energía por esmeraldas, una vez por día
    public function comprarEnergia()
    {
        if (! $personaje = $this->personaje()) {
            return;
        }
        $mazmorra = MazmorraModelo::de($personaje->id);
        if (! $mazmorra->puedeComprar()) {
            $this->dispatch('error', ['message' => 'Ya compraste energía hoy. Mañana podés volver a comprar.']);
            return;
        }
        // Descuento atómico: solo si le alcanzan las esmeraldas
        $pagado = Personaje::whereKey($personaje->id)->where('diamante', '>=', MazmorraModelo::PRECIO_COMPRA)
            ->decrement('diamante', MazmorraModelo::PRECIO_COMPRA);
        if (! $pagado) {
            $this->dispatch('error', ['message' => 'Necesitás ' . number_format(MazmorraModelo::PRECIO_COMPRA, 0, ',', '.') . ' esmeraldas.']);
            return;
        }
        $mazmorra->energia += MazmorraModelo::ENERGIA_COMPRA;
        $mazmorra->compra_dia = MazmorraModelo::hoy();
        $mazmorra->save();

        $this->dispatch('success', ['message' => '⚡ +' . MazmorraModelo::ENERGIA_COMPRA . ' de energía.']);
        $this->dispatch('statsActualizados');
    }

    // Deja la mazmorra en curso (para elegir otra dificultad); la energía gastada no vuelve
    public function abandonar()
    {
        if (! $personaje = $this->personaje()) {
            return;
        }
        $mazmorra = MazmorraModelo::de($personaje->id);
        if ($mazmorra->en_pelea) {
            $this->dispatch('error', ['message' => 'Terminá tu pelea antes de abandonar.']);
            return;
        }
        $mazmorra->fill(['dificultad' => null, 'rivales' => null, 'paso' => 0])->save();
        $this->viendo = null;
    }

    public function verPremio(string $rival, string $premio)
    {
        $this->viendo = [$rival, $premio];
    }

    public function cerrarPremio()
    {
        $this->viendo = null;
    }

    // Mismas restricciones que Torre y Misiones
    private function motivoBloqueo(Personaje $personaje): ?string
    {
        if ($personaje->estaEntrenando()) {
            return Personaje::MENSAJE_ENTRENANDO;
        }
        if ($estado = $personaje->estadoQueBloquea('pelear')) {
            return "No podés pelear porque estás $estado.";
        }
        if ($personaje->viajando_hasta && now()->lt($personaje->viajando_hasta)) {
            return 'Estás viajando. Peleá cuando llegues.';
        }
        if ($personaje->fin_exploracion && now()->lt($personaje->fin_exploracion)) {
            return $personaje->exploracion_duracion > 0
                ? 'Estás de expedición. Terminá la expedición antes de pelear.'
                : 'Te estás recuperando. Esperá para pelear.';
        }
        if ($personaje->enemigo_actual_id || (session('combate_activo') === true && session()->has('enemigo'))) {
            return 'Terminá tu combate actual antes de pelear.';
        }
        if (Caza::activaDe($personaje->id)) {
            return 'Tenés una caza en curso. Terminala antes de pelear.';
        }

        return null;
    }

    // Los rivales que se muestran: antes de entrar, el jefe de cada dificultad; adentro, el que toca y el jefe del final.
    // [clave => ficha]; la clave es la dificultad, 'actual' o 'jefe'
    private function fichas(Personaje $personaje, MazmorraModelo $mazmorra): \Illuminate\Support\Collection
    {
        $mazmorras = $mazmorra->enCurso()
            ? ['actual' => $mazmorra] + ($mazmorra->esJefe() ? [] : ['jefe' => (clone $mazmorra)->fill(['paso' => MazmorraModelo::ENEMIGOS])])
            : array_map(fn ($dificultad) => $mazmorra->conJefeDe($personaje, $dificultad), array_combine($claves = array_keys(MazmorraModelo::DIFICULTADES), $claves));
        $posts = Post::conRivales()->with('poderesRival')->whereIn('id', collect($mazmorras)->map(fn ($m) => $m->rivalActual()['post_id'] ?? null)->filter())->get()->keyBy('id');

        return collect($mazmorras)->map(function (MazmorraModelo $m, string $clave) use ($posts, $personaje) {
            $rival = $m->rivalActual();
            if (! $post = $posts[$rival['post_id'] ?? 0] ?? null) {
                return null;
            }
            $forja = $m->forjaRival($m->paso, (int) $post->nivel);

            return [
                'clave'     => $clave,
                'post'      => $post,
                'escenario' => $rival['escenario'] ?? null,
                'jefe'      => $m->esJefe(),
                'titulo'    => $m->esJefe() ? 'Jefe · ' . $m->datosDificultad()['nombre'] : 'Enemigo ' . ($m->paso + 1) . ' de ' . MazmorraModelo::ENEMIGOS,
                'forja'     => $forja,
                'stats'     => Explorar::statsRivalMisionTorre($post, $m->lugarRival(), $forja, $m->factorStats()),
                'premios'   => \App\Support\PremiosMazmorra::de($m, (int) $post->nivel, (int) $personaje->nivel, $forja),
            ];
        })->filter();
    }

    public function render()
    {
        $personaje = Personaje::find($this->personajeId);
        $mazmorra = MazmorraModelo::de($this->personajeId);
        $fichas = $this->fichas($personaje, $mazmorra);
        [$rival, $premio] = array_pad(array_values($this->viendo ?? []), 2, null);
        $premios = is_string($rival) ? $fichas[$rival]['premios'] ?? null : null;

        return view('livewire.mazmorra', [
            'personaje'    => $personaje,
            'mazmorra'     => $mazmorra,
            'fichas'       => $fichas,
            'fotos'        => $mazmorra->enCurso() ? Post::conRivales()->whereIn('id', collect($mazmorra->rivales)->pluck('post_id'))->get(['id', 'titulo', 'imagen'])->keyBy('id') : collect(),
            'abierto'      => $premios && is_string($premio) ? ($premios['seguros'] + $premios['uno'] + $premios['botin'])[$premio] ?? null : null,
            'poderYo'      => \App\Support\PoderBatalla::total($personaje->statsDeCombate()),
            'gifYo'        => $personaje->postDeCombate()?->gif ?? $personaje->post?->gif,
            'recuperacion' => $personaje->segundosRecuperacion(),
        ]);
    }
}
