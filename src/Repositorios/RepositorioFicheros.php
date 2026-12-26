<?php
declare(strict_types=1);

class RepositorioFicheros
{
    public function __construct(private string $rutaJson)
    {
    }

    public function hayFicheroLocal(): bool
    {
        return is_file($this->rutaJson) && is_readable($this->rutaJson);
    }
}
