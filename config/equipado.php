<?php

// Personajes que se ven con el equipamiento puesto usando las partes sueltas (resources/equipado/vestir.py; Namor tiene sus propios dibujos,
// en App\Support\Equipamiento::PERSONAJES). gif => ancho y alto del gif, y si tiene pelo u orejas que se esconden con el casco;
// dibujos: los equipamientos que tiene dibujados a medida (resources/equipado/dibujos.py)
return [
    'personajes' => [
        '1789938084_gif' => ['ancho' => 113, 'alto' => 111, 'pelo' => true],
        '1789938337_gif' => ['ancho' => 87, 'alto' => 113, 'pelo' => true],
        '1789963342_gif' => ['ancho' => 101, 'alto' => 110, 'pelo' => true],
        'set-5arrow_gif' => ['ancho' => 115, 'alto' => 115, 'pelo' => false],
        'set-5chang_gif' => ['ancho' => 102, 'alto' => 147, 'pelo' => false],
        'set-5dhalsim_gif' => ['ancho' => 104, 'alto' => 109, 'pelo' => false],
        'set-5eiji_gif' => ['ancho' => 102, 'alto' => 144, 'pelo' => true],
        'set-5electro_gif' => ['ancho' => 93, 'alto' => 126, 'pelo' => true],
        'set-5elektra_gif' => ['ancho' => 79, 'alto' => 109, 'pelo' => true],
        'set-5iron-fist_gif' => ['ancho' => 136, 'alto' => 126, 'pelo' => false],
        'inicial-batman_gif' => ['ancho' => 119, 'alto' => 128, 'pelo' => true],
        'inicial-spiderman_gif' => ['ancho' => 114, 'alto' => 97, 'pelo' => false, 'dibujos' => ['celestial', 'demoniaco', 'glacial']],
        'inicial-wolverine_gif' => ['ancho' => 100, 'alto' => 84, 'pelo' => true],
        'inicial-superman_gif' => ['ancho' => 109, 'alto' => 141, 'pelo' => false],
        'inicial-goku_gif' => ['ancho' => 163, 'alto' => 191, 'pelo' => true],
        '1791667978_gif' => ['ancho' => 105, 'alto' => 128, 'pelo' => true, 'dibujos' => ['espectral', 'demoniaco', 'glacial', 'dragon', 'celestial', 'samurai', 'trueno', 'faraon']],
        'set-80luffy_gif' => ['ancho' => 110, 'alto' => 117, 'pelo' => true],
    ],
];
