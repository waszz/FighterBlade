<?php

namespace App\Support;

// Catálogo de cosméticos. Se compran en Extras con diamantes (compra permanente), menos los títulos y los marcos, que se ganan explorando.
// Las skins (tipo heroe) son de las dos clases: se ganan jugando o se compran.
// Cada tipo se guarda en una columna del personaje: chat → efecto_chat, nombre → efecto_nombre, aura → aura.
// La clase CSS de cada uno está en resources/css/app.css (sección "Cosméticos").
class Cosmeticos
{
    const TIPOS = [
        'chat'   => ['columna' => 'efecto_chat',   'titulo' => 'Efectos de chat',   'icono' => '💬', 'descripcion' => 'Tus mensajes del chat salen en una burbuja especial.'],
        'nombre' => ['columna' => 'efecto_nombre', 'titulo' => 'Efectos de nombre', 'icono' => '✨', 'descripcion' => 'Tu nombre brilla en el chat, el panel y la lista de la ciudad.'],
        'aura'   => ['columna' => 'aura',          'titulo' => 'Auras',             'icono' => '🔥', 'descripcion' => 'Una energía animada que envuelve a tu luchador y a tu personaje: en tu panel, en la ciudad, en las peleas, en tu inventario y en tu ficha.'],
        'alas'   => ['columna' => 'alas',          'titulo' => 'Alas y capas',      'icono' => '🕊️', 'descripcion' => 'Unas alas o una capa en la espalda de tu personaje, que se mueven: en tu inventario y en tu ficha. Se pueden usar junto con un aura. Las dos skins que ya tienen alas muestran las suyas.'],
        'ranking' => ['columna' => 'efecto_ranking', 'titulo' => 'Ranking',         'icono' => '🏆', 'descripcion' => 'Tu fila se destaca en los rankings y en la lista de usuarios de la ciudad.'],
        'titulo' => ['columna' => 'titulo_puesto', 'titulo' => 'Títulos',        'icono' => '🏅', 'descripcion' => 'Un título debajo de tu nombre: en el chat, en tu panel y en tu ficha.', 'gana' => true],
        'heroe'  => ['columna' => 'heroe',         'titulo' => 'Skins',          'icono' => '🛡️', 'descripcion' => 'Otro personaje en lugar de tu muñeco: en tu inventario y en tu ficha. No da poder ni pelea.', 'como' => 'Casi todas se ganan jugando y cuatro se compran. Las ponés o sacás cuando quieras; con una puesta no se ven tus equipamientos.'],
        'marco'  => ['columna' => 'marco_foto',    'titulo' => 'Marcos',         'icono' => '🖼️', 'descripcion' => 'Un marco para tu foto: en el chat y en los rankings.', 'gana' => true],
    ];

    const CATALOGO = [
        // Chat
        'chat_fuego'     => ['tipo' => 'chat', 'nombre' => 'Burbuja de fuego',  'precio' => 150, 'clase' => 'cos-chat-fuego'],
        'chat_hielo'     => ['tipo' => 'chat', 'nombre' => 'Burbuja de hielo',  'precio' => 150, 'clase' => 'cos-chat-hielo'],
        'chat_neon'      => ['tipo' => 'chat', 'nombre' => 'Burbuja neón',      'precio' => 200, 'clase' => 'cos-chat-neon'],
        'chat_oro'       => ['tipo' => 'chat', 'nombre' => 'Burbuja Gold',    'precio' => 250, 'clase' => 'cos-chat-oro'],
        'chat_arcoiris'  => ['tipo' => 'chat', 'nombre' => 'Burbuja arcoíris',  'precio' => 300, 'clase' => 'cos-chat-arcoiris'],
        'chat_black'         => ['tipo' => 'chat', 'nombre' => 'Burbuja Black',  'precio' => 250, 'clase' => 'cos-chat-black'],
        'chat_old'           => ['tipo' => 'chat', 'nombre' => 'Burbuja Old',    'precio' => 200, 'clase' => 'cos-chat-old'],
        'chat_plata'         => ['tipo' => 'chat', 'nombre' => 'Burbuja Plata',  'precio' => 200, 'clase' => 'cos-chat-plata'],
        'chat_zafiro'        => ['tipo' => 'chat', 'nombre' => 'Burbuja Zafiro', 'precio' => 300, 'clase' => 'cos-chat-zafiro'],
        'chat_amatista'      => ['tipo' => 'chat', 'nombre' => 'Burbuja Amatista', 'precio' => 300, 'clase' => 'cos-chat-amatista'],
        'chat_ruby'          => ['tipo' => 'chat', 'nombre' => 'Burbuja Ruby',   'precio' => 350, 'clase' => 'cos-chat-ruby'],
        'chat_esmeralda'     => ['tipo' => 'chat', 'nombre' => 'Burbuja Esmeralda', 'precio' => 350, 'clase' => 'cos-chat-esmeralda'],
        'chat_diamante'      => ['tipo' => 'chat', 'nombre' => 'Burbuja Diamante', 'precio' => 450, 'clase' => 'cos-chat-diamante'],
        // Nombre
        'nombre_fuego'    => ['tipo' => 'nombre', 'nombre' => 'Nombre de fuego',   'precio' => 200, 'clase' => 'cos-nombre-fuego'],
        'nombre_hielo'    => ['tipo' => 'nombre', 'nombre' => 'Nombre de hielo',   'precio' => 200, 'clase' => 'cos-nombre-hielo'],
        'nombre_neon'     => ['tipo' => 'nombre', 'nombre' => 'Nombre neón',       'precio' => 250, 'clase' => 'cos-nombre-neon'],
        'nombre_oro'      => ['tipo' => 'nombre', 'nombre' => 'Nombre Gold',     'precio' => 300, 'clase' => 'cos-nombre-oro'],
        'nombre_arcoiris' => ['tipo' => 'nombre', 'nombre' => 'Nombre arcoíris',   'precio' => 400, 'clase' => 'cos-nombre-arcoiris'],
        'nombre_black'       => ['tipo' => 'nombre', 'nombre' => 'Nombre Black', 'precio' => 300, 'clase' => 'cos-nombre-black'],
        'nombre_old'         => ['tipo' => 'nombre', 'nombre' => 'Nombre Old',   'precio' => 250, 'clase' => 'cos-nombre-old'],
        'nombre_plata'       => ['tipo' => 'nombre', 'nombre' => 'Nombre Plata', 'precio' => 250, 'clase' => 'cos-nombre-plata'],
        'nombre_zafiro'      => ['tipo' => 'nombre', 'nombre' => 'Nombre Zafiro', 'precio' => 350, 'clase' => 'cos-nombre-zafiro'],
        'nombre_amatista'    => ['tipo' => 'nombre', 'nombre' => 'Nombre Amatista', 'precio' => 350, 'clase' => 'cos-nombre-amatista'],
        'nombre_ruby'        => ['tipo' => 'nombre', 'nombre' => 'Nombre Ruby',  'precio' => 400, 'clase' => 'cos-nombre-ruby'],
        'nombre_esmeralda'   => ['tipo' => 'nombre', 'nombre' => 'Nombre Esmeralda', 'precio' => 400, 'clase' => 'cos-nombre-esmeralda'],
        'nombre_diamante'    => ['tipo' => 'nombre', 'nombre' => 'Nombre Diamante', 'precio' => 500, 'clase' => 'cos-nombre-diamante'],
        // Aura
        'aura_fuego'     => ['tipo' => 'aura', 'nombre' => 'Aura de fuego',     'precio' => 300, 'dibujo' => 'fuego'],
        'aura_hielo'     => ['tipo' => 'aura', 'nombre' => 'Aura de hielo',     'precio' => 300, 'dibujo' => 'hielo'],
        'aura_electrica' => ['tipo' => 'aura', 'nombre' => 'Aura eléctrica',    'precio' => 400, 'dibujo' => 'electrica'],
        'aura_oscura'    => ['tipo' => 'aura', 'nombre' => 'Aura oscura',       'precio' => 400, 'dibujo' => 'oscura'],
        'aura_dorada'    => ['tipo' => 'aura', 'nombre' => 'Aura Gold',       'precio' => 500, 'dibujo' => 'dorada'],
        'aura_black'         => ['tipo' => 'aura', 'nombre' => 'Aura Black',     'precio' => 400, 'dibujo' => 'black'],
        'aura_old'           => ['tipo' => 'aura', 'nombre' => 'Aura Old',       'precio' => 350, 'dibujo' => 'old'],
        'aura_plata'         => ['tipo' => 'aura', 'nombre' => 'Aura Plata',     'precio' => 350, 'dibujo' => 'plata'],
        'aura_zafiro'        => ['tipo' => 'aura', 'nombre' => 'Aura Zafiro',    'precio' => 450, 'dibujo' => 'zafiro'],
        'aura_amatista'      => ['tipo' => 'aura', 'nombre' => 'Aura Amatista',  'precio' => 450, 'dibujo' => 'amatista'],
        'aura_ruby'          => ['tipo' => 'aura', 'nombre' => 'Aura Ruby',      'precio' => 500, 'dibujo' => 'ruby'],
        'aura_esmeralda'     => ['tipo' => 'aura', 'nombre' => 'Aura Esmeralda', 'precio' => 500, 'dibujo' => 'esmeralda'],
        'aura_diamante'      => ['tipo' => 'aura', 'nombre' => 'Aura Diamante',  'precio' => 600, 'dibujo' => 'diamante'],
        // Estas además siguen la silueta (SILUETAS)
        'aura_llama'         => ['tipo' => 'aura', 'nombre' => 'Aura Llama Viva',     'precio' => 650, 'dibujo' => 'llama'],
        'aura_tormenta'      => ['tipo' => 'aura', 'nombre' => 'Aura de Tormenta',    'precio' => 650, 'dibujo' => 'tormenta'],
        'aura_escarcha'      => ['tipo' => 'aura', 'nombre' => 'Aura de Escarcha',    'precio' => 650, 'dibujo' => 'escarcha'],
        'aura_veneno'        => ['tipo' => 'aura', 'nombre' => 'Aura Venenosa',       'precio' => 650, 'dibujo' => 'veneno'],
        'aura_sombra'        => ['tipo' => 'aura', 'nombre' => 'Aura de las Sombras', 'precio' => 700, 'dibujo' => 'sombra'],
        'aura_furia'         => ['tipo' => 'aura', 'nombre' => 'Aura Furia Carmesí',  'precio' => 700, 'dibujo' => 'furia'],
        'aura_sagrada'       => ['tipo' => 'aura', 'nombre' => 'Aura Sagrada',        'precio' => 750, 'dibujo' => 'sagrada'],
        'aura_prisma'        => ['tipo' => 'aura', 'nombre' => 'Aura Prisma',         'precio' => 800, 'dibujo' => 'prisma'],
        // Alas y capas. dibujo: storage/app/public/alas/{dibujo}.webp, -mini y -quieta (resources/alas/instalar.py)
        'alas_cerezo'     => ['tipo' => 'alas', 'nombre' => 'Alas de Flor de Cerezo',      'precio' => 400, 'dibujo' => 'cerezo'],
        'alas_murcielago' => ['tipo' => 'alas', 'nombre' => 'Alas de las Sombras',         'precio' => 500, 'dibujo' => 'murcielago'],
        'alas_hada'       => ['tipo' => 'alas', 'nombre' => 'Alas de Hada de Cristal',     'precio' => 600, 'dibujo' => 'hada'],
        'capa_norte'      => ['tipo' => 'alas', 'nombre' => 'Capa Azul del Norte',         'precio' => 300, 'dibujo' => 'capa-norte'],
        'capa_marfil'     => ['tipo' => 'alas', 'nombre' => 'Capa de Marfil',              'precio' => 300, 'dibujo' => 'capa-marfil'],
        'capa_tormenta'   => ['tipo' => 'alas', 'nombre' => 'Capa de la Tormenta',         'precio' => 350, 'dibujo' => 'capa-tormenta'],
        'capa_serafin'    => ['tipo' => 'alas', 'nombre' => 'Capa del Serafín',            'precio' => 350, 'dibujo' => 'capa-serafin'],
        // Solo del admin: vienen con sus equipos exclusivos (App\Support\Equipamiento) y no salen en Extras para los demás
        'capa_marcado'    => ['tipo' => 'alas', 'nombre' => 'Capa de The Marked',          'exclusivo' => true, 'dibujo' => 'capa-marcado'],
        'capa_elegido'    => ['tipo' => 'alas', 'nombre' => 'Capa de The Chosen',          'exclusivo' => true, 'dibujo' => 'capa-elegido'],
        // Ranking
        'ranking_fuego'    => ['tipo' => 'ranking', 'nombre' => 'Fila de fuego',    'precio' => 250, 'clase' => 'cos-ranking-fuego'],
        'ranking_hielo'    => ['tipo' => 'ranking', 'nombre' => 'Fila de hielo',    'precio' => 250, 'clase' => 'cos-ranking-hielo'],
        'ranking_galaxia'  => ['tipo' => 'ranking', 'nombre' => 'Fila galaxia',     'precio' => 350, 'clase' => 'cos-ranking-galaxia'],
        'ranking_oro'      => ['tipo' => 'ranking', 'nombre' => 'Fila Gold',      'precio' => 400, 'clase' => 'cos-ranking-oro'],
        'ranking_arcoiris' => ['tipo' => 'ranking', 'nombre' => 'Fila arcoíris',    'precio' => 500, 'clase' => 'cos-ranking-arcoiris'],
        'ranking_black'      => ['tipo' => 'ranking', 'nombre' => 'Fila Black',  'precio' => 350, 'clase' => 'cos-ranking-black'],
        'ranking_old'        => ['tipo' => 'ranking', 'nombre' => 'Fila Old',    'precio' => 300, 'clase' => 'cos-ranking-old'],
        'ranking_plata'      => ['tipo' => 'ranking', 'nombre' => 'Fila Plata',  'precio' => 300, 'clase' => 'cos-ranking-plata'],
        'ranking_zafiro'     => ['tipo' => 'ranking', 'nombre' => 'Fila Zafiro', 'precio' => 400, 'clase' => 'cos-ranking-zafiro'],
        'ranking_amatista'   => ['tipo' => 'ranking', 'nombre' => 'Fila Amatista', 'precio' => 400, 'clase' => 'cos-ranking-amatista'],
        'ranking_ruby'       => ['tipo' => 'ranking', 'nombre' => 'Fila Ruby',   'precio' => 450, 'clase' => 'cos-ranking-ruby'],
        'ranking_esmeralda'  => ['tipo' => 'ranking', 'nombre' => 'Fila Esmeralda', 'precio' => 450, 'clase' => 'cos-ranking-esmeralda'],
        'ranking_diamante'   => ['tipo' => 'ranking', 'nombre' => 'Fila Diamante', 'precio' => 550, 'clase' => 'cos-ranking-diamante'],
        // Títulos y marcos: no se venden. pide: cuánto hay que descubrir (App\Support\Exploracion::cuenta)
        'titulo_explorador' => ['tipo' => 'titulo', 'nombre' => 'Explorador', 'pide' => ['zonas', 1]],
        'titulo_rastreador' => ['tipo' => 'titulo', 'nombre' => 'Rastreador', 'pide' => ['criaturas', 15]],
        'titulo_naturalista' => ['tipo' => 'titulo', 'nombre' => 'Naturalista', 'pide' => ['criaturas', 60]],
        'titulo_bestias' => ['tipo' => 'titulo', 'nombre' => 'Señor de las Bestias', 'pide' => ['criaturas', 123]],
        'titulo_arqueologo' => ['tipo' => 'titulo', 'nombre' => 'Arqueólogo', 'pide' => ['reliquias', 10]],
        'titulo_cazatesoros' => ['tipo' => 'titulo', 'nombre' => 'Cazatesoros', 'pide' => ['tesoros', 10]],
        'titulo_cartografo' => ['tipo' => 'titulo', 'nombre' => 'Cartógrafo', 'pide' => ['zonas', 10]],
        // Los de la sección Actividades (App\Support\Actividades)
        'titulo_artesano' => ['tipo' => 'titulo', 'nombre' => 'Artesano', 'pide' => ['oficios', 1]],
        'titulo_maestro' => ['tipo' => 'titulo', 'nombre' => 'Maestro de Oficio', 'pide' => ['maestrias', 1]],
        'titulo_oficios' => ['tipo' => 'titulo', 'nombre' => 'Leyenda de los Oficios', 'pide' => ['maestrias', 5]],
        'titulo_mares' => ['tipo' => 'titulo', 'nombre' => 'Señor de los Mares', 'pide' => ['peces', 12]],
        'titulo_suerte' => ['tipo' => 'titulo', 'nombre' => 'Elegido por la Suerte', 'pide' => ['extraordinarios', 1]],
        'titulo_leyenda' => ['tipo' => 'titulo', 'nombre' => 'Leyenda Viviente', 'pide' => ['zonas', 41]],
        // De la Arena: se cambian por medallas (App\Support\TiendaArena). El de campeón pasa de mano en mano cada lunes (App\Models\ArenaSemana)
        'titulo_gladiador' => ['tipo' => 'titulo', 'nombre' => 'Gladiador', 'medallas' => 80],
        'titulo_campeon_arena' => ['tipo' => 'titulo', 'nombre' => 'Campeón de la Arena', 'como' => 'Terminá primero la semana de la Arena. Se lleva hasta el lunes siguiente'],
        'marco_gladiador' => ['tipo' => 'marco', 'nombre' => 'Marco del Gladiador', 'medallas' => 120, 'clase' => 'cos-marco-gladiador'],
        'aura_coliseo' => ['tipo' => 'aura', 'nombre' => 'Aura del Coliseo', 'medallas' => 300, 'dibujo' => 'coliseo'],
        'marco_viajero' => ['tipo' => 'marco', 'nombre' => 'Marco del Viajero', 'pide' => ['zonas', 3], 'clase' => 'cos-marco-viajero'],
        'marco_bosque' => ['tipo' => 'marco', 'nombre' => 'Marco del Bosque', 'pide' => ['zonas', 8], 'clase' => 'cos-marco-bosque'],
        'marco_mares' => ['tipo' => 'marco', 'nombre' => 'Marco de los Mares', 'pide' => ['zonas', 15], 'clase' => 'cos-marco-mares'],
        'marco_fenix' => ['tipo' => 'marco', 'nombre' => 'Marco del Fénix', 'pide' => ['zonas', 25], 'clase' => 'cos-marco-fenix'],
        'marco_dragon' => ['tipo' => 'marco', 'nombre' => 'Marco del Dragón', 'pide' => ['zonas', 41], 'clase' => 'cos-marco-dragon'],
        // Skins: reemplazan al muñeco del jugador (App\Support\Muneco). dibujo: storage/app/public/heroes/{dibujo}.webp y {dibujo}-cara.webp (resources/heroes/instalar.py)
        'heroe_asesino'     => ['tipo' => 'heroe', 'nombre' => 'Asesino Negro',            'pide' => ['zonas', 1], 'dibujo' => 'asesino', 'color' => '#64748b'],
        'heroe_elfa'        => ['tipo' => 'heroe', 'nombre' => 'Arquero del Bosque',       'pide' => ['nivel', 15], 'dibujo' => 'elfa', 'color' => '#22c55e'],
        'heroe_valquiria'   => ['tipo' => 'heroe', 'nombre' => 'Dama de Plata',            'precio' => 250, 'dibujo' => 'valquiria', 'color' => '#eab308'],
        'heroe_rompehielos' => ['tipo' => 'heroe', 'nombre' => 'Caballero Rompehielos',    'pide' => ['torre', 5], 'dibujo' => 'rompehielos', 'color' => '#3b82f6'],
        'heroe_hachera'     => ['tipo' => 'heroe', 'nombre' => 'Doncella del Hacha',       'pide' => ['nivel', 40], 'dibujo' => 'hachera', 'color' => '#f97316'],
        'heroe_callejera'   => ['tipo' => 'heroe', 'nombre' => 'Asesina Callejera',        'precio' => 250, 'dibujo' => 'callejera', 'color' => '#db2777'],
        'heroe_carmesi'     => ['tipo' => 'heroe', 'nombre' => 'Capucha Carmesí',          'pide' => ['zonas', 2], 'dibujo' => 'carmesi', 'color' => '#ef4444'],
        'heroe_guardiana'   => ['tipo' => 'heroe', 'nombre' => 'Guardiana del Santuario',  'pide' => ['zonas', 8], 'dibujo' => 'guardiana', 'color' => '#fbbf24'],
        'heroe_escarcha'    => ['tipo' => 'heroe', 'nombre' => 'Cazadora de Escarcha',     'pide' => ['zonas', 20], 'dibujo' => 'escarcha', 'color' => '#38bdf8'],
        'heroe_inquisidor'  => ['tipo' => 'heroe', 'nombre' => 'Inquisidor de Hierro',     'pide' => ['torre', 15], 'dibujo' => 'inquisidor', 'color' => '#b45309'],
        'heroe_caudillo'    => ['tipo' => 'heroe', 'nombre' => 'Caudillo del Norte',       'pide' => ['torre', 40], 'dibujo' => 'caudillo', 'color' => '#94a3b8'],
        'heroe_hierofante'  => ['tipo' => 'heroe', 'nombre' => 'Hierofante del Abismo',    'pide' => ['torre', 100], 'dibujo' => 'hierofante', 'color' => '#a855f7'],
        'heroe_orco'        => ['tipo' => 'heroe', 'nombre' => 'Orco Señor de la Guerra',  'pide' => ['jefes', 1], 'dibujo' => 'orco', 'color' => '#dc2626'],
        'heroe_bruto'       => ['tipo' => 'heroe', 'nombre' => 'Bruto de la Arena',        'pide' => ['nivel', 25], 'dibujo' => 'bruto', 'color' => '#fb923c'],
        'heroe_tormenta'    => ['tipo' => 'heroe', 'nombre' => 'Defensor de la Tormenta',  'pide' => ['nivel', 60], 'dibujo' => 'tormenta', 'color' => '#60a5fa'],
        'heroe_serafin'     => ['tipo' => 'heroe', 'nombre' => 'Serafín del Santuario',    'pide' => ['zonas', 41], 'dibujo' => 'serafin', 'alada' => true, 'color' => '#fde68a'],
        'heroe_demonio'     => ['tipo' => 'heroe', 'nombre' => 'Serafín Demoníaco',        'pide' => ['nivel', 100], 'dibujo' => 'demonio', 'alada' => true, 'color' => '#e11d48'],
        'heroe_magister'    => ['tipo' => 'heroe', 'nombre' => 'Magíster del Rayo',        'precio' => 400, 'dibujo' => 'magister', 'color' => '#facc15'],
        'heroe_neon'        => ['tipo' => 'heroe', 'nombre' => 'Espadachina de Neón',      'precio' => 600, 'dibujo' => 'neon', 'color' => '#d946ef'],
    ];

    // Auras con llamas pegadas a la silueta del personaje, sea cual sea (x-aura-silueta). dibujo => [color de afuera, color de adentro,
    // cuánto se retuercen las llamas, cuánto suben]
    const SILUETAS = [
        'llama'    => ['#ff3b00', '#ffb520', 34, 1],
        'tormenta' => ['#2b3cff', '#8fbcff', 52, .8],
        'escarcha' => ['#1c8fe0', '#c4f0ff', 22, .7],
        'veneno'   => ['#1e8a12', '#8cf04a', 34, .9],
        'sombra'   => ['#3a0a78', '#9a3cf0', 44, 1.15],
        'furia'    => ['#a30018', '#ff3b52', 38, 1.2],
        'sagrada'  => ['#e08a00', '#ffeaa0', 20, 1],
        'coliseo'  => ['#a01810', '#ffc23d', 36, 1],
        'prisma'   => ['#ff2ea6', '#ff8ad8', 30, .9],
    ];

    // Lo que hay que hacer para ganar un título, un marco o una skin
    const PIDE = [
        'zonas' => ['Completá una zona', 'Completá %d zonas'], 'criaturas' => ['Descubrí una criatura', 'Descubrí %d criaturas'],
        'reliquias' => ['Encontrá una reliquia', 'Encontrá %d reliquias distintas'], 'tesoros' => ['Encontrá un tesoro', 'Encontrá %d tesoros distintos'],
        'extraordinarios' => ['Encontrá un hallazgo extraordinario', 'Encontrá %d hallazgos extraordinarios'],
        'nivel' => ['', 'Llegá al nivel %d'], 'torre' => ['', 'Superá %d pisos de la Torre'], 'jefes' => ['Vencé al jefe de la semana', 'Vencé %d veces al jefe de la semana'],
        'oficios' => ['Llegá a Oficial en una profesión', 'Llegá a Oficial en %d profesiones'], 'maestrias' => ['Llegá a Maestro en una profesión', 'Llegá a Maestro en %d profesiones'],
        'peces' => ['Pescá un pez', 'Pescá los %d peces distintos'],
    ];

    // Los que no se ganan en las expediciones
    const PIDE_APARTE = ['nivel', 'torre', 'jefes', 'oficios', 'maestrias', 'peces'];

    public static function comoSeGana(array $cosmetico): string
    {
        if (isset($cosmetico['medallas'])) {
            return "Se cambia por {$cosmetico['medallas']} medallas en la Arena";
        }
        if (isset($cosmetico['como'])) {
            return $cosmetico['como'];
        }
        [$que, $cuantos] = $cosmetico['pide'];

        return sprintf(self::PIDE[$que][$cuantos > 1], $cuantos) . (in_array($que, self::PIDE_APARTE, true) ? '' : ' en tus expediciones');
    }

    public static function delTipo(string $tipo): array
    {
        return array_filter(self::CATALOGO, fn ($c) => $c['tipo'] === $tipo);
    }

    // Los dibujos de las skins no están en el repo (ver resources/heroes/instalar.py): los que faltan no se muestran
    public static function heroes(): array
    {
        static $heroes = null;

        return $heroes ??= array_filter(self::delTipo('heroe'), fn ($h) => is_file(storage_path("app/public/heroes/{$h['dibujo']}.webp")) && is_file(storage_path("app/public/heroes/{$h['dibujo']}-cara.webp")));
    }

    // Tampoco están en el repo los de las alas
    public static function alas(): array
    {
        static $alas = null;

        return $alas ??= array_filter(self::delTipo('alas'), fn ($a) => is_file(storage_path("app/public/alas/{$a['dibujo']}.webp")));
    }

    // Su cara, para asset('storage/' . ...), o null si no lleva ninguna
    public static function caraHeroe(?string $clave): ?string
    {
        return isset(self::heroes()[$clave ?? '']) ? 'heroes/' . self::CATALOGO[$clave]['dibujo'] . '-cara.webp' : null;
    }

    // Dibujo del aura equipada (public/images/auras/{dibujo}-atras.webp y -adelante.webp), o null si no tiene
    public static function dibujoAura(?string $clave): ?string
    {
        return $clave ? (self::CATALOGO[$clave]['dibujo'] ?? null) : null;
    }

    // Clase CSS del cosmético equipado (o '' si no tiene)
    public static function clase(?string $clave): string
    {
        return $clave ? (self::CATALOGO[$clave]['clase'] ?? '') : '';
    }
}
