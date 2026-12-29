<?php
declare(strict_types=1);

class ServicioImportacion
{
    public function __construct(private PDO $conexion, private RepositorioFicheros $ficheros)
    {
    }

    // El llamador mantiene el bloqueo del fichero durante toda la operación.
    // Solo se reutiliza el ID devuelto por una descarga de esta misma ejecución.
    public function importar(?string $idDescarga = null): array
    {
        if ($this->conexion->inTransaction()) {
            throw new RuntimeException('La importación necesita una conexión sin transacción activa.');
        }
        $importaciones = new RepositorioImportaciones($this->conexion);
        try {
            $id = $idDescarga ?? $importaciones->iniciar();
        } catch (RuntimeException $error) {
            throw new RuntimeException('No se pudo iniciar el registro de importación.', 0, $error);
        }

        $fase = 'lectura y procesamiento del JSON';
        try {
            $json = $this->ficheros->leer();
            if ($idDescarga === null) {
                $importaciones->anotarDescarga($id, $this->ficheros->nombre());
            }
            $resultado = (new ProcesadorCajeros())->procesar($json);
            $unicos = [];
            foreach ($resultado['cajeros'] as $cajero) {
                $clave = $cajero['tipo_osm'] . ':' . $cajero['id_osm'];
                $unicos[$clave] = $cajero;
            }
            $procesados = $resultado['procesados'];
            $guardados = count($unicos);
            $omitidos = $procesados - $guardados;

            $fase = 'escritura en MySQL';
            if (!$this->conexion->beginTransaction()) {
                throw new RuntimeException('No se pudo iniciar la transacción.');
            }
            (new RepositorioCajeros($this->conexion))->guardarTodos($unicos, $id);
            $importaciones->finalizar($id, $procesados, $guardados, $omitidos);
            if (!$this->conexion->commit()) {
                throw new RuntimeException('No se pudo confirmar la transacción.');
            }
            return ['id' => $id, 'procesados' => $procesados, 'guardados' => $guardados, 'omitidos' => $omitidos];
        } catch (Throwable $error) {
            try {
                if ($this->conexion->inTransaction()) {
                    if (!$this->conexion->rollBack()) {
                        throw new RuntimeException('No se pudo revertir la transacción.');
                    }
                }
            } catch (Throwable $errorReversion) {
                throw new RuntimeException('No se pudo confirmar la reversión de la importación.', 0, $errorReversion);
            }
            try {
                $importaciones->marcarError($id);
            } catch (RuntimeException $errorRegistro) {
                throw new RuntimeException('Falló la importación y no se pudo registrar el error. Comprueba su estado en MySQL.', 0, $errorRegistro);
            }
            throw new RuntimeException('Falló la importación durante la fase de ' . $fase
                . '. No se han confirmado los cambios de esta ejecución.', 0, $error);
        }
    }
}
