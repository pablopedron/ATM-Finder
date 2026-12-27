<?php
declare(strict_types=1);

require dirname(__DIR__) . '/configuracion/conexion.php';

if (in_array('--integracion', $argv, true)) {
    try {
        $conexion = crearConexion();
        $consulta = $conexion->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (?, ?, ?)');
        $consulta->execute(['cajeros', 'importaciones', 'flyway_schema_history']);
        if ((int) $consulta->fetchColumn() !== 3) {
            throw new RuntimeException('Faltan tablas o el historial de Flyway.');
        }
        echo "Correcto: conexión PDO y tres tablas presentes.\n";
    } catch (Throwable $error) {
        fwrite(STDERR, "No se pudo verificar MySQL. Revisa PDO, las variables y las migraciones.\n");
        exit(1);
    }
    exit(0);
}

// Valores sintéticos solo para probar la configuración, sin conectar a MySQL.
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3307');
putenv('DB_NAME=atm_prueba');
putenv('DB_USER=usuario_prueba');
putenv('DB_PASSWORD=valor_sintetico');
$configuracion = obtenerConfiguracionBD();
if ($configuracion['dsn'] !== 'mysql:host=127.0.0.1;port=3307;dbname=atm_prueba;charset=utf8mb4'
    || $configuracion['usuario'] !== 'usuario_prueba') {
    throw new RuntimeException('Falló la construcción de la configuración.');
}
echo "Correcto: configuración PDO.\n";

foreach ([['DB_PORT', '70000', '3307'], ['DB_PORT', '0', '3307'], ['DB_NAME', 'mal;nombre', 'atm_prueba'],
    ['DB_HOST', 'mal;host', '127.0.0.1'], ['DB_USER', 'root', 'usuario_prueba'],
    ['DB_PASSWORD', '', 'valor_sintetico']] as [$variable, $invalido, $valido]) {
    putenv("$variable=$invalido");
    try {
        obtenerConfiguracionBD();
        throw new RuntimeException("No se rechazó $variable.");
    } catch (InvalidArgumentException $error) {
        echo "Correcto: se rechaza $variable no válido.\n";
    } finally {
        putenv("$variable=$valido");
    }
}
