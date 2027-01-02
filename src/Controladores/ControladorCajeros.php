<?php
declare(strict_types=1);

class ControladorCajeros
{
    private const OPCIONES = [
        'accesibilidad' => ['' => 'Todas', 'yes' => 'Sí', 'no' => 'No', 'limited' => 'Limitada', 'desconocido' => 'Desconocida'],
        'comision' => ['' => 'Todas', 'yes' => 'Sí', 'no' => 'No', 'desconocido' => 'Desconocida'],
        'orden' => ['operador' => 'Entidad', 'direccion' => 'Dirección', 'recientes' => 'Última importación'],
    ];

    public function __construct(private ServicioCajeros $servicio)
    {
    }

    public function mostrarInicio(array $entrada, ?RepositorioCajeros $repositorio = null): void
    {
        $estado = $this->servicio->obtenerEstado();
        $opciones = self::OPCIONES;
        $busqueda = $this->validarBusqueda([]);
        $resultado = null;
        $error = null;

        try {
            $busqueda = $this->validarBusqueda($entrada);
        } catch (InvalidArgumentException $excepcion) {
            http_response_code(400);
            $error = $excepcion->getMessage();
        }

        if ($error === null) {
            try {
                // No se abre la conexión hasta que los filtros sean válidos.
                $repositorio ??= new RepositorioCajeros(crearConexion());
                $filtros = [
                    'operador' => $busqueda['operador'], 'direccion' => $busqueda['direccion'],
                    'accesibilidad' => $busqueda['accesibilidad'], 'comision' => $busqueda['comision'],
                ];
                $resultado = $repositorio->buscar($filtros, $busqueda['orden'], $busqueda['pagina'], 20);
            } catch (PDOException | InvalidArgumentException $excepcion) {
                http_response_code(503);
                error_log('ATM-Finder: no se pudo consultar MySQL.');
                $error = 'No se pudo consultar la base de datos. Revisa la configuración y las migraciones.';
            }
        }

        require dirname(__DIR__, 2) . '/vistas/inicio.php';
    }

    private function validarBusqueda(array $entrada): array
    {
        $busqueda = [];
        foreach (['operador', 'direccion'] as $campo) {
            $valor = $entrada[$campo] ?? '';
            if (!is_string($valor) || !preg_match('/\A[^\p{C}]{0,120}\z/u', $valor)) {
                throw new InvalidArgumentException('Entidad y dirección deben ser textos de hasta 120 caracteres sin caracteres de control.');
            }
            $busqueda[$campo] = trim($valor);
        }
        foreach (self::OPCIONES as $campo => $opciones) {
            $valor = $entrada[$campo] ?? ($campo === 'orden' ? 'operador' : '');
            if (!is_string($valor) || !array_key_exists($valor, $opciones)) {
                throw new InvalidArgumentException('Selecciona una opción de filtro u orden válida.');
            }
            $busqueda[$campo] = $valor;
        }
        $pagina = $entrada['pagina'] ?? '1';
        if (!is_string($pagina) || filter_var($pagina, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1000000],
        ]) === false) {
            throw new InvalidArgumentException('El número de página no es válido.');
        }
        $busqueda['pagina'] = (int) $pagina;
        return $busqueda;
    }
}
