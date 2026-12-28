<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/src/Servicios/ClienteOverpass.php';
require $raiz . '/src/Servicios/ServicioDescarga.php';
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Repositorios/RepositorioImportaciones.php';

// Dobles de prueba con datos sintéticos, sin Internet ni MySQL.
class ClienteSintetico extends ClienteOverpass
{
    public int $peticiones = 0;

    public function __construct(private ?string $respuesta)
    {
    }

    public function descargar(): string
    {
        $this->peticiones++;
        return $this->respuesta ?? throw new RuntimeException('Fallo HTTP simulado.');
    }
}

class RegistroSintetico extends RepositorioImportaciones
{
    public array $eventos = [];

    public function __construct(private ?string $fallo = null)
    {
    }

    public function iniciar(): string
    {
        $this->eventos[] = 'inicio';
        if ($this->fallo === 'inicio') {
            throw new RuntimeException('Fallo de registro simulado.');
        }
        return '1';
    }

    public function anotarDescarga(string $id, string $nombre): void
    {
        if ($this->fallo === 'anotar') {
            throw new RuntimeException('Fallo de registro simulado.');
        }
        $this->eventos[] = "$id:$nombre";
    }

    public function marcarError(string $id): void
    {
        $this->eventos[] = "$id:error";
        if ($this->fallo === 'error') {
            throw new RuntimeException('Fallo de registro simulado.');
        }
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
    echo "Correcto: $mensaje\n";
}

function esperarFallo(ServicioDescarga $servicio, string $mensaje): void
{
    try {
        $servicio->descargar();
    } catch (RuntimeException $error) {
        comprobar(str_contains($error->getMessage(), $mensaje), 'excepción: ' . $mensaje);
        return;
    }
    throw new RuntimeException('Se esperaba un fallo: ' . $mensaje);
}

$directorio = sys_get_temp_dir() . '/atm_' . bin2hex(random_bytes(8));
if (!mkdir($directorio, 0700)) {
    throw new RuntimeException('No se pudo crear el directorio de prueba.');
}
$ruta = $directorio . '/cajeros.json';
$original = "{\n  \"elements\": []\n}\n";
$nuevo = '{"elements":[{"type":"node","id":1,"lat":39.47,"lon":-0.38}]}';
try {
    $ficheros = new RepositorioFicheros($ruta);
    $registro = new RegistroSintetico();
    $cliente = new ClienteSintetico($original);
    $servicio = new ServicioDescarga($cliente, $ficheros, $registro);
    comprobar($servicio->descargar() === '1', 'identificador de importación');
    comprobar(file_get_contents($ruta) === $original, 'JSON bruto conservado byte a byte');
    comprobar($registro->eventos === ['inicio', '1:cajeros.json'], 'registro pendiente con nombre');
    comprobar($cliente->peticiones === 1, 'una sola petición');

    foreach ([null, '{', '[]', '{}', '{"elements":{}}', '{"elements":[],"remark":"timeout"}'] as $respuesta) {
        $registro = new RegistroSintetico();
        $servicio = new ServicioDescarga(new ClienteSintetico($respuesta), $ficheros, $registro);
        esperarFallo($servicio, $respuesta === null ? 'Fallo HTTP' : 'Overpass');
        comprobar(file_get_contents($ruta) === $original, 'se conserva el fichero anterior');
        comprobar($registro->eventos === ['inicio', '1:error'], 'se registra el fallo');
    }
    $registro = new RegistroSintetico('inicio');
    $cliente = new ClienteSintetico($nuevo);
    esperarFallo(new ServicioDescarga($cliente, $ficheros, $registro), 'No se pudo iniciar');
    comprobar($cliente->peticiones === 0 && file_get_contents($ruta) === $original, 'sin descarga si falla el registro inicial');

    mkdir($directorio . '/destino');
    $registro = new RegistroSintetico();
    esperarFallo(new ServicioDescarga(new ClienteSintetico($nuevo), new RepositorioFicheros($directorio . '/destino'), $registro), 'reemplazar');
    comprobar(glob($directorio . '/atm_*') === [], 'temporal eliminado tras fallo de escritura');
    comprobar($registro->eventos === ['inicio', '1:error'], 'fallo de escritura registrado');
    rmdir($directorio . '/destino');

    $registro = new RegistroSintetico('error');
    esperarFallo(new ServicioDescarga(new ClienteSintetico(null), $ficheros, $registro), 'Tampoco se pudo registrar');
    comprobar(file_get_contents($ruta) === $original, 'fichero intacto aunque falle el registro de error');

    $registro = new RegistroSintetico('anotar');
    esperarFallo(new ServicioDescarga(new ClienteSintetico($nuevo), $ficheros, $registro), 'JSON guardado');
    comprobar(file_get_contents($ruta) === $nuevo, 'JSON válido guardado aunque falle el registro posterior');
    comprobar($registro->eventos === ['inicio', '1:error'], 'fallo posterior registrado');
    $registro = new RegistroSintetico();
    comprobar((new ServicioDescarga(new ClienteSintetico($original), $ficheros, $registro))->descargar() === '1', 'reemplazo correcto');
    comprobar(file_get_contents($ruta) === $original && glob($directorio . '/atm_*') === [], 'reemplazo completo sin temporales');
} finally {
    if (is_file($ruta)) {
        unlink($ruta);
    }
    if (is_dir($directorio . '/destino')) {
        rmdir($directorio . '/destino');
    }
    rmdir($directorio);
}
