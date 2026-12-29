<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$ajustes = require $raiz . '/configuracion/ajustes.php';
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Servicios/ProcesadorCajeros.php';

try {
    $ficheros = new RepositorioFicheros($ajustes['ruta_json']);
    $resultado = (new ProcesadorCajeros())->procesar($ficheros->leer());
    echo 'Procesados: ' . $resultado['procesados'] . PHP_EOL;
    echo 'Cajeros aptos: ' . count($resultado['cajeros']) . PHP_EOL;
    echo 'Omitidos: ' . $resultado['omitidos'] . PHP_EOL;
    echo 'Sin cambios en MySQL ni en el fichero local.' . PHP_EOL;
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
