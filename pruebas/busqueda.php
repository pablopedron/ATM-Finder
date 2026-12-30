<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/Repositorios/RepositorioCajeros.php';

// Doble de PDO con datos sintéticos: comprueba llamadas y parámetros, no ejecuta SQL.
class ConexionBusqueda extends PDO
{
    public array $consultas = [];
    public function __construct(public bool $fallo = false) {}
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $consulta = new ConsultaBusqueda($query, $this->fallo);
        $this->consultas[] = $consulta;
        return $consulta;
    }
}

class ConsultaBusqueda extends PDOStatement
{
    public array $parametros = [];
    public ?array $ejecutados = null;
    public function __construct(public string $sql, private bool $fallo) {}
    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $this->parametros[$param] = [$value, $type];
        return true;
    }
    public function execute(?array $params = null): bool
    {
        if ($this->fallo) {
            throw new PDOException('Fallo sintético.');
        }
        $this->ejecutados = $params;
        return true;
    }
    public function fetchColumn(int $column = 0): mixed { return '42'; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return [['id' => 1, 'operador' => null]];
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException('Falló: ' . $mensaje);
    }
    echo "Correcto: $mensaje\n";
}

$conexion = new ConexionBusqueda();
$repositorio = new RepositorioCajeros($conexion);
$resultado = $repositorio->buscar();
[$recuento, $listado] = $conexion->consultas;
comprobar($recuento->sql === 'SELECT COUNT(*) FROM cajeros' && $recuento->ejecutados === [], 'recuento sin filtros');
comprobar(str_contains($listado->sql, 'ORDER BY operador IS NULL, operador ASC, id ASC LIMIT ? OFFSET ?'), 'orden predeterminado estable');
comprobar($listado->parametros === [1 => [20, PDO::PARAM_INT], 2 => [0, PDO::PARAM_INT]], 'paginación entera');
comprobar($resultado === ['cajeros' => [['id' => 1, 'operador' => null]], 'total' => 42, 'pagina' => 1, 'por_pagina' => 20], 'resultado y campos desconocidos');

$texto = "Entidad ' OR 1=1 -- %_!";
$resultado = $repositorio->buscar(['operador' => $texto, 'direccion' => 'Valencia', 'accesibilidad' => 'limited', 'comision' => 'desconocido'], 'direccion', 3, 5);
[$recuento, $listado] = array_slice($conexion->consultas, -2);
$donde = " WHERE operador LIKE ? ESCAPE '!' AND direccion LIKE ? ESCAPE '!' AND accesibilidad = ? AND comision IS NULL";
comprobar($recuento->sql === 'SELECT COUNT(*) FROM cajeros' . $donde && str_contains($listado->sql, $donde), 'mismos filtros en recuento y listado');
$valores = ["%Entidad ' OR 1=1 -- !%!_!!%", '%Valencia%', 'limited'];
comprobar($recuento->ejecutados === $valores && !str_contains($listado->sql, $texto), 'texto literal y parámetros separados');
comprobar($listado->parametros === [1 => [$valores[0], PDO::PARAM_STR], 2 => [$valores[1], PDO::PARAM_STR], 3 => ['limited', PDO::PARAM_STR], 4 => [5, PDO::PARAM_INT], 5 => [10, PDO::PARAM_INT]], 'parámetros y desplazamiento correctos');
comprobar(str_contains($listado->sql, 'ORDER BY direccion IS NULL, direccion ASC, id ASC'), 'orden por dirección');
$repositorio->buscar(['operador' => '  ', 'accesibilidad' => 'desconocido', 'comision' => 'no'], 'recientes');
[$recuento, $listado] = array_slice($conexion->consultas, -2);
comprobar($recuento->sql === 'SELECT COUNT(*) FROM cajeros WHERE accesibilidad IS NULL AND comision = ?' && $recuento->ejecutados === ['no'], 'desconocido distinto de no y filtro vacío ignorado');
comprobar(str_contains($listado->sql, 'ORDER BY id_importacion DESC, id ASC'), 'orden por importación');

$invalidos = [
    [['id' => '1']], [['operador' => ['a']]], [['operador' => str_repeat('a', 121)]],
    [['direccion' => "a\x00b"]], [['operador' => "\xff"]], [['accesibilidad' => 'otro']],
    [['comision' => 'limited']], [[], 'id; DROP TABLE cajeros'], [[], 'operador', 0],
    [[], 'operador', 1000001], [[], 'operador', 1, 0], [[], 'operador', 1, 101],
];
foreach ($invalidos as $indice => $argumentos) {
    $antes = count($conexion->consultas);
    try {
        $repositorio->buscar(...$argumentos);
        throw new LogicException('Se esperaba un filtro inválido.');
    } catch (InvalidArgumentException $error) {
        comprobar(count($conexion->consultas) === $antes, 'entrada inválida ' . ($indice + 1) . ' sin consultar PDO');
    }
}
try {
    (new RepositorioCajeros(new ConexionBusqueda(true)))->buscar();
    throw new LogicException('Se esperaba un fallo de PDO.');
} catch (PDOException $error) {
    comprobar($error->getMessage() === 'Fallo sintético.', 'el fallo de PDO no se oculta');
}
