<?php
declare(strict_types=1);

class ServicioDescarga
{
    public function __construct(
        private ClienteOverpass $cliente,
        private RepositorioFicheros $ficheros,
        private RepositorioImportaciones $importaciones
    ) {
    }

    public function descargar(): string
    {
        try {
            $id = $this->importaciones->iniciar();
        } catch (RuntimeException $error) {
            throw new RuntimeException('No se pudo iniciar el registro en MySQL.', 0, $error);
        }

        try {
            $json = $this->cliente->descargar();
            $this->validarRespuesta($json);
            $nombre = $this->ficheros->guardar($json);
            try {
                $this->importaciones->anotarDescarga($id, $nombre);
            } catch (RuntimeException $error) {
                throw new RuntimeException('JSON guardado, pero no se pudo registrar en MySQL.', 0, $error);
            }
            return $id;
        } catch (RuntimeException $error) {
            try {
                $this->importaciones->marcarError($id);
            } catch (RuntimeException $errorRegistro) {
                throw new RuntimeException($error->getMessage() . ' Tampoco se pudo registrar el error en MySQL.', 0, $errorRegistro);
            }
            throw $error;
        }
    }

    private function validarRespuesta(string $json): void
    {
        try {
            $datos = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('Overpass devolvió JSON incorrecto.', 0, $error);
        }
        if (!is_object($datos) || !isset($datos->elements) || !is_array($datos->elements)
            || property_exists($datos, 'remark')) {
            throw new RuntimeException('La respuesta de Overpass no tiene la estructura esperada o indica un error parcial.');
        }
    }
}
