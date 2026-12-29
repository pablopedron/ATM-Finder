<?php
declare(strict_types=1);

class RepositorioFicheros
{
    public function __construct(private string $rutaJson)
    {
    }

    public function nombre(): string
    {
        return basename($this->rutaJson);
    }

    public function hayFicheroLocal(): bool
    {
        return is_file($this->rutaJson) && is_readable($this->rutaJson);
    }

    public function leer(): string
    {
        if (!$this->hayFicheroLocal()) {
            throw new RuntimeException('No hay un fichero local legible de cajeros.');
        }
        $limite = 2 * 1024 * 1024;
        $json = @file_get_contents($this->rutaJson, false, null, 0, $limite + 1);
        if ($json === false || strlen($json) > $limite) {
            throw new RuntimeException('No se pudo leer el JSON local o supera 2 MiB.');
        }
        return $json;
    }

    public function guardar(string $json): string
    {
        $directorio = realpath(dirname($this->rutaJson));
        if ($directorio === false || !is_dir($directorio) || !is_writable($directorio)) {
            throw new RuntimeException('El directorio privado no permite guardar el JSON.');
        }
        $temporal = @tempnam($directorio, 'atm_');
        if ($temporal === false) {
            throw new RuntimeException('No se pudo crear el fichero temporal.');
        }
        try {
            // El temporal debe estar en el mismo directorio para reemplazar el JSON de forma atómica.
            if (dirname($temporal) !== $directorio
                || @file_put_contents($temporal, $json) !== strlen($json)) {
                throw new RuntimeException('No se pudo escribir el JSON completo.');
            }
            if (!@rename($temporal, $this->rutaJson)) {
                throw new RuntimeException('No se pudo reemplazar el fichero local.');
            }
            return basename($this->rutaJson);
        } finally {
            if (is_file($temporal)) {
                @unlink($temporal);
            }
        }
    }
}
