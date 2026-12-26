<?php
declare(strict_types=1);

class ServicioCajeros
{
    public function __construct(private RepositorioFicheros $repositorio)
    {
    }

    public function obtenerEstado(): string
    {
        if ($this->repositorio->hayFicheroLocal()) {
            return 'Hay un fichero local. Su contenido aún no se ha validado.';
        }

        return 'Todavía no hay un fichero local de cajeros.';
    }
}
