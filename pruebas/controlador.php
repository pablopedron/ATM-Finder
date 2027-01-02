<?php
declare(strict_types=1);

$raiz = dirname(__DIR__);
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Repositorios/RepositorioCajeros.php';
require $raiz . '/src/Servicios/ServicioCajeros.php';
require $raiz . '/src/Controladores/ControladorCajeros.php';

// Datos sintéticos: comprueba el controlador y HTML, sin ejecutar SQL.
class RepositorioBusquedaPrueba extends RepositorioCajeros
{
    public array $llamadas = [];
    public function __construct(public int $total = 42, public bool $fallo = false) {}

    public function buscar(array $filtros = [], string $orden = 'operador', int $pagina = 1, int $porPagina = 20): array
    {
        $this->llamadas[] = [$filtros, $orden, $pagina, $porPagina];
        if ($this->fallo) {
            throw new PDOException('Detalle interno sintético');
        }
        $cajeros = $this->total > ($pagina - 1) * $porPagina ? [[
            'operador' => '<script>alert(1)</script>', 'direccion' => null,
            'accesibilidad' => 'limited', 'comision' => null,
        ]] : [];
        return ['cajeros' => $cajeros, 'total' => $this->total, 'pagina' => $pagina, 'por_pagina' => $porPagina];
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException('Falló: ' . $mensaje);
    }
    echo "Correcto: $mensaje\n";
}

function renderizar(ControladorCajeros $controlador, RepositorioBusquedaPrueba $repositorio, array $entrada): array
{
    http_response_code(200);
    ob_start();
    try {
        $controlador->mostrarInicio($entrada, $repositorio);
        return [http_response_code(), ob_get_contents()];
    } finally {
        ob_end_clean();
    }
}

ob_start(); // Mantener las cabeceras disponibles hasta finalizar las comprobaciones.
$controlador = new ControladorCajeros(new ServicioCajeros(new RepositorioFicheros($raiz . '/storage/cajeros.json')));
$repositorio = new RepositorioBusquedaPrueba();
[$codigo, $html] = renderizar($controlador, $repositorio, [
    'operador' => '  A"<  ', 'direccion' => 'Valencia', 'accesibilidad' => 'limited',
    'comision' => 'desconocido', 'orden' => 'direccion', 'pagina' => '2',
]);
comprobar($codigo === 200 && $repositorio->llamadas === [[[
    'operador' => 'A"<', 'direccion' => 'Valencia', 'accesibilidad' => 'limited', 'comision' => 'desconocido',
], 'direccion', 2, 20]], 'filtros validados y enviados al repositorio');
comprobar(str_contains($html, 'value="A&quot;&lt;"') && !str_contains($html, '<script>')
    && str_contains($html, '&lt;script&gt;'), 'escape de entradas y datos de OSM');
comprobar(str_contains($html, 'value="limited" selected') && str_contains($html, 'Dirección desconocida')
    && str_contains($html, 'Comisión según OSM: Desconocida'), 'selección conservada y valores desconocidos');
comprobar(str_contains($html, 'Página 2 de 3') && str_contains($html, 'operador=A%22%3C&amp;direccion=Valencia')
    && str_contains($html, 'pagina=3') && str_contains($html, 'pagina=1'), 'paginación con filtros conservados');

foreach ([['operador' => ['a']], ['direccion' => str_repeat('a', 121)], ['direccion' => "a\x00b"],
    ['operador' => "\xff"], ['accesibilidad' => 'otro'], ['comision' => ['no']], ['orden' => 'id DESC'],
    ['pagina' => '0'], ['pagina' => '1000001'], ['pagina' => '1.5'], ['pagina' => ['1']]] as $indice => $entrada) {
    $antes = count($repositorio->llamadas);
    [$codigo, $html] = renderizar($controlador, $repositorio, $entrada);
    comprobar($codigo === 400 && count($repositorio->llamadas) === $antes && str_contains($html, 'role="alert"'),
        'entrada inválida ' . ($indice + 1) . ' sin consultar el repositorio');
}
[$codigo, $html] = renderizar($controlador, new RepositorioBusquedaPrueba(0), []);
comprobar($codigo === 200 && str_contains($html, 'No hay cajeros que coincidan') && !str_contains($html, '>Siguiente<'), 'búsqueda vacía');
[$codigo, $html] = renderizar($controlador, $repositorio, ['pagina' => '999']);
comprobar($codigo === 200 && str_contains($html, 'No hay resultados en esta página') && str_contains($html, 'Primera página'), 'página fuera de los resultados');
[$codigo, $html] = renderizar($controlador, new RepositorioBusquedaPrueba(42, true), []);
comprobar($codigo === 503 && str_contains($html, 'No se pudo consultar la base de datos')
    && !str_contains($html, 'Detalle interno sintético') && !str_contains($html, 'No hay cajeros que coincidan'), 'error PDO sin filtrar detalles ni simular resultados vacíos');

ob_end_flush();
