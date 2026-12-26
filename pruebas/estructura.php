<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Servicios/ServicioCajeros.php';

$ruta = tempnam(sys_get_temp_dir(), 'atm_');
if ($ruta === false) {
    throw new RuntimeException('No se pudo crear el fichero de prueba.');
}

try {
    $repositorio = new RepositorioFicheros($ruta);
    $servicio = new ServicioCajeros($repositorio);
    // Fichero sintético: no comprueba todavía la validez del JSON.
    if (file_put_contents($ruta, '{"elements":[]}') === false) {
        throw new RuntimeException('No se pudo escribir el fichero de prueba.');
    }
    if (!$repositorio->hayFicheroLocal() || !str_contains($servicio->obtenerEstado(), 'no se ha validado')) {
        throw new RuntimeException('Falló la detección del fichero existente.');
    }
    echo "Correcto: fichero existente sin afirmar que sea válido.\n";

    unlink($ruta);
    clearstatcache(true, $ruta);
    if ($repositorio->hayFicheroLocal() || !str_contains($servicio->obtenerEstado(), 'no hay un fichero')) {
        throw new RuntimeException('Falló la detección del fichero ausente.');
    }
    echo "Correcto: fichero ausente.\n";
} finally {
    if (is_file($ruta)) {
        unlink($ruta);
    }
}
