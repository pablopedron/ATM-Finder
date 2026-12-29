<?php
declare(strict_types=1);

class ProcesadorCajeros
{
    public function procesar(string $json): array
    {
        try {
            $datos = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('El fichero no contiene un JSON correcto.', 0, $error);
        }
        if (!is_object($datos) || !isset($datos->elements) || !is_array($datos->elements)
            || property_exists($datos, 'remark')) {
            throw new RuntimeException('La respuesta no tiene la estructura esperada o indica un error parcial.');
        }

        $cajeros = [];
        $omitidos = 0;
        foreach ($datos->elements as $elemento) {
            $cajero = $this->extraerCajero($elemento);
            if ($cajero === null) {
                $omitidos++;
                continue;
            }
            $cajeros[] = $cajero;
        }
        return ['cajeros' => $cajeros, 'procesados' => count($datos->elements), 'omitidos' => $omitidos];
    }

    private function extraerCajero(mixed $elemento): ?array
    {
        if (!is_object($elemento)
            || !in_array($elemento->type ?? null, ['node', 'way', 'relation'], true)
            || !is_int($elemento->id ?? null) || $elemento->id <= 0
            || !is_object($elemento->tags ?? null) || ($elemento->tags->amenity ?? null) !== 'atm') {
            return null;
        }

        $posicion = $elemento->type === 'node' ? $elemento : ($elemento->center ?? null);
        if (!is_object($posicion)) {
            return null;
        }
        $latitud = $posicion->lat ?? null;
        $longitud = $posicion->lon ?? null;
        if (!$this->coordenadaValida($latitud, 90) || !$this->coordenadaValida($longitud, 180)) {
            return null;
        }

        $etiquetas = $elemento->tags;
        return [
            'tipo_osm' => $elemento->type,
            'id_osm' => $elemento->id,
            'operador' => $this->texto($etiquetas->operator ?? null, 255),
            'direccion' => $this->direccion($etiquetas),
            'latitud' => (float) $latitud,
            'longitud' => (float) $longitud,
            'accesibilidad' => $this->texto($etiquetas->wheelchair ?? null, 100),
            'comision' => $this->texto($etiquetas->fee ?? null, 100),
            'horario' => $this->texto($etiquetas->opening_hours ?? null, 500),
        ];
    }

    private function coordenadaValida(mixed $valor, int $limite): bool
    {
        return (is_int($valor) || is_float($valor)) && is_finite((float) $valor)
            && $valor >= -$limite && $valor <= $limite;
    }

    private function texto(mixed $valor, int $limite): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $valor = trim($valor);
        if (!preg_match('/\A.{1,' . $limite . '}\z/u', $valor)
            || preg_match('/[\x00-\x1F\x7F]/', $valor)) {
            return null;
        }
        return $valor;
    }

    private function direccion(object $etiquetas): ?string
    {
        $completa = $this->texto($etiquetas->{'addr:full'} ?? null, 500);
        if ($completa !== null) {
            return $completa;
        }
        $calle = $this->texto($etiquetas->{'addr:street'} ?? null, 255)
            ?? $this->texto($etiquetas->{'addr:place'} ?? null, 255);
        $numero = $this->texto($etiquetas->{'addr:housenumber'} ?? null, 50);
        $ciudad = $this->texto($etiquetas->{'addr:city'} ?? null, 120);
        $codigoPostal = $this->texto($etiquetas->{'addr:postcode'} ?? null, 20);
        $via = trim(($calle ?? '') . ' ' . ($numero ?? ''));
        $localidad = trim(($codigoPostal ?? '') . ' ' . ($ciudad ?? ''));
        return $this->texto(implode(', ', array_filter([$via, $localidad], static fn ($parte) => $parte !== '')), 500);
    }
}
