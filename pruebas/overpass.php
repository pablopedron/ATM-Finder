<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Servicios/ClienteOverpass.php';

$zonaAnterior = getenv('OVERPASS_ZONA');
try {
    putenv('OVERPASS_ZONA');
    $ajustes = require dirname(__DIR__) . '/configuracion/ajustes.php';
    $cliente = new ClienteOverpass($ajustes['zona_overpass']);
    $esperada = '[out:json][timeout:25][maxsize:33554432];' . "\n"
        . 'nwr["amenity"="atm"](39.40,-0.45,39.53,-0.30);' . "\n"
        . 'out body center;';
    if ($cliente->construirConsulta() !== $esperada) {
        throw new RuntimeException('La consulta de Valencia no coincide.');
    }
    echo "Correcto: consulta de Valencia.\n";

    putenv('OVERPASS_ZONA=40.40, -3.72, 40.45, -3.65');
    $ajustes = require dirname(__DIR__) . '/configuracion/ajustes.php';
    $clienteAlternativo = new ClienteOverpass($ajustes['zona_overpass']);
    if (!str_contains($clienteAlternativo->construirConsulta(), '(40.40,-3.72,40.45,-3.65)')) {
        throw new RuntimeException('No se aplicó la zona configurable.');
    }
    echo "Correcto: zona alternativa sintética de prueba.\n";
} finally {
    putenv($zonaAnterior === false ? 'OVERPASS_ZONA' : 'OVERPASS_ZONA=' . $zonaAnterior);
}

$zonasInvalidas = [
    '', '39,-1,40', '39,-1,39,-0.9', '39,-1,38,-0.9',
    '39,-1,39.1,-1.1', '-91,0,-90.9,0.1', '89.9,0,90.1,0.1',
    '39,-181,39.1,-180.9', '39,179.9,39.1,180.1',
    '39,-1,40,-0.9', '39,-1,39.1,0', 'NaN,-1,39.1,-0.9',
    '39,-1,39.1,0);out;', '39e0,-1,39.1,-0.9',
    '39.0000001,-1,39.1,-0.9',
];
foreach ($zonasInvalidas as $zona) {
    try {
        new ClienteOverpass($zona);
        throw new RuntimeException('Se aceptó una zona inválida: ' . $zona);
    } catch (InvalidArgumentException $error) {
        // Se esperaba que la zona se rechazara antes de realizar ninguna petición.
    }
}
echo 'Correcto: ' . count($zonasInvalidas) . " zonas inválidas rechazadas.\n";

if (!extension_loaded('curl')) {
    try {
        $cliente->descargar();
        throw new LogicException('No se detectó la ausencia de cURL.');
    } catch (RuntimeException $error) {
        if ($error->getMessage() !== 'Falta la extensión cURL de PHP.') {
            throw $error;
        }
    }
    echo "Correcto: mensaje de error cuando falta cURL.\n";
}

// La red solo se usa si se solicita expresamente, una única vez.
if (in_array('--real', $argv, true)) {
    try {
        $ajustes = require dirname(__DIR__) . '/configuracion/ajustes.php';
        $json = (new ClienteOverpass($ajustes['zona_overpass']))->descargar();
        echo 'Respuesta recibida: ' . strlen($json) . " bytes. Sin guardar ni importar.\n";
    } catch (RuntimeException | InvalidArgumentException $error) {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);
        exit(1);
    }
}
