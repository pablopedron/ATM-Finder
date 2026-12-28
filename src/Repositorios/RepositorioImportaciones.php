<?php
declare(strict_types=1);

class RepositorioImportaciones
{
    public function __construct(private PDO $conexion)
    {
    }

    public function iniciar(): string
    {
        $consulta = $this->conexion->prepare('INSERT INTO importaciones (estado) VALUES (?)');
        $consulta->execute(['pendiente']);
        $id = $this->conexion->lastInsertId();
        if ($id === false || $id === '0') {
            throw new RuntimeException('No se obtuvo el identificador de importación.');
        }
        return $id;
    }

    public function anotarDescarga(string $id, string $nombre): void
    {
        $consulta = $this->conexion->prepare(
            "UPDATE importaciones SET nombre_fichero = ? WHERE id = ? AND estado = 'pendiente'"
        );
        $consulta->execute([$nombre, $id]);
        if ($consulta->rowCount() !== 1) {
            throw new RuntimeException('No se pudo registrar el fichero de la descarga.');
        }
    }

    public function marcarError(string $id): void
    {
        $consulta = $this->conexion->prepare(
            "UPDATE importaciones SET estado = 'error' WHERE id = ? AND estado = 'pendiente'"
        );
        $consulta->execute([$id]);
        if ($consulta->rowCount() !== 1) {
            throw new RuntimeException('No se pudo registrar el estado de error.');
        }
    }
}
