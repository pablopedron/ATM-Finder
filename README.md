# ATM-Finder

Aplicación web para localizar cajeros automáticos a partir de datos geográficos abiertos de OpenStreetMap. Permitirá consultar los cajeros almacenados en una base de datos, filtrar los resultados y ver su ubicación en un mapa interactivo.

**Estado:** estructura PHP inicial, configuración PDO y primera migración MySQL/Flyway disponibles. La página todavía muestra el estado del fichero local sin descargar ni importar datos. La ejecución integrada de MySQL y Flyway está pendiente de verificar.

## Alcance

- Consultar una API pública de datos geográficos en formato JSON. La zona inicial será Valencia y se podrá configurar.
- Descargar y conservar un fichero JSON local fuera del directorio público.
- Interpretar los datos e importarlos a MySQL sin duplicar registros.
- Buscar cajeros por entidad, ubicación textual y accesibilidad; incorporar un filtro de comisión cuando haya datos suficientes.
- Mostrar los resultados de la búsqueda en un mapa y consultar los detalles de cada cajero.

No se gestionarán cuentas bancarias, tarjetas, pagos ni datos personales. No se realizará una consulta a la API externa cada vez que se use el buscador.

## Tecnologías previstas

| Tecnología | Uso |
| --- | --- |
| PHP nativo y cURL | Lógica de la aplicación y descarga HTTP |
| PDO | Conexión con MySQL y consultas parametrizadas |
| MySQL | Almacenamiento relacional |
| Flyway | Migraciones SQL versionadas |
| HTML, CSS y JavaScript | Interfaz web |
| Leaflet | Biblioteca de mapas interactivos, sin framework de desarrollo |
| Docker Compose | Entorno local para MySQL y Flyway |

La interfaz será sencilla: un buscador, un listado, un mapa y una acción de importación.

## Origen de los datos

Se utilizará [Overpass API](https://wiki.openstreetmap.org/wiki/Overpass_API) para consultar objetos de OpenStreetMap etiquetados con `amenity=atm`, mediante un área geográfica limitada. Se seleccionará una instancia que permita este uso y se respetarán sus límites, tiempos de espera y condiciones.

La respuesta JSON contiene un array `elements`. Cada objeto tiene un `type` y un `id`; los nodos incluyen coordenadas `lat` y `lon`. Para vías y relaciones se solicitará un centro representativo cuando esté disponible. La combinación de tipo e identificador identifica un objeto de OSM.

Las etiquetas adicionales pueden incluir operador, dirección, accesibilidad, horarios y comisión. No todos los cajeros tienen esos campos: los valores ausentes se guardarán como desconocidos (NULL), sin inventar información.

Los datos no garantizan la existencia, funcionamiento, horarios ni comisiones actuales de un cajero.

## Arquitectura prevista

```text
Importación de datos
Overpass API -> fichero JSON local -> servicio de importación
                                  -> repositorio PDO -> MySQL

Consulta web
Navegador -> controlador PHP -> repositorio PDO -> MySQL
          <- vista HTML con listado y mapa <-
```

- **Presentación:** controlador, formulario, vistas HTML y mapa JavaScript.
- **Negocio:** servicio que descarga, valida, transforma e importa los datos.
- **Acceso a datos:** repositorios que contienen las consultas SQL mediante PDO.

Estructura de carpetas:

```text
ATM-Finder/
├── publico/              # Punto de entrada, CSS y JavaScript
├── src/
│   ├── Controladores/
│   ├── Servicios/
│   └── Repositorios/
├── vistas/               # Plantillas HTML/PHP
├── configuracion/        # Conexión y ajustes
├── migraciones/          # SQL versionado por Flyway
├── storage/              # JSON local, fuera del directorio público
├── pruebas/              # Pruebas PHP
└── README.md
```

## Modelo relacional

La migración inicial define dos tablas:

| Tabla | Campos principales |
| --- | --- |
| importaciones | id (PK), fecha, estado, nombre_fichero, procesados, guardados, omitidos |
| cajeros | id (PK), tipo_osm, id_osm, operador, direccion, latitud, longitud, accesibilidad, comision, horario, id_importacion (FK) |

Relación: una importación puede ser la última importación válida de muchos cajeros; cada cajero referencia la importación que lo actualizó.

La restricción `UNIQUE (tipo_osm, id_osm)` impedirá guardar dos veces el mismo objeto OSM. Si un cajero ya existe, se actualizarán sus datos en lugar de insertar otro registro. Esto no identifica posibles objetos distintos de OSM que representen un mismo cajero físico.

Las tablas se definen en `migraciones/V1__crear_tablas.sql`. Se usan InnoDB, claves foráneas, coordenadas decimales y restricciones de rango. Las etiquetas opcionales admiten NULL. Los cambios posteriores tendrán su propia versión; no modificar una migración ya aplicada.

## Gestión de errores y seguridad

Se prevén, como mínimo, cuatro bloques `try/catch` con responsabilidades reales:

1. Gestionar errores de la descarga HTTP.
2. Gestionar errores de lectura, escritura y conservación del JSON local.
3. Gestionar errores de interpretación del JSON y validación de su estructura.
4. Gestionar errores de importación en MySQL y revertir la transacción si falla.

Se conservará el último fichero válido cuando una descarga falle. Las búsquedas usarán consultas preparadas, validación de entradas y escape de salidas HTML y del contenido del mapa. La importación se realizará por POST y con protección CSRF, sin aceptar direcciones de API arbitrarias. Los secretos y ficheros locales se excluirán de Git; se proporcionará una configuración de ejemplo sin credenciales reales.

## Hoja de ruta

- [x] Definir el alcance, el origen de datos y la arquitectura.
- [x] Crear la estructura PHP y la configuración local.
- [x] Configurar MySQL, PDO y migraciones Flyway (ejecución integrada pendiente de verificar).
- [ ] Conectar con Overpass API y almacenar el JSON.
- [ ] Validar e importar los datos sin duplicados.
- [ ] Implementar el buscador con filtros y consultas parametrizadas.
- [ ] Crear la interfaz y el mapa con los resultados filtrados.
- [ ] Mostrar detalles de los cajeros y fecha de importación.
- [ ] Probar errores, deduplicación, filtros y funcionamiento integrado.
- [ ] Documentar la instalación, configuración y ejecución.

## Ejecución local de la estructura inicial

Requiere PHP 8.2 o superior. Desde la raíz del proyecto:

```bash
php -S 127.0.0.1:8000 -t publico
```

Abrir http://127.0.0.1:8000/ en el navegador. El servidor integrado de PHP es solo para desarrollo local; no exponerlo a Internet. Configurar siempre `publico/` como raíz web. La configuración, el código interno y `storage/` permanecen fuera de ella.

El punto de entrada `publico/index.php` crea el repositorio de ficheros, el servicio y el controlador. El controlador carga la vista con el estado del fichero local. Por ahora admite GET y HEAD, sin acciones de escritura. Detectar un fichero existente no implica que su contenido sea válido.

`configuracion/ajustes.php` define la ruta privada del JSON. Git conserva la carpeta `storage/` vacía e ignora sus ficheros locales. La plantilla `.env.example` define variables para MySQL sin contraseñas. PHP lee las variables del entorno, no el fichero directamente; la conexión se utilizará en los próximos hitos.

Pruebas de la estructura (sin base de datos ni acceso a Internet):

```bash
php pruebas/estructura.php
```

Las pruebas comprueban los estados de fichero presente y ausente con datos sintéticos temporales. Las instrucciones de importación se añadirán cuando esté implementada.

## MySQL y Flyway en desarrollo local

Requiere Docker Compose v2 y PHP con la extensión `pdo_mysql` para conectar desde el ordenador. Desde la raíz, en una terminal Bash:

```bash
cp .env.example .env
```

Edita `.env` y asigna dos contraseñas locales distintas (puedes generar cada una con `openssl rand -hex 24`). No compartas ni subas ese fichero. Conserva el usuario no root y el nombre de base de datos de ejemplo. El puerto local 3307 evita conflictos con otros MySQL; puede cambiarse en `DB_PORT`.

```bash
docker compose up -d --wait mysql
docker compose run --rm flyway migrate
docker compose run --rm flyway info
docker compose run --rm flyway validate
```

Flyway ejecuta la migración V1 y mantiene su historial en `flyway_schema_history`. Repetir `migrate` no debe volver a crear las tablas. El usuario local de la aplicación y Flyway comparten permisos sobre la base de desarrollo, no sobre el servidor completo. El puerto MySQL solo se publica en la interfaz local. La conexión JDBC sin TLS y la recuperación de clave pública se permiten únicamente en esta red local de Compose. La imagen Flyway usa la etiqueta móvil latest; conviene fijar una versión comprobada tras validar el entorno.

Para verificar la conexión PDO, exporta las variables de tu propio fichero local (con valores compatibles con Bash) y ejecuta:

```bash
set -a
. ./.env
set +a
php pruebas/base_datos.php --integracion
php -S 127.0.0.1:8000 -t publico
```

`configuracion/conexion.php` crea una conexión PDO cuando se solicita, con excepciones, UTF-8 y consultas preparadas nativas. La página inicial todavía no necesita conectarse. Las pruebas sin MySQL se ejecutan con `php pruebas/base_datos.php` y validan la configuración con valores sintéticos. La opción de integración comprueba las tablas y el historial mediante una consulta parametrizada; requiere que Flyway haya terminado.

Para detener los contenedores: `docker compose down`. El volumen conserva los datos; no usar `down -v` salvo que se quiera borrarlos. No se han ejecutado MySQL ni Flyway en el entorno de este avance.

## Datos y atribución

Datos geográficos: © OpenStreetMap contributors, bajo la licencia [Open Database License (ODbL)](https://www.openstreetmap.org/copyright).

El mapa mostrará la atribución visible y respetará las condiciones de uso del proveedor de teselas. Cualquier distribución de los datos o de una base derivada respetará las obligaciones de la ODbL.

Referencias técnicas: [formato JSON de Overpass](https://dev.overpass-api.de/overpass-doc/en/targets/formats.html), [Leaflet](https://leafletjs.com/) y [Flyway](https://documentation.red-gate.com/flyway).
