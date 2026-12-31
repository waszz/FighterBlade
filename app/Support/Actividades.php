<?php

namespace App\Support;

use App\Livewire\Explorar;
use App\Models\NotificacionJuego;
use App\Models\Personaje;
use Illuminate\Support\Facades\DB;

// Trabajos y profesiones (sección Actividades): cosas para hacer mientras se entrena. Un trabajo a la vez, con un tope de horas por día.
// No tocan el entrenamiento ni piden nivel ni poder: lo que rinden depende del nivel de la profesión.
// Dan lo que ya se usa (gemas y piedras en la Herrería, hierbas para pociones, peces para la Cocina, hallazgos para la colección, y
// cofres, pociones y botín al inventario). Todo se sortea y se cobra acá, con la fila del personaje trabada
class Actividades
{
    const MINUTOS_POR_DIA = 480;
    const NIVEL_MAXIMO = 50;

    // Desde qué nivel de la profesión es cada rango
    const RANGOS = [1 => 'Principiante', 5 => 'Aprendiz', 12 => 'Oficial', 22 => 'Experto', 35 => 'Maestro'];

    // Los trabajos de todas las profesiones: rango (0 a 4) que piden y cuánto mejor pagan la hora
    const TRABAJOS = [
        ['minutos' => 30,  'rango' => 0, 'calidad' => 1.0],
        ['minutos' => 120, 'rango' => 0, 'calidad' => 1.0],
        ['minutos' => 240, 'rango' => 1, 'calidad' => 1.15],
        ['minutos' => 480, 'rango' => 2, 'calidad' => 1.3],
        ['minutos' => 240, 'rango' => 3, 'calidad' => 1.7],
        ['minutos' => 480, 'rango' => 4, 'calidad' => 2.2],
    ];
    // Uno por día entre todas las profesiones, aparte del tope de horas
    const ENCARGO = ['minutos' => 180, 'rango' => 2, 'calidad' => 2.0];
    const ENCARGO_EXP = 1.5;
    const ENCARGO_RARO = 25; // % de que traiga lo poco frecuente
    const ENCARGO_FONDO = 10; // y las esmeraldas del pescador

    // % más que se consigue por cada nivel de la profesión: hasta el nivel 10 y después (ahí ya pagan más los trabajos de los rangos)
    const BONUS_POR_NIVEL = 10;
    const BONUS_NIVEL_ALTO = 2;
    const NIVEL_ALTO = 10;
    const VARIACION = 25;        // lo que sale va de -25% a +25%
    const ESMERALDAS = 15;       // las que consiguen a veces el comerciante y el pescador

    // rinde: por hora de trabajo de calidad 1. raro, y fondo en el pescador: [qué, % por hora, cómo se cuenta]. mascota: la habilidad de exploración que ayuda
    const PROFESIONES = [
        'herrero' => [
            'nombre' => 'Ayudante de herrero', 'color' => 'orange', 'mascota' => 'mineral', 'texto' => 'Conseguís gemas para forjar en la Herrería.',
            'rinde' => ['gemas' => 0.7, 'oro' => 60], 'raro' => ['piedra', 1.5, 'una piedra protectora'],
            'trabajos' => ['Avivar el fuego', 'Limpiar minerales', 'Afilar espadas', 'Turno en la fragua', 'Templar acero fino', 'Forjar para el rey'], 'encargo' => 'La armadura del capitán',
        ],
        'pescador' => [
            'nombre' => 'Pescador', 'color' => 'sky', 'mascota' => 'criatura', 'texto' => 'Los peces van a tu inventario: los cortás para cocinar comidas y pociones, o los vendés. También completás la colección.',
            'rinde' => ['peces' => 0.8, 'oro' => 60], 'raro' => ['cofre', 1.5, 'un cofre hundido'], 'fondo' => ['esmeraldas', 1.5, self::ESMERALDAS . ' esmeraldas del fondo del mar'],
            'trabajos' => ['Pescar en la orilla', 'Tirar las redes', 'Salir en bote', 'Jornada en alta mar', 'Pesca nocturna', 'Aguas profundas'], 'encargo' => 'El banquete del puerto',
        ],
        'alquimista' => [
            'nombre' => 'Alquimista', 'color' => 'green', 'mascota' => 'hierbas', 'texto' => 'Juntás hierbas para preparar pociones en la Cocina.',
            'rinde' => ['hierbas' => 1.3, 'oro' => 60], 'raro' => ['pocion', 2, 'una Poción de Poder'],
            'trabajos' => ['Moler raíces', 'Juntar hierbas', 'Cuidar el caldero', 'Destilar toda la noche', 'Cultivar flores raras', 'La gran destilación'], 'encargo' => 'El remedio urgente',
        ],
        'comerciante' => [
            'nombre' => 'Comerciante', 'color' => 'yellow', 'mascota' => 'cofre', 'texto' => 'Hacés encargos y ganás oro.',
            'rinde' => ['oro' => 240], 'raro' => ['esmeraldas', 2, self::ESMERALDAS . ' esmeraldas'],
            'trabajos' => ['Llevar un paquete', 'Atender el puesto', 'Regatear en la feria', 'Cuidar una caravana', 'Negociar con nobles', 'La ruta de la seda'], 'encargo' => 'Una entrega secreta',
        ],
        'explorador' => [
            'nombre' => 'Explorador', 'color' => 'teal', 'mascota' => 'coleccion', 'texto' => 'Buscás hallazgos de la zona donde estás y algunos materiales.',
            'rinde' => ['hallazgos' => 0.1, 'hierbas' => 0.4, 'gemas' => 0.15, 'oro' => 60], 'raro' => ['botin', 1.5, 'un objeto de la zona'],
            'trabajos' => ['Recorrer el camino', 'Dibujar un mapa', 'Seguir unas huellas', 'Entrar a las ruinas', 'Buscar un templo perdido', 'Más allá del mapa'], 'encargo' => 'La expedición perdida',
        ],
    ];

    // Los peces: config hallazgos.otros, p-1 a p-12. Los de cada rareza salen con este peso y desde este rango
    const PECES = ['comun' => [1, 2, 3, 4], 'raro' => [5, 6, 7, 8], 'epico' => [9, 10, 11], 'legendario' => [12]];
    const PESO_PECES = ['comun' => 700, 'raro' => 220, 'epico' => 70, 'legendario' => 10];
    const RANGO_PECES = ['comun' => 0, 'raro' => 0, 'epico' => 1, 'legendario' => 2];

    // ===== Niveles y rangos =====

    // La experiencia total que pide llegar a ese nivel
    public static function expNivel(int $nivel): int
    {
        return 20 * $nivel * ($nivel - 1);
    }

    public static function nivel(int $exp): int
    {
        $nivel = 1;
        while ($nivel < self::NIVEL_MAXIMO && $exp >= self::expNivel($nivel + 1)) {
            $nivel++;
        }

        return $nivel;
    }

    // 0 a 4
    public static function rango(int $nivel): int
    {
        return count(array_filter(array_keys(self::RANGOS), fn ($desde) => $nivel >= $desde)) - 1;
    }

    public static function nombreRango(int $rango): string
    {
        return array_values(self::RANGOS)[$rango];
    }

    // Las 5 con su avance: ['exp', 'trabajos', 'nivel', 'rango', 'progreso' (% del nivel), 'falta' (exp para el que sigue, 0 en el máximo)]
    public static function profesiones(int $personajeId): array
    {
        $filas = DB::table('profesiones')->where('personaje_id', $personajeId)->get()->keyBy('clave');

        return collect(self::PROFESIONES)->map(function ($datos, $clave) use ($filas) {
            $exp = (int) ($filas[$clave]->exp ?? 0);
            $nivel = self::nivel($exp);
            $maximo = $nivel >= self::NIVEL_MAXIMO;
            [$desde, $hasta] = [self::expNivel($nivel), self::expNivel($nivel + 1)];

            return ['exp' => $exp, 'trabajos' => (int) ($filas[$clave]->trabajos ?? 0), 'nivel' => $nivel, 'rango' => self::rango($nivel),
                'progreso' => $maximo ? 100 : (int) floor(($exp - $desde) / ($hasta - $desde) * 100), 'falta' => $maximo ? 0 : $hasta - $exp];
        })->all();
    }

    // Suma experiencia (dentro de la transacción del que llama). Devuelve ['exp', 'nivel', 'subio', 'rango' => nombre nuevo o null]
    public static function sumarExp(Personaje $personaje, string $clave, int $exp, bool $trabajo = false): array
    {
        DB::table('profesiones')->insertOrIgnore(['personaje_id' => $personaje->id, 'clave' => $clave, 'created_at' => now(), 'updated_at' => now()]);
        $fila = DB::table('profesiones')->where('personaje_id', $personaje->id)->where('clave', $clave);
        $antes = self::nivel((int) $fila->value('exp'));
        $total = min(self::expNivel(self::NIVEL_MAXIMO), (int) $fila->value('exp') + $exp);
        $fila->update(['exp' => $total, 'trabajos' => DB::raw('trabajos + ' . (int) $trabajo), 'updated_at' => now()]);
        $nivel = self::nivel($total);
        $rango = self::rango($nivel) > self::rango($antes) ? self::nombreRango(self::rango($nivel)) : null;
        if ($rango) {
            NotificacionJuego::avisar($personaje->id, '⭐', self::PROFESIONES[$clave]['nombre'] . ": ahora sos {$rango}. Mirá qué trabajos y recetas nuevas tenés en Actividades.");
            Exploracion::darLogros($personaje);
        }

        return ['exp' => $exp, 'nivel' => $nivel, 'subio' => $nivel > $antes, 'rango' => $rango];
    }

    // ===== Trabajos =====

    // La medianoche de acá, igual que el Pase y la Caza
    public static function hoy(): \Carbon\CarbonImmutable
    {
        return now(PaseBatalla::ZONA_HORARIA)->toImmutable()->startOfDay();
    }

    public static function datos(string $trabajo): ?array
    {
        return $trabajo === 'encargo' ? self::ENCARGO : (ctype_digit($trabajo) ? self::TRABAJOS[(int) $trabajo] ?? null : null);
    }

    public static function nombre(string $profesion, string $trabajo): string
    {
        return $trabajo === 'encargo' ? self::PROFESIONES[$profesion]['encargo'] : self::PROFESIONES[$profesion]['trabajos'][(int) $trabajo];
    }

    // El que está haciendo o terminó y no cobró, o null
    public static function actual(int $personajeId): ?object
    {
        return DB::table('trabajos')->where('personaje_id', $personajeId)->whereNull('cobrado_en')->first();
    }

    // Los minutos que ya usó hoy y si ya hizo el encargo: ['minutos', 'encargo']
    public static function usado(int $personajeId): array
    {
        $hoy = DB::table('trabajos')->where('personaje_id', $personajeId)->where('inicio', '>=', self::hoy()->utc())->get(['trabajo', 'minutos', 'cancelado']);

        return ['minutos' => (int) $hoy->where('trabajo', '!=', 'encargo')->sum('minutos'), 'encargo' => $hoy->contains('trabajo', 'encargo')];
    }

    // El número rojo del botón: hay un trabajo para cobrar
    public static function pendientes(int $personajeId): int
    {
        return (int) DB::table('trabajos')->where('personaje_id', $personajeId)->whereNull('cobrado_en')->where('fin', '<=', now())->exists();
    }

    // Lo que ayuda la mascota puesta: la mitad de su habilidad, si es la de esa profesión
    public static function bonusMascota(Personaje $personaje, string $profesion): int
    {
        $habilidad = Exploracion::habilidad($personaje->mascota);

        return $habilidad && $habilidad['grupo'] === self::PROFESIONES[$profesion]['mascota'] ? intdiv($habilidad['porcentaje'], 2) : 0;
    }

    // El % más que da ese nivel de la profesión
    public static function bonusNivel(int $nivel): int
    {
        return self::BONUS_POR_NIVEL * (min($nivel, self::NIVEL_ALTO) - 1) + self::BONUS_NIVEL_ALTO * max(0, $nivel - self::NIVEL_ALTO);
    }

    // Lo que rinde en promedio cada cosa
    private static function promedio(string $profesion, array $datos, int $nivel, int $bonus): array
    {
        $veces = $datos['minutos'] / 60 * $datos['calidad'] * (1 + self::bonusNivel($nivel) / 100) * (1 + $bonus / 100);

        return array_map(fn ($porHora) => $porHora * $veces, self::PROFESIONES[$profesion]['rinde']);
    }

    // Para mostrar: [que => [mínimo, máximo]]
    public static function rinde(string $profesion, string $trabajo, int $nivel, int $bonus = 0): array
    {
        return array_map(fn ($n) => [(int) floor($n * (1 - self::VARIACION / 100)), (int) ceil($n * (1 + self::VARIACION / 100))], self::promedio($profesion, self::datos($trabajo), $nivel, $bonus));
    }

    public static function exp(string $trabajo): int
    {
        $datos = self::datos($trabajo);

        return (int) round($datos['minutos'] * ($trabajo === 'encargo' ? self::ENCARGO_EXP : 1));
    }

    // % de que traiga lo poco frecuente ($cual: raro o fondo)
    public static function chanceRaro(string $profesion, string $trabajo, string $cual = 'raro'): float
    {
        $datos = self::datos($trabajo);

        return $trabajo === 'encargo' ? ($cual === 'fondo' ? self::ENCARGO_FONDO : self::ENCARGO_RARO) : round(self::PROFESIONES[$profesion][$cual][1] * $datos['minutos'] / 60 * $datos['calidad'], 1);
    }

    // Empieza un trabajo. Devuelve el motivo si no se pudo, o null
    public static function empezar(int $personajeId, string $profesion, string $trabajo): ?string
    {
        $datos = isset(self::PROFESIONES[$profesion]) ? self::datos($trabajo) : null;
        if (! $datos) {
            return 'Ese trabajo no existe.';
        }

        return DB::transaction(function () use ($personajeId, $profesion, $trabajo, $datos) {
            // Con la fila trabada: dos toques seguidos, o dos pestañas, no empiezan dos
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            if (! $personaje) {
                return 'No se puede empezar.';
            }
            if (self::actual($personajeId)) {
                return 'Ya tenés un trabajo: terminalo y cobralo antes de empezar otro.';
            }
            if (self::profesiones($personajeId)[$profesion]['rango'] < $datos['rango']) {
                return 'Te falta rango: ese trabajo es para ' . self::nombreRango($datos['rango']) . ' o más.';
            }
            $usado = self::usado($personajeId);
            if ($trabajo === 'encargo' ? $usado['encargo'] : $usado['minutos'] + $datos['minutos'] > self::MINUTOS_POR_DIA) {
                return $trabajo === 'encargo' ? 'Ya hiciste el encargo de hoy: mañana hay otro.' : 'No te alcanzan las horas de trabajo de hoy.';
            }
            // Los viejos no sirven más
            DB::table('trabajos')->where('personaje_id', $personajeId)->where('inicio', '<', now()->subDays(7))->delete();
            DB::table('trabajos')->insert([
                'personaje_id' => $personajeId, 'profesion' => $profesion, 'trabajo' => $trabajo, 'minutos' => $datos['minutos'],
                'bonus' => self::bonusMascota($personaje, $profesion) + Cocina::bonus($personaje, 'trabajo'), 'inicio' => now(), 'fin' => now()->addMinutes($datos['minutos']), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return null;
        }, 3);
    }

    // Lo deja sin cobrar nada. Del día se descuentan solo los minutos que trabajó
    public static function cancelar(int $personajeId): bool
    {
        return DB::transaction(function () use ($personajeId) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            $trabajo = $personaje ? self::actual($personajeId) : null;
            if (! $trabajo || now()->gte($trabajo->fin)) {
                return false;
            }
            $pasaron = (int) ceil((now()->timestamp - \Carbon\Carbon::parse($trabajo->inicio)->timestamp) / 60);
            DB::table('trabajos')->where('id', $trabajo->id)->update(['cancelado' => true, 'cobrado_en' => now(), 'minutos' => min($trabajo->minutos, $pasaron), 'updated_at' => now()]);

            return true;
        }, 3);
    }

    // Cobra el que terminó. Devuelve ['titulo', 'premios' => [...], 'exp' => ver sumarExp, 'profesion'], o null si no hay nada para cobrar
    public static function cobrar(int $personajeId): ?array
    {
        return DB::transaction(function () use ($personajeId) {
            $personaje = Personaje::where('user_id', auth()->id())->lockForUpdate()->find($personajeId);
            $trabajo = $personaje ? self::actual($personajeId) : null;
            if (! $trabajo || now()->lt($trabajo->fin) || ! isset(self::PROFESIONES[$trabajo->profesion])) {
                return null;
            }
            $profesion = self::profesiones($personajeId)[$trabajo->profesion];
            $premios = self::sortear($trabajo->profesion, $trabajo->trabajo, $profesion, (int) $trabajo->bonus, $personaje);
            $dado = self::dar($personaje, $premios);
            DB::table('trabajos')->where('id', $trabajo->id)->update(['cobrado_en' => now(), 'updated_at' => now()]);

            return ['titulo' => self::nombre($trabajo->profesion, $trabajo->trabajo), 'profesion' => $trabajo->profesion, 'premios' => $dado,
                'exp' => self::sumarExp($personaje, $trabajo->profesion, self::exp($trabajo->trabajo), true)];
        }, 3);
    }

    private static function sortear(string $clave, string $trabajo, array $profesion, int $bonus, Personaje $personaje): array
    {
        $premios = [];
        foreach (self::promedio($clave, self::datos($trabajo), $profesion['nivel'], $bonus) as $que => $promedio) {
            $n = $promedio * random_int(100 - self::VARIACION, 100 + self::VARIACION) / 100;
            // La parte que no llega a uno es la chance de que salga uno más
            $n = (int) floor($n) + (random_int(1, 10000) <= ($n - floor($n)) * 10000 ? 1 : 0);
            if ($n < 1) {
                continue;
            }
            array_push($premios, ...match ($que) {
                'gemas'     => [['que' => 'mineral', 'gema' => array_rand(Gemas::TIPOS), 'cantidad' => $n]],
                'peces'     => array_map(fn () => ['que' => 'pez', 'clave' => self::pez($profesion['rango'])], range(1, $n)),
                'hallazgos' => array_map(fn () => self::hallazgo($personaje), range(1, $n)),
                default     => [['que' => $que, 'cantidad' => $n]],
            });
        }
        foreach (['raro', 'fondo'] as $cual) {
            if (isset(self::PROFESIONES[$clave][$cual]) && random_int(1, 1000) <= self::chanceRaro($clave, $trabajo, $cual) * 10) {
                $premios[] = ['que' => self::PROFESIONES[$clave][$cual][0], 'raro' => true];
            }
        }

        return $premios;
    }

    // Uno de la zona donde está, como los de las expediciones
    private static function hallazgo(Personaje $personaje): array
    {
        return ['que' => 'descubrimiento', 'clave' => Exploracion::elegir(Exploracion::zona($personaje->ciudadActual), random_int(1, 100) <= 70 ? 'criatura' : 'coleccion', Exploracion::descubiertos($personaje))];
    }

    public static function pez(int $rango): string
    {
        $pesos = array_filter(self::PESO_PECES, fn ($rareza) => $rango >= self::RANGO_PECES[$rareza], ARRAY_FILTER_USE_KEY);
        $tirada = random_int(1, array_sum($pesos));
        foreach ($pesos as $rareza => $peso) {
            if (($tirada -= $peso) <= 0) {
                break;
            }
        }

        return 'p-' . self::PECES[$rareza][array_rand(self::PECES[$rareza])];
    }

    // ===== Premios (también los de los minijuegos) =====

    // Da los premios y guarda el personaje, que viene trabado. Devuelve lo que se muestra: [['nombre', 'imagen', 'da', 'rareza', 'nuevo', 'raro'], ...]
    public static function dar(Personaje $personaje, array $premios): array
    {
        $nivel = (int) $personaje->ciudadActual?->nivel;
        $suma = ['cofres' => 0, 'materiales' => 0]; // las misiones de explorador cuentan solo las expediciones
        $dado = [];
        foreach ($premios as $premio) {
            $objeto = null;
            $fila = match ($premio['que']) {
                // Estos se dan igual que en una expedición
                'mineral', 'hierbas', 'descubrimiento' => Exploracion::aplicar($personaje, $premio, $nivel, $suma),
                'cofre' => ['nombre' => 'Cofre'] + Exploracion::aplicar($personaje, $premio + ['oro' => random_int(...Exploracion::ORO_COFRE), 'trae' => 'pocion'], $nivel, $suma),
                'oro' => ['nombre' => 'Oro', 'imagen' => 'images/oro.png?v=3', 'da' => self::darOro($personaje, $premio['cantidad'])],
                'piedra' => ['nombre' => 'Piedra protectora', 'imagen' => 'images/hallazgos/piedra.webp?v=2', 'rareza' => 'epico', 'da' => '+1 piedra protectora'],
                'esmeraldas' => ['nombre' => 'Esmeraldas', 'imagen' => 'images/diamante.png?v=3', 'rareza' => 'epico', 'da' => '+' . self::ESMERALDAS . ' esmeraldas'],
                'pez' => self::darPez($personaje, $premio['clave']),
                'pocion' => ($objeto = Exploracion::pocion(PocionPoder::alAzar())) + ['da' => 'Está en tu inventario'],
                'botin' => ($objeto = Botin::objeto($nivel, personaje: $personaje)) + ['da' => 'Está en tu inventario'],
            };
            $personaje->piedras_protectoras += $premio['que'] === 'piedra' ? 1 : 0;
            $personaje->diamante += $premio['que'] === 'esmeraldas' ? self::ESMERALDAS : 0;
            if ($objeto) {
                $fila['imagen'] = ($premio['que'] === 'pocion' ? 'images/' : 'storage/posts/') . $objeto['imagen'];
                $fila['rareza'] = $objeto['rareza'] ?? 'raro';
                if ($personaje->tieneLugar()) {
                    Exploracion::guardar($personaje, $objeto);
                } else {
                    $fila['da'] = 'No entró en el inventario: lo vendiste. ' . self::darOro($personaje, (int) round((Explorar::ORO_ZONA_INICIAL + Explorar::ORO_POR_NIVEL_ZONA * $nivel) * Exploracion::ORO_INVENTARIO_LLENO / 100));
                }
            }
            $dado[] = array_intersect_key($fila, array_flip(['nombre', 'imagen', 'da', 'rareza', 'nuevo'])) + ['rareza' => 'comun', 'nuevo' => false, 'raro' => $premio['raro'] ?? false];
        }
        $personaje->save();
        // Un hallazgo o un pez nuevo puede completar un título
        if (array_filter($dado, fn ($p) => $p['nuevo'])) {
            Exploracion::darLogros($personaje);
        }

        return $dado;
    }

    private static function darOro(Personaje $personaje, int $oro): string
    {
        $personaje->oro += $oro;

        return '+' . number_format($oro, 0, ',', '.') . ' de oro';
    }

    private static function darPez(Personaje $personaje, string $clave): array
    {
        $pez = Exploracion::dato($clave);
        // Va a la bolsa. Si no entra, se corta ahí mismo
        $peces = $personaje->peces ?? [];
        if (isset($peces[$clave]) || $personaje->tieneLugar()) {
            $personaje->peces = [$clave => ($peces[$clave] ?? 0) + 1] + $peces;
            $da = 'Está en tu inventario';
        } else {
            $cortes = Cocina::cortes($pez['rareza'], self::profesiones($personaje->id)['pescador']['rango']);
            $personaje->cortes += $cortes;
            $da = "Inventario lleno: lo cortaste. +{$cortes} cortes de pescado";
        }

        return ['nombre' => $pez['nombre'], 'imagen' => $pez['imagen'], 'rareza' => $pez['rareza'], 'nuevo' => Exploracion::anotar($personaje, $clave), 'da' => $da];
    }
}
