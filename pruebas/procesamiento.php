<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Servicios/ProcesadorCajeros.php';

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
    echo "Correcto: $mensaje\n";
}

function esperarFallo(callable $accion, string $mensaje): void
{
    try {
        $accion();
    } catch (RuntimeException $error) {
        comprobar(str_contains($error->getMessage(), $mensaje), 'excepcion: ' . $mensaje);
        return;
    }
    throw new RuntimeException('Se esperaba un fallo: ' . $mensaje);
}

// Datos sinteticos: no representan cajeros reales.
$procesador = new ProcesadorCajeros();
$nodo = ['type' => 'node', 'id' => 123, 'lat' => 39.47, 'lon' => -0.38, 'tags' => [
    'amenity' => 'atm', 'operator' => ' Entidad ficticia ', 'wheelchair' => 'yes', 'fee' => 'no',
    'opening_hours' => '24/7', 'addr:street' => 'Calle ficticia', 'addr:housenumber' => '8',
    'addr:city' => 'Valencia', 'addr:postcode' => '46000',
]];
$via = ['type' => 'way', 'id' => 123, 'center' => ['lat' => 0, 'lon' => 0], 'tags' => ['amenity' => 'atm']];
$relacion = ['type' => 'relation', 'id' => 123, 'center' => ['lat' => -90, 'lon' => 180], 'tags' => [
    'amenity' => 'atm', 'addr:full' => 'Lugar ficticio', 'operator' => ['invalido'], 'fee' => false,
    'wheelchair' => str_repeat('a', 101), 'opening_hours' => "a\x00b",
]];
$invalidos = [null, [], ['type' => 'area'] + $nodo, ['id' => 0] + $nodo, ['id' => -1] + $nodo,
    ['id' => '123'] + $nodo, ['id' => 1.5] + $nodo, ['id' => 1e30] + $nodo,
    ['lat' => '39.47'] + $nodo, ['lat' => 91] + $nodo, ['lon' => -181] + $nodo,
    ['lat' => null] + $nodo, ['lon' => true] + $nodo, ['tags' => ['amenity' => 'bank']] + $nodo,
    ['tags' => null] + $nodo, ['center' => null] + $via, ['center' => ['lat' => 1]] + $via,
];
$json = json_encode(['elements' => array_merge([$nodo, $via, $relacion], $invalidos)], JSON_THROW_ON_ERROR);
$resultado = $procesador->procesar($json);
comprobar($resultado['procesados'] === 20, 'todos los elementos contabilizados');
comprobar($resultado['omitidos'] === count($invalidos), 'elementos invalidos omitidos');
comprobar(count($resultado['cajeros']) === 3, 'tres tipos de OSM aceptados');
[$primero, $segundo, $tercero] = $resultado['cajeros'];
comprobar($primero === ['tipo_osm' => 'node', 'id_osm' => 123, 'operador' => 'Entidad ficticia',
    'direccion' => 'Calle ficticia 8, 46000 Valencia', 'latitud' => 39.47, 'longitud' => -0.38,
    'accesibilidad' => 'yes', 'comision' => 'no', 'horario' => '24/7'], 'normalizacion del nodo');
comprobar($segundo['tipo_osm'] === 'way' && $segundo['id_osm'] === 123 && $segundo['latitud'] === 0.0
    && $segundo['longitud'] === 0.0, 'centro de la via con coordenadas cero');
comprobar($segundo['operador'] === null && $segundo['direccion'] === null && $segundo['accesibilidad'] === null
    && $segundo['comision'] === null && $segundo['horario'] === null, 'etiquetas ausentes como NULL');
comprobar($tercero['tipo_osm'] === 'relation' && $tercero['id_osm'] === 123 && $tercero['latitud'] === -90.0
    && $tercero['longitud'] === 180.0, 'centro de relacion en limites geograficos');
comprobar($tercero['direccion'] === 'Lugar ficticio' && $tercero['operador'] === null
    && $tercero['accesibilidad'] === null && $tercero['comision'] === null && $tercero['horario'] === null,
    'direccion completa y etiquetas invalidas desconocidas');
comprobar($procesador->procesar('{"elements":[]}') === ['cajeros' => [], 'procesados' => 0, 'omitidos' => 0], 'array vacio valido');
foreach (['{', '[]', '{}', '{"elements":{}}', '{"elements":null}', '{"elements":[],"remark":"timeout"}'] as $invalido) {
    esperarFallo(fn () => $procesador->procesar($invalido), $invalido === '{' ? 'JSON correcto' : 'estructura esperada');
}
$desbordado = str_replace('39.47', '1e999', json_encode(['elements' => [$nodo]], JSON_THROW_ON_ERROR));
comprobar($procesador->procesar($desbordado)['omitidos'] === 1, 'coordenada infinita rechazada');
comprobar(count($procesador->procesar(json_encode(['elements' => [$nodo, $nodo]], JSON_THROW_ON_ERROR))['cajeros']) === 2,
    'duplicados conservados para la importacion por clave OSM');

$ruta = tempnam(sys_get_temp_dir(), 'atm_');
if ($ruta === false) {
    throw new RuntimeException('No se pudo crear el fichero de prueba.');
}
try {
    $ficheros = new RepositorioFicheros($ruta);
    $ficheros->guardar($json);
    comprobar($ficheros->leer() === $json, 'lectura real sin modificar el JSON');
    comprobar($procesador->procesar($ficheros->leer()) === $resultado, 'procesamiento desde fichero local');
    $ficheros->guardar(str_repeat('x', 2 * 1024 * 1024 + 1));
    esperarFallo(fn () => $ficheros->leer(), 'supera 2 MiB');
    unlink($ruta);
    clearstatcache(true, $ruta);
    esperarFallo(fn () => $ficheros->leer(), 'fichero local legible');
} finally {
    if (is_file($ruta)) {
        unlink($ruta);
    }
}
