<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/configuracion/conexion.php';
require $raiz . '/src/Repositorios/RepositorioCajeros.php';
require $raiz . '/src/Repositorios/RepositorioImportaciones.php';

if (getenv('DB_NAME') !== 'atm_finder_pruebas') {
    fwrite(STDERR, "Usa una base desechable llamada atm_finder_pruebas.\n");
    exit(1);
}
function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException('Falló: ' . $mensaje);
    }
    echo "Correcto: $mensaje\n";
}

$conexion = null;
$codigo = 0;
try {
    $conexion = crearConexion();
    if ($conexion->query('SELECT DATABASE()')->fetchColumn() !== 'atm_finder_pruebas'
        || (int) $conexion->query('SELECT COUNT(*) FROM cajeros')->fetchColumn() !== 0
        || (int) $conexion->query('SELECT COUNT(*) FROM importaciones')->fetchColumn() !== 0) {
        throw new RuntimeException('La base de pruebas debe estar vacía y migrada con Flyway.');
    }
    $conexion->beginTransaction();
    $id = (new RepositorioImportaciones($conexion))->iniciar();
    $repositorio = new RepositorioCajeros($conexion);
    // Cajeros completamente sintéticos; no representan ubicaciones ni entidades reales.
    $base = ['tipo_osm' => 'node', 'latitud' => 39.4, 'longitud' => -0.4, 'horario' => null];
    $repositorio->guardarTodos([
        $base + ['id_osm' => 1, 'operador' => 'Demo A %_!', 'direccion' => 'Zona A', 'accesibilidad' => 'yes', 'comision' => 'no'],
        $base + ['id_osm' => 2, 'operador' => 'Demo B', 'direccion' => 'Zona B', 'accesibilidad' => 'limited', 'comision' => 'yes'],
        $base + ['id_osm' => 3, 'operador' => null, 'direccion' => null, 'accesibilidad' => null, 'comision' => null],
    ], $id);
    $resultado = $repositorio->buscar(['operador' => 'Demo', 'direccion' => 'Zona', 'accesibilidad' => 'yes', 'comision' => 'no']);
    comprobar($resultado['total'] === 1 && count($resultado['cajeros']) === 1 && (int) $resultado['cajeros'][0]['id_osm'] === 1, 'filtros combinados');
    comprobar($repositorio->buscar(['operador' => '%_!'])['total'] === 1, 'comodines tratados como texto literal');
    comprobar($repositorio->buscar(['operador' => "' OR 1=1 --"])['total'] === 0, 'texto de búsqueda no altera el SQL');
    $resultado = $repositorio->buscar(['comision' => 'desconocido', 'accesibilidad' => 'desconocido']);
    comprobar($resultado['total'] === 1 && $resultado['cajeros'][0]['comision'] === null, 'desconocidos conservados');
    for ($pagina = 1; $pagina <= 3; $pagina++) {
        $resultado = $repositorio->buscar([], 'operador', $pagina, 1);
        comprobar($resultado['total'] === 3 && count($resultado['cajeros']) === 1
            && (int) $resultado['cajeros'][0]['id_osm'] === $pagina, 'orden y página ' . $pagina);
    }
    $resultado = $repositorio->buscar([], 'operador', 4, 1);
    comprobar($resultado['total'] === 3 && $resultado['cajeros'] === [], 'página sin resultados');
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof PDOException ? "No se pudo ejecutar la prueba MySQL.\n" : $error->getMessage() . PHP_EOL);
    $codigo = 1;
} finally {
    if ($conexion instanceof PDO && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
}
exit($codigo);
