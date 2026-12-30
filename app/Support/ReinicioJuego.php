<?php

namespace App\Support;

use App\Models\Ciudad;
use App\Models\Personaje;
use Database\Seeders\BotsSeeder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Reset del juego (Administración → Reset): todos los jugadores vuelven al nivel 1, eligen de nuevo su set inicial y solo conservan
// sus esmeraldas y los cosméticos que compraron o ganaron. Los campeones siguen en su ranking.
// Las cuentas, los sets, las ciudades, las misiones y los anuncios no se tocan; los bots conservan su nivel y sus partes.
// Antes de borrar guarda un respaldo en storage/app/respaldos, que se puede restaurar desde la misma pantalla
class ReinicioJuego
{
    const CARPETA = 'app/respaldos';
    const RESPALDOS_GUARDADOS = 5;

    // Se vacían enteras. Los objetos y los personajes van aparte (ver reiniciar)
    const TABLAS = [
        'peleas', 'torneo_peleas', 'torneo_participantes', 'torneos', 'arenas', 'arena_peleas', 'arena_semanas', 'casino_tiradas', 'cazas', 'cacerias', 'bestias_semanales', 'desafios', 'estados_temporales',
        'exploracion_rapida', 'guerra_viajeros', 'guerras_clanes', 'inventario', 'objeto_personaje', 'clan_inventario', 'jefe_intentos', 'mazmorras',
        'mision_personaje', 'notificaciones_juego', 'pases', 'personaje_post_historial', 'transacciones', 'solicitud_clans',
        'clans', 'buffs', 'mensajes', 'descubrimientos', 'exploradores', 'profesiones', 'trabajos', 'minijuegos',
    ];

    // No se borran, pero van en el respaldo: al restaurarlo vuelven a como estaban
    const TABLAS_CONSERVADAS = ['campeones', 'personaje_cosmeticos'];

    // Lo que queda del personaje: quién es, los colores de su muñeco, sus esmeraldas (con la hora de la recarga diaria, para que no la cobre dos veces)
    // y los cosméticos que tiene puestos (las columnas de Cosmeticos::TIPOS).
    // Todo lo demás, también las columnas que se agreguen después, vuelve a su valor inicial
    const CONSERVAR = [
        'id', 'user_id', 'nombre', 'post_id', 'tipo', 'imagen', 'gif', 'frase', 'direccion', 'orientacion_gif', 'foto_chat_propia', 'created_at',
        'diamante', 'recarga_esmeraldas_en', 'pelo', 'ojos', 'ropa',
    ];

    const STATS_INICIALES = ['fuerza' => 5, 'ataque' => 5, 'velocidad' => 5, 'resistencia' => 5, 'defensa' => 5, 'energia' => 5];

    private static function cuentasBot(): Builder
    {
        return DB::table('users')->where('email', 'like', '%@' . BotsSeeder::DOMINIO)->select('id');
    }

    private static function bots(): Builder
    {
        return DB::table('personajes')->whereIn('user_id', self::cuentasBot());
    }

    public static function jugadores(): Builder
    {
        return DB::table('personajes')->whereNotIn('user_id', self::cuentasBot());
    }

    // Devuelve cuántos personajes volvieron a empezar
    public static function reiniciar(): int
    {
        set_time_limit(600);
        $cantidad = DB::transaction(function () {
            self::respaldar();

            // Primero los personajes sueltan todo; después se borra
            $inicial = ['nivel' => 1, 'stats' => json_encode(self::STATS_INICIALES), 'ciudad_id' => Ciudad::orderBy('nivel')->value('id'), 'updated_at' => now(),
                'elegir_set' => true,
                // 0 = usa la foto que subió; si había elegido la de un set, vuelve a la automática
                'foto_chat_post_id' => DB::raw('CASE WHEN foto_chat_post_id = 0 THEN 0 ELSE NULL END')];
            $conservar = [...self::CONSERVAR, 'skin_oculta', ...array_column(Cosmeticos::TIPOS, 'columna')];
            foreach (Schema::getColumnListing('personajes') as $columna) {
                if (! in_array($columna, $conservar, true) && ! isset($inicial[$columna])) {
                    $inicial[$columna] = DB::raw('DEFAULT');
                }
            }
            $cantidad = self::jugadores()->update($inicial);
            self::bots()->update([
                'clan_id' => null, 'pvp_puntos' => 0, 'pve_puntos' => 0, 'pvp_ganadas' => 0, 'pvp_perdidas' => 0, 'pve_ganadas' => 0, 'pve_perdidas' => 0,
                'fin_recuperacion' => null, 'enemigo_actual_personaje_id' => null,
            ]);

            foreach (self::TABLAS as $tabla) {
                DB::table($tabla)->delete();
            }
            DB::table('objetos')->where(fn ($q) => $q->whereNull('personaje_id')->orWhereNotIn('personaje_id', self::bots()->select('id')))->delete();

            // Como en una cuenta nueva: el primer personaje de cada una recibe el cofre de bienvenida
            Personaje::whereIn('id', self::jugadores()->groupBy('user_id')->selectRaw('MIN(id)'))->get()
                ->each(fn (Personaje $personaje) => RecompensasTorre::darCofreBienvenida($personaje));

            return $cantidad;
        });
        Cache::flush();

        return $cantidad;
    }

    // ===== Respaldos: un archivo por reset, con una fila por línea =====

    private static function tablasRespaldo(): array
    {
        return [...self::TABLAS, ...self::TABLAS_CONSERVADAS, 'objetos', 'personajes'];
    }

    // [archivo => fecha], del más nuevo al más viejo
    public static function respaldos(): array
    {
        $archivos = glob(storage_path(self::CARPETA) . '/reset-*.gz') ?: [];
        rsort($archivos);

        return collect($archivos)->mapWithKeys(fn ($ruta) => [basename($ruta) => \Carbon\Carbon::createFromFormat('Y-m-d-His', substr(basename($ruta), 6, 17), 'UTC')])->all();
    }

    private static function respaldar(): void
    {
        $carpeta = storage_path(self::CARPETA);
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0700, true);
        }
        $ruta = $carpeta . '/reset-' . now('UTC')->format('Y-m-d-His') . '.gz';
        $archivo = gzopen($ruta . '.tmp', 'wb6');
        if (! $archivo) {
            throw new \RuntimeException('No se pudo guardar el respaldo: no se cambió nada.');
        }
        foreach (self::tablasRespaldo() as $tabla) {
            foreach (DB::table($tabla)->lazyById(200) as $fila) {
                $linea = json_encode([$tabla, $fila], JSON_THROW_ON_ERROR) . "\n";
                if (gzwrite($archivo, $linea) !== strlen($linea)) {
                    throw new \RuntimeException('No se pudo guardar el respaldo: no se cambió nada.');
                }
            }
        }
        if (! gzclose($archivo) || ! rename($ruta . '.tmp', $ruta)) {
            throw new \RuntimeException('No se pudo guardar el respaldo: no se cambió nada.');
        }
        foreach (array_slice(array_keys(self::respaldos()), self::RESPALDOS_GUARDADOS) as $viejo) {
            unlink($carpeta . '/' . $viejo);
        }
    }

    // Deja a los jugadores como estaban al hacer ese respaldo. Lo de ahora también queda respaldado
    public static function restaurar(string $nombre): bool
    {
        if (! array_key_exists($nombre, self::respaldos())) {
            return false;
        }
        set_time_limit(600);
        // Abierto antes de respaldar lo de ahora, que puede borrar el más viejo
        $contenido = gzopen(storage_path(self::CARPETA) . '/' . $nombre, 'rb');
        $copia = tmpfile();
        while (! gzeof($contenido)) {
            fwrite($copia, gzread($contenido, 1 << 20));
        }
        gzclose($contenido);
        rewind($copia);

        Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () use ($copia) {
            self::respaldar();
            foreach (self::tablasRespaldo() as $tabla) {
                DB::table($tabla)->delete();
            }
            $columnas = [];
            $usuarios = DB::table('users')->pluck('id')->flip();
            $lote = [];
            $actual = null;
            $guardar = function () use (&$lote, &$actual) {
                if ($lote) {
                    DB::table($actual)->insert($lote);
                    $lote = [];
                }
            };
            while (($linea = fgets($copia)) !== false) {
                [$tabla, $fila] = json_decode($linea, true, flags: JSON_THROW_ON_ERROR);
                if ($tabla !== $actual || count($lote) >= 50) {
                    $guardar();
                    $actual = $tabla;
                }
                // Cuentas borradas después del respaldo: su personaje no vuelve
                if ($tabla === 'personajes' && ! isset($usuarios[$fila['user_id']])) {
                    continue;
                }
                $columnas[$tabla] ??= array_flip(Schema::getColumnListing($tabla));
                $lote[] = array_intersect_key($fila, $columnas[$tabla]);
            }
            $guardar();
        }));
        fclose($copia);
        Cache::flush();

        return true;
    }
}
