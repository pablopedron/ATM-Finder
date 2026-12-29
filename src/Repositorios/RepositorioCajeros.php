<?php
declare(strict_types=1);

class RepositorioCajeros
{
    public function __construct(private PDO $conexion)
    {
    }

    public function guardarTodos(array $cajeros, string $idImportacion): void
    {
        $consulta = $this->conexion->prepare(
            'INSERT INTO cajeros (tipo_osm, id_osm, operador, direccion, latitud, longitud,
                accesibilidad, comision, horario, id_importacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) AS nuevo
             ON DUPLICATE KEY UPDATE operador = nuevo.operador, direccion = nuevo.direccion,
                latitud = nuevo.latitud, longitud = nuevo.longitud, accesibilidad = nuevo.accesibilidad,
                comision = nuevo.comision, horario = nuevo.horario, id_importacion = nuevo.id_importacion'
        );
        foreach ($cajeros as $cajero) {
            $consulta->execute([
                $cajero['tipo_osm'], $cajero['id_osm'], $cajero['operador'], $cajero['direccion'],
                number_format($cajero['latitud'], 7, '.', ''), number_format($cajero['longitud'], 7, '.', ''),
                $cajero['accesibilidad'], $cajero['comision'], $cajero['horario'], $idImportacion,
            ]);
        }
    }
}
