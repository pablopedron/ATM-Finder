<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/configuracion/conexion.php';
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Repositorios/RepositorioImportaciones.php';
require $raiz . '/src/Repositorios/RepositorioCajeros.php';
require $raiz . '/src/Servicios/ProcesadorCajeros.php';
require $raiz . '/src/Servicios/ServicioImportacion.php';

// Solo para una base de pruebas vacía, migrada previamente con Flyway.
if (getenv('DB_NAME') !== 'atm_finder_pruebas') {
    fwrite(STDERR, "Usa una base desechable llamada atm_finder_pruebas.\n");
    exit(1);
}
function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
    echo "Correcto: $mensaje\n";
}

$ruta = null;
$codigo = 0;
try {
    $conexion = crearConexion();
    if ($conexion->query('SELECT DATABASE()')->fetchColumn() !== 'atm_finder_pruebas'
        || (int) $conexion->query('SELECT COUNT(*) FROM cajeros')->fetchColumn() !== 0
        || (int) $conexion->query('SELECT COUNT(*) FROM importaciones')->fetchColumn() !== 0) {
        throw new RuntimeException('La base de pruebas debe estar vacía.');
    }
    $ruta = tempnam(sys_get_temp_dir(), 'atm_');
    if ($ruta === false) {
        throw new RuntimeException('No se pudo crear el fichero de prueba.');
    }
    $ficheros = new RepositorioFicheros($ruta);
    $servicio = new ServicioImportacion($conexion, $ficheros);
    // Identificadores, coordenadas y etiquetas sintéticos: no consultar Overpass.
    $json = '{"elements":[{"type":"node","id":1,"lat":39.4,"lon":-0.4,"tags":{"amenity":"atm","operator":"Sintético"}},'
        . '{"type":"way","id":1,"center":{"lat":39.4,"lon":-0.4},"tags":{"amenity":"atm"}}]}';
    $ficheros->guardar($json);
    $primera = $servicio->importar();
    comprobar($primera['guardados'] === 2, 'primera importación de dos objetos');
    $idInterno = $conexion->query("SELECT id FROM cajeros WHERE tipo_osm = 'node'")->fetchColumn();
    $ficheros->guardar(str_replace('Sintético', 'Actualizado', $json));
    $segunda = $servicio->importar();
    comprobar((int) $conexion->query('SELECT COUNT(*) FROM cajeros')->fetchColumn() === 2, 'segunda importación sin duplicados');
    $fila = $conexion->query("SELECT id, operador, comision, id_importacion FROM cajeros WHERE tipo_osm = 'node'")->fetch();
    comprobar((string) $fila['id'] === (string) $idInterno && $fila['operador'] === 'Actualizado'
        && $fila['comision'] === null && (string) $fila['id_importacion'] === $segunda['id'], 'actualización y clave foránea correctas');
    $registro = $conexion->query('SELECT estado, procesados, guardados, omitidos FROM importaciones ORDER BY id DESC LIMIT 1')->fetch();
    comprobar($registro['estado'] === 'correcta' && (int) $registro['procesados'] === 2
        && (int) $registro['guardados'] === 2 && (int) $registro['omitidos'] === 0, 'contadores persistidos');
    $ficheros->guardar($json);
    // Provocar un fallo al finalizar un registro ya cerrado, después de los upserts.
    try {
        $servicio->importar($segunda['id']);
        throw new LogicException('Se esperaba un fallo al finalizar.');
    } catch (RuntimeException $error) {
        comprobar(!$conexion->inTransaction(), 'transacción revertida');
    }
    comprobar($conexion->query("SELECT operador FROM cajeros WHERE tipo_osm = 'node'")->fetchColumn() === 'Actualizado', 'los cambios de la transacción fallida no persisten');
    echo "La base de pruebas conserva únicamente los registros sintéticos de esta prueba.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof PDOException ? "No se pudo ejecutar la prueba MySQL.\n" : $error->getMessage() . PHP_EOL);
    $codigo = 1;
} finally {
    if (is_string($ruta) && is_file($ruta)) {
        unlink($ruta);
    }
}
exit($codigo);
