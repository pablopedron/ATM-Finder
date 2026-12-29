<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Repositorios/RepositorioImportaciones.php';
require $raiz . '/src/Repositorios/RepositorioCajeros.php';
require $raiz . '/src/Servicios/ProcesadorCajeros.php';
require $raiz . '/src/Servicios/ServicioImportacion.php';

// Datos sintéticos. Este doble de PDO registra llamadas; no ejecuta SQL.
class ConexionSintetica extends PDO
{
    public array $eventos = [];
    private bool $transaccion = false;
    public int $escrituras = 0;

    public function __construct(public ?string $fallo = null) {}
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new ConsultaSintetica($this, $query);
    }
    public function lastInsertId(?string $name = null): string|false { return '7'; }
    public function beginTransaction(): bool { $this->eventos[] = 'begin'; return $this->transaccion = true; }
    public function inTransaction(): bool { return $this->transaccion; }
    public function commit(): bool { $this->eventos[] = 'commit'; $this->transaccion = false; return true; }
    public function rollBack(): bool { $this->eventos[] = 'rollback'; $this->transaccion = false; return true; }
}

class ConsultaSintetica extends PDOStatement
{
    public function __construct(private ConexionSintetica $conexion, private string $sql) {}
    public function execute(?array $params = null): bool
    {
        $this->conexion->eventos[] = [$this->sql, $params, $this->conexion->inTransaction()];
        if (str_starts_with($this->sql, 'INSERT INTO cajeros') && ++$this->conexion->escrituras === 2
            && $this->conexion->fallo === 'cajero') {
            throw new PDOException('Fallo sintético al guardar el segundo cajero.');
        }
        if (str_contains($this->sql, "estado = 'correcta'") && $this->conexion->fallo === 'registro') {
            throw new PDOException('Fallo sintético al finalizar el registro.');
        }
        return true;
    }
    public function rowCount(): int { return 1; }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException('Falló: ' . $mensaje);
    }
    echo "Correcto: $mensaje\n";
}

function esperarFallo(ServicioImportacion $servicio, ?string $id = null): void
{
    try {
        $servicio->importar($id);
    } catch (RuntimeException $error) {
        comprobar(str_contains($error->getMessage(), 'Falló la importación'), 'error comunicado');
        return;
    }
    throw new RuntimeException('Se esperaba un error.');
}

$directorio = sys_get_temp_dir() . '/atm_' . bin2hex(random_bytes(8));
if (!mkdir($directorio, 0700)) {
    throw new RuntimeException('No se pudo crear el directorio de prueba.');
}
$ruta = $directorio . '/cajeros.json';
$ficheros = new RepositorioFicheros($ruta);
$json = '{"elements":[{"type":"node","id":1,"lat":39.4,"lon":-0.4,"tags":{"amenity":"atm","operator":"Anterior"}},'
    . '{"type":"node","id":1,"lat":39.5,"lon":-0.4,"tags":{"amenity":"atm","operator":"Entidad \' sintética"}},'
    . '{"type":"way","id":1,"center":{"lat":39.4,"lon":-0.4},"tags":{"amenity":"atm"}},{}]}';
try {
    $ficheros->guardar($json);
    $conexion = new ConexionSintetica();
    $resultado = (new ServicioImportacion($conexion, $ficheros))->importar();
    comprobar($resultado === ['id' => '7', 'procesados' => 4, 'guardados' => 2, 'omitidos' => 2], 'contadores y clave compuesta');
    $eventos = $conexion->eventos;
    comprobar(count($eventos) === 7 && $eventos[2] === 'begin' && $eventos[6] === 'commit', 'orden de registro y transacción');
    comprobar($eventos[1][1] === ['cajeros.json', '7'], 'nombre asociado al nuevo registro');
    comprobar($eventos[3][1] === ['node', 1, "Entidad ' sintética", null, '39.5000000', '-0.4000000', null, null, null, '7'], 'último duplicado válido y valores desconocidos');
    comprobar(str_contains($eventos[3][0], 'ON DUPLICATE KEY UPDATE') && !str_contains($eventos[3][0], 'sintética') && substr_count($eventos[3][0], '?') === 10, 'SQL parametrizado con actualización');
    comprobar($eventos[4][1][0] === 'way' && $eventos[4][1][1] === 1, 'tipos OSM distintos no se fusionan');
    comprobar($eventos[3][2] && $eventos[4][2] && $eventos[5][2] && $eventos[5][1] === [4, 2, 2, '7'], 'cajeros y contadores en la misma transacción');
    comprobar($ficheros->leer() === $json, 'JSON original intacto');

    $conexion = new ConexionSintetica();
    $resultado = (new ServicioImportacion($conexion, $ficheros))->importar('9');
    comprobar($resultado['id'] === '9' && $conexion->eventos[0] === 'begin' && $conexion->eventos[1][1][9] === '9', 'reutilización del registro de una descarga de la misma ejecución');

    foreach (['cajero', 'registro'] as $fallo) {
        $conexion = new ConexionSintetica($fallo);
        esperarFallo(new ServicioImportacion($conexion, $ficheros));
        $eventos = $conexion->eventos;
        $ultimo = $eventos[count($eventos) - 1];
        comprobar(!in_array('commit', $eventos, true) && $eventos[count($eventos) - 2] === 'rollback', 'reversión solicitada tras fallo de ' . $fallo);
        comprobar(str_contains($ultimo[0], "estado = 'error'") && !$ultimo[2], 'error registrado fuera de la transacción');
    }
    $ficheros->guardar('{');
    $conexion = new ConexionSintetica();
    esperarFallo(new ServicioImportacion($conexion, $ficheros));
    comprobar(!in_array('begin', $conexion->eventos, true) && $conexion->escrituras === 0, 'JSON inválido sin escrituras de cajeros');
    $ficheros->guardar('{"elements":[]}');
    $conexion = new ConexionSintetica();
    $resultado = (new ServicioImportacion($conexion, $ficheros))->importar();
    comprobar($resultado['guardados'] === 0 && $conexion->escrituras === 0 && in_array('commit', $conexion->eventos, true), 'respuesta vacía válida');
} finally {
    if (is_file($ruta)) {
        unlink($ruta);
    }
    rmdir($directorio);
}
