<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc > 2 || ($argc === 2 && $argv[1] !== '--descargar')) {
    fwrite(STDERR, "Uso: php scripts/importar.php [--descargar]\n");
    exit(1);
}

$raiz = dirname(__DIR__);
$ajustes = require $raiz . '/configuracion/ajustes.php';
require $raiz . '/configuracion/conexion.php';
require $raiz . '/src/Servicios/ClienteOverpass.php';
require $raiz . '/src/Servicios/ServicioDescarga.php';
require $raiz . '/src/Servicios/ProcesadorCajeros.php';
require $raiz . '/src/Servicios/ServicioImportacion.php';
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Repositorios/RepositorioImportaciones.php';
require $raiz . '/src/Repositorios/RepositorioCajeros.php';

umask(0077);
$bloqueo = @fopen(dirname($ajustes['ruta_json']) . '/importacion.lock', 'c');
if ($bloqueo === false) {
    fwrite(STDERR, "No se pudo abrir el bloqueo de importación.\n");
    exit(1);
}
if (!flock($bloqueo, LOCK_EX | LOCK_NB)) {
    fclose($bloqueo);
    fwrite(STDERR, "Ya hay una importación en curso o no se pudo obtener el bloqueo.\n");
    exit(1);
}

$codigo = 0;
try {
    try {
        $conexion = crearConexion();
    } catch (PDOException $error) {
        throw new RuntimeException('No se pudo conectar con MySQL. Comprueba PDO y la configuración local.', 0, $error);
    }
    $ficheros = new RepositorioFicheros($ajustes['ruta_json']);
    $idDescarga = null;
    if ($argc === 2) {
        $idDescarga = (new ServicioDescarga(
            new ClienteOverpass($ajustes['zona_overpass']),
            $ficheros,
            new RepositorioImportaciones($conexion)
        ))->descargar();
    }
    $resultado = (new ServicioImportacion($conexion, $ficheros))->importar($idDescarga);
    echo 'Importación: ' . $resultado['id'] . PHP_EOL;
    echo 'Procesados: ' . $resultado['procesados'] . PHP_EOL;
    echo 'Guardados (nuevos o actualizados): ' . $resultado['guardados'] . PHP_EOL;
    echo 'Omitidos: ' . $resultado['omitidos'] . PHP_EOL;
} catch (RuntimeException | InvalidArgumentException $error) {
    fwrite(STDERR, $error instanceof PDOException ? "Error de MySQL.\n" : $error->getMessage() . PHP_EOL);
    $codigo = 1;
} finally {
    fclose($bloqueo);
}
exit($codigo);
