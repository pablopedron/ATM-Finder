<?php
declare(strict_types=1);

class ControladorCajeros
{
    public function __construct(private ServicioCajeros $servicio)
    {
    }

    public function mostrarInicio(): void
    {
        $estado = $this->servicio->obtenerEstado();
        require dirname(__DIR__, 2) . '/vistas/inicio.php';
    }
}
