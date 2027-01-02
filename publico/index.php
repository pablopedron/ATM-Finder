<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($ruta !== '/' && $ruta !== '/index.php') {
    http_response_code(404);
    exit('Página no encontrada.');
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($metodo !== 'GET' && $metodo !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Método no permitido.');
}

$raiz = dirname(__DIR__);
$ajustes = require $raiz . '/configuracion/ajustes.php';
require $raiz . '/configuracion/conexion.php';
require $raiz . '/src/Repositorios/RepositorioCajeros.php';
require $raiz . '/src/Repositorios/RepositorioFicheros.php';
require $raiz . '/src/Servicios/ServicioCajeros.php';
require $raiz . '/src/Controladores/ControladorCajeros.php';

$repositorio = new RepositorioFicheros($ajustes['ruta_json']);
$servicio = new ServicioCajeros($repositorio);
$controlador = new ControladorCajeros($servicio);
$controlador->mostrarInicio($_GET);
