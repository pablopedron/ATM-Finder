<?php
declare(strict_types=1);

class ClienteOverpass
{
    private const URL = 'https://overpass-api.de/api/interpreter';
    private const LIMITE_BYTES = 2 * 1024 * 1024;
    private string $zona;

    public function __construct(string $zona)
    {
        $coordenadas = array_map('trim', explode(',', $zona));
        if (count($coordenadas) !== 4) {
            throw new InvalidArgumentException('La zona debe contener sur, oeste, norte y este.');
        }
        foreach ($coordenadas as $coordenada) {
            if (!preg_match('/\A-?\d{1,3}(?:\.\d{1,6})?\z/', $coordenada)) {
                throw new InvalidArgumentException('Las coordenadas deben ser decimales con punto.');
            }
        }
        [$sur, $oeste, $norte, $este] = array_map('floatval', $coordenadas);
        if ($sur < -90 || $norte > 90 || $oeste < -180 || $este > 180
            || $sur >= $norte || $oeste >= $este
            || $norte - $sur > 0.25 || $este - $oeste > 0.25) {
            throw new InvalidArgumentException('La zona no es válida o supera 0,25 grados por lado.');
        }
        $this->zona = implode(',', $coordenadas);
    }

    public function construirConsulta(): string
    {
        return '[out:json][timeout:25][maxsize:33554432];' . "\n"
            . 'nwr["amenity"="atm"](' . $this->zona . ');' . "\n"
            . 'out body center;';
    }

    public function descargar(): string
    {
        if (!extension_loaded('curl')) {
            throw new RuntimeException('Falta la extensión cURL de PHP.');
        }
        $conexion = curl_init(self::URL);
        if ($conexion === false) {
            throw new RuntimeException('No se pudo iniciar cURL.');
        }

        $respuesta = '';
        $limiteSuperado = false;
        $opciones = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['data' => $this->construirConsulta()]),
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_USERAGENT => 'ATM-Finder/0.1 (https://github.com/pablopedron/ATM-Finder)',
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING => '',
            // Contar también los bytes descomprimidos antes de acumularlos en memoria.
            CURLOPT_WRITEFUNCTION => static function ($conexion, string $fragmento) use (&$respuesta, &$limiteSuperado): int {
                if (strlen($respuesta) + strlen($fragmento) > self::LIMITE_BYTES) {
                    $limiteSuperado = true;
                    return 0;
                }
                $respuesta .= $fragmento;
                return strlen($fragmento);
            },
        ];
        if (!curl_setopt_array($conexion, $opciones)) {
            throw new RuntimeException('No se pudo configurar la petición HTTP.');
        }
        $resultado = curl_exec($conexion);
        if ($limiteSuperado) {
            throw new RuntimeException('La respuesta de Overpass supera el límite de 2 MiB.');
        }
        if ($resultado === false) {
            throw new RuntimeException('Error de conexión con Overpass (cURL ' . curl_errno($conexion) . ').');
        }

        $estado = curl_getinfo($conexion, CURLINFO_RESPONSE_CODE);
        if (in_array($estado, [429, 503, 504], true)) {
            throw new RuntimeException('Overpass está limitado o saturado (HTTP ' . $estado . '). Inténtalo más tarde.');
        }
        if ($estado !== 200) {
            throw new RuntimeException('Overpass devolvió HTTP ' . $estado . '.');
        }
        $tipo = strtolower(trim(explode(';', (string) curl_getinfo($conexion, CURLINFO_CONTENT_TYPE))[0]));
        if ($tipo !== 'application/json' || trim($respuesta) === '') {
            throw new RuntimeException('Overpass no devolvió una respuesta JSON no vacía.');
        }

        // El contenido bruto se validará antes de guardarlo o importarlo.
        return $respuesta;
    }
}
