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

    public function buscar(array $filtros = [], string $orden = 'operador', int $pagina = 1, int $porPagina = 20): array
    {
        $ordenes = [
            'operador' => 'operador IS NULL, operador ASC, id ASC',
            'direccion' => 'direccion IS NULL, direccion ASC, id ASC',
            'recientes' => 'id_importacion DESC, id ASC',
        ];
        if (!isset($ordenes[$orden]) || $pagina < 1 || $pagina > 1000000 || $porPagina < 1 || $porPagina > 100) {
            throw new InvalidArgumentException('Orden o paginación no válidos.');
        }
        [$donde, $parametros] = $this->prepararFiltros($filtros);

        $recuento = $this->conexion->prepare('SELECT COUNT(*) FROM cajeros' . $donde);
        $recuento->execute($parametros);
        $total = (int) $recuento->fetchColumn();

        $consulta = $this->conexion->prepare(
            'SELECT id, tipo_osm, id_osm, operador, direccion, latitud, longitud,
                accesibilidad, comision, horario, id_importacion FROM cajeros' . $donde
            . ' ORDER BY ' . $ordenes[$orden] . ' LIMIT ? OFFSET ?'
        );
        foreach ($parametros as $indice => $valor) {
            $consulta->bindValue($indice + 1, $valor, PDO::PARAM_STR);
        }
        $consulta->bindValue(count($parametros) + 1, $porPagina, PDO::PARAM_INT);
        $consulta->bindValue(count($parametros) + 2, ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        $consulta->execute();

        return ['cajeros' => $consulta->fetchAll(PDO::FETCH_ASSOC), 'total' => $total,
            'pagina' => $pagina, 'por_pagina' => $porPagina];
    }

    private function prepararFiltros(array $filtros): array
    {
        $condiciones = [];
        $parametros = [];
        foreach ($filtros as $campo => $valor) {
            if (!in_array($campo, ['operador', 'direccion', 'accesibilidad', 'comision'], true)
                || !is_string($valor) || !preg_match('/\A[^\p{C}]{0,120}\z/u', $valor)) {
                throw new InvalidArgumentException('Filtro no válido.');
            }
            $valor = trim($valor);
            if ($valor === '') {
                continue;
            }
            if ($campo === 'operador' || $campo === 'direccion') {
                // Buscar texto literal: % y _ no deben convertirse en comodines del usuario.
                $condiciones[] = "$campo LIKE ? ESCAPE '!'";
                $parametros[] = '%' . strtr($valor, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            } else {
                $permitidos = $campo === 'accesibilidad' ? ['yes', 'no', 'limited'] : ['yes', 'no'];
                if ($valor === 'desconocido') {
                    $condiciones[] = "$campo IS NULL";
                } elseif (in_array($valor, $permitidos, true)) {
                    $condiciones[] = "$campo = ?";
                    $parametros[] = $valor;
                } else {
                    throw new InvalidArgumentException('Valor de filtro no válido.');
                }
            }
        }
        return [$condiciones ? ' WHERE ' . implode(' AND ', $condiciones) : '', $parametros];
    }
}
