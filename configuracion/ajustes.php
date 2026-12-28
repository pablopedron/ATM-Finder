<?php
declare(strict_types=1);

$zona = getenv('OVERPASS_ZONA');

return [
    'ruta_json' => dirname(__DIR__) . '/storage/cajeros.json',
    'zona_overpass' => $zona === false ? '39.40,-0.45,39.53,-0.30' : $zona,
];
