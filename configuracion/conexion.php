<?php
declare(strict_types=1);

function obtenerConfiguracionBD(): array
{
    $servidor = getenv('DB_HOST') ?: '127.0.0.1';
    $puerto = getenv('DB_PORT');
    $puerto = $puerto === false ? '3307' : $puerto;
    $baseDatos = getenv('DB_NAME') ?: 'atm_finder';
    $usuario = getenv('DB_USER') ?: 'atm_finder';
    $contrasena = getenv('DB_PASSWORD');

    if (!preg_match('/^[a-zA-Z0-9._-]+$/D', $servidor)
        || !preg_match('/^[a-zA-Z0-9_]+$/D', $baseDatos)
        || filter_var($puerto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
        throw new InvalidArgumentException('Configuración de MySQL no válida.');
    }
    if ($contrasena === false || $contrasena === '' || strtolower($usuario) === 'root') {
        throw new InvalidArgumentException('Configura un usuario MySQL no root y una contraseña local.');
    }

    return [
        'dsn' => "mysql:host=$servidor;port=$puerto;dbname=$baseDatos;charset=utf8mb4",
        'usuario' => $usuario,
        'contrasena' => $contrasena,
    ];
}

function crearConexion(): PDO
{
    $configuracion = obtenerConfiguracionBD();
    return new PDO($configuracion['dsn'], $configuracion['usuario'], $configuracion['contrasena'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
