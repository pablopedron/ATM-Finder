# ATM-Finder

Aplicación web para localizar cajeros automáticos a partir de datos geográficos abiertos de OpenStreetMap. Permitirá consultar los cajeros almacenados en una base de datos, filtrar los resultados y ver su ubicación en un mapa interactivo.

**Estado:** estructura PHP inicial, configuración PDO, primera migración MySQL/Flyway, cliente HTTP de Overpass, almacenamiento local, procesamiento e importación transaccional de cajeros mediante PDO disponibles desde consola. La página incorpora un formulario GET conectado al repositorio PDO de búsqueda, con filtros, ordenación y paginación. La importación sigue disponible solo desde consola; el mapa y el diseño CSS están pendientes. La conexión HTTP real está pendiente de verificar. La ejecución integrada de MySQL y Flyway está pendiente de verificar.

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

La interfaz será sencilla: un buscador, un listado, un mapa y una acción de importación. Leaflet es una biblioteca de mapas, no un framework de desarrollo; conviene confirmar su aceptación con el profesor.

## Origen de los datos

Se utilizará [Overpass API](https://wiki.openstreetmap.org/wiki/Overpass_API) para consultar objetos de OpenStreetMap etiquetados con `amenity=atm`, mediante un área geográfica limitada. Se usa la instancia pública `https://overpass-api.de/api/interpreter` con una consulta pequeña y límites conservadores. No se repiten peticiones automáticamente; consultar las [condiciones y límites de la instancia](https://dev.overpass-api.de/overpass-doc/en/preface/commons.html).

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

Se conservará el último fichero válido cuando una descarga falle. Las búsquedas usarán consultas preparadas, validación de entradas y escape de salidas HTML y del contenido del mapa. La futura acción web de importación se realizará por POST y con protección CSRF, sin aceptar direcciones de API arbitrarias. Los secretos y ficheros locales se excluirán de Git; se proporcionará una configuración de ejemplo sin credenciales reales.

## Hoja de ruta

- [x] Definir el alcance, el origen de datos y la arquitectura.
- [x] Crear la estructura PHP y la configuración local.
- [x] Configurar MySQL, PDO y migraciones Flyway (ejecución integrada pendiente de verificar).
- [x] Implementar el cliente HTTP de Overpass API (petición real pendiente de verificar).
- [x] Almacenar el JSON local de forma segura (pruebas locales con datos sintéticos; descarga y registro reales pendientes).
- [x] Leer el JSON local, validar y extraer los datos de cada cajero (pruebas con datos sintéticos).
- [x] Importar los datos a MySQL sin duplicados (pruebas de lógica y llamadas PDO; ejecución real pendiente).
- [x] Preparar las consultas PDO de búsqueda, filtros, orden y paginación (pruebas locales de llamadas PDO; ejecución real pendiente).
- [x] Conectar el controlador y el formulario web al repositorio de búsqueda (pruebas con datos sintéticos; MySQL real pendiente).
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

El punto de entrada `publico/index.php` crea el repositorio de ficheros, el servicio y el controlador. El controlador valida los filtros, solicita los resultados al repositorio PDO y carga la vista con el listado y el estado del fichero local. Admite GET y HEAD, sin acciones de escritura. Detectar un fichero existente no implica que su contenido sea válido.

`configuracion/ajustes.php` define la ruta privada del JSON y la zona geográfica para Overpass. Git conserva la carpeta `storage/` vacía e ignora sus ficheros locales. La plantilla `.env.example` define variables para MySQL sin contraseñas. PHP lee las variables del entorno, no el fichero directamente; la conexión se utiliza tanto desde los comandos como desde el buscador web.

Pruebas de la estructura (sin base de datos ni acceso a Internet):

```bash
php pruebas/estructura.php
```

Las pruebas comprueban los estados de fichero presente y ausente con datos sintéticos temporales. Las instrucciones de importación desde consola se encuentran más abajo.

## Cliente HTTP de Overpass

`src/Servicios/ClienteOverpass.php` construye la consulta y devuelve el cuerpo recibido como una cadena. La URL HTTPS es fija y no se admiten redirecciones ni URLs proporcionadas por el usuario. La configuración `OVERPASS_ZONA` contiene cuatro coordenadas en orden sur, oeste, norte y este. Se comprueba su formato, rango, orden y tamaño máximo de 0,25 grados por lado.

La zona inicial es un rectángulo de ejemplo en Valencia (no el límite administrativo exacto):

```overpass
[out:json][timeout:25][maxsize:33554432];
nwr["amenity"="atm"](39.40,-0.45,39.53,-0.30);
out body center;
```

La consulta incluye nodos, vías y relaciones. Solicita etiquetas y coordenadas o un centro representativo. El cliente utiliza POST con el parámetro `data`, verificación TLS, 5 segundos para conectar y 35 segundos como límite total. Overpass recibe un límite de ejecución de 25 segundos y 32 MiB de memoria; el cliente corta la recepción si supera 2 MiB descomprimidos. Los errores de conexión, respuestas HTTP distintas de 200 y respuestas vacías o sin tipo JSON generan una excepción. No hay reintentos automáticos.

Para cambiar el rectángulo, configurar `OVERPASS_ZONA` en el entorno (la plantilla `.env.example` incluye el ejemplo). El cliente HTTP no escribe ficheros ni usa MySQL directamente: el servicio de descarga coordina estas operaciones. Un HTTP 200 con tipo JSON no garantiza que el contenido sea válido o completo; el servicio verifica su estructura básica y rechaza respuestas con `remark`.

Pruebas locales sin red:

```bash
php pruebas/overpass.php
```

Comprueban la consulta de Valencia, una zona alternativa y el rechazo de coordenadas inválidas. Para hacer una única petición real de diagnóstico, instalar la extensión cURL de PHP y ejecutar:

```bash
php pruebas/overpass.php --real
```

La prueba solo muestra el tamaño de la respuesta, no guarda el JSON. No ejecutarla repetidamente. Si falla por saturación, esperar antes de volver a probar. La ejecución local sin red se ha comprobado con PHP 8.4; la petición real no pudo realizarse por falta de la extensión cURL en ese entorno.

## Descarga y almacenamiento local

Tras aplicar las migraciones con Flyway y exportar las variables de MySQL (véase la sección siguiente), ejecutar una sola vez:

```bash
php scripts/descargar.php
```

Requiere PHP con cURL y `pdo_mysql`, y permisos de escritura del usuario local en `storage/`. El comando usa la zona configurada en `OVERPASS_ZONA`, no acepta URLs externas y no está expuesto como endpoint web. Un bloqueo exclusivo en `storage/importacion.lock` evita dos ejecuciones simultáneas del comando. No eliminar ese fichero mientras haya una ejecución activa.

El servicio crea primero una fila en `importaciones` con estado pendiente. Si falla ese registro, no solicita datos a Overpass. Después descarga una respuesta, comprueba con `json_decode` y `JSON_THROW_ON_ERROR` que sea un objeto con un array `elements` y rechaza cualquier propiedad superior `remark` por precaución ante errores parciales. Un array vacío sin error es admisible. La validación de cada cajero y sus coordenadas se realiza posteriormente con el procesador local.

El repositorio de ficheros escribe los bytes originales en un temporal del mismo directorio privado y solo reemplaza `storage/cajeros.json` mediante `rename` cuando la escritura completa termina. Si falla la descarga, la validación básica o el reemplazo, se conserva el fichero anterior. El temporal se elimina al terminar. No se guarda el JSON en Git ni se realizan reintentos automáticos.

El repositorio PDO registra el nombre del fichero mediante consultas parametrizadas. La fila permanece pendiente hasta que se procesen y guarden los cajeros en MySQL; los contadores aún están a cero. Si hay un error se intenta marcar la fila como error. Si MySQL falla después de reemplazar el fichero, se conserva el JSON nuevo y se informa del fallo de registro: el sistema de ficheros y la base de datos no comparten una transacción. El nombre fijo corresponde al último JSON almacenado, no a un archivo histórico por importación; las filas antiguas no deben interpretarse como copias de ese fichero. El comando de importación combinado reutiliza el registro de la descarga de esa misma ejecución; una importación del fichero existente crea su propio registro.

Prueba sin red ni base de datos:

```bash
php pruebas/descarga.php
```

Usa respuestas y registros sintéticos, pero escribe y reemplaza ficheros temporales reales. Comprueba el éxito, JSON incorrecto, estructura inválida, respuesta parcial, fallo HTTP, fallo de escritura y fallos del registro. En PHP 8.4 se ejecutaron 34 comprobaciones correctamente; también se comprobó la salida de error del comando sin el controlador MySQL y el rechazo de un segundo proceso con el bloqueo ocupado. La descarga real y la ejecución de las consultas en MySQL siguen pendientes de verificar.

## Procesamiento del fichero JSON

Una vez descargado el fichero, se puede comprobar su contenido sin conectarse a Overpass ni a MySQL:

```bash
php scripts/procesar.php
```

El comando usa la ruta privada configurada, no acepta rutas externas y no modifica el fichero ni la base de datos. El repositorio de ficheros lee hasta 2 MiB y rechaza ficheros ausentes, ilegibles o mayores que ese límite. El procesador necesita PHP de 64 bits para conservar los identificadores OSM como enteros sin perder precisión.

`src/Servicios/ProcesadorCajeros.php` recibe el JSON como texto y devuelve un array con `cajeros`, `procesados` (total de elementos) y `omitidos` (elementos rechazados). Una respuesta con JSON incorrecto, sin array `elements` o con `remark` produce una excepción; un array vacío es válido. Cada objeto debe tener tipo node, way o relation, un identificador entero positivo y la etiqueta amenity=atm. Se rechazan coordenadas ausentes, no numéricas, infinitas o fuera de los límites geográficos.

Los nodos usan lat/lon directamente; las vías y relaciones usan lat/lon de center. Este centro es representativo y no garantiza la posición exacta del cajero. Los campos de salida coinciden con las columnas de la tabla cajeros, excepto los identificadores internos que se asignarán al importar.

| Etiqueta OSM | Campo normalizado |
| --- | --- |
| operator | operador |
| addr:full, o componentes addr:street / addr:place, addr:housenumber, addr:postcode y addr:city | direccion |
| wheelchair | accesibilidad |
| fee | comision |
| opening_hours | horario |

Se mantienen los textos publicados por OSM sin interpretarlos como datos verificados. Los textos ausentes, vacíos o inválidos (incluidos los que superan la longitud admitida) pasan a NULL. No se inventan direcciones ni se deducen comisiones u horarios. Los textos se escaparán al presentarlos en HTML o en el mapa. Las claves tipo_osm e id_osm se conservan; el procesador no elimina duplicados, tarea que corresponde a la importación con la restricción UNIQUE. El comando de procesamiento por sí solo no registra contadores en MySQL; el servicio de importación sí lo hace.

```bash
php pruebas/procesamiento.php
```

Las 21 comprobaciones locales con PHP 8.4 verifican lectura real, estructura JSON, los tres tipos OSM, coordenadas, campos desconocidos, recuentos, claves compuestas y errores del fichero con datos sintéticos. También se verificaron tres ejecuciones del comando: fichero ausente (salida 1), fichero sintético válido con un elemento omitido (salida 0) y JSON incorrecto (salida 1). No se realizó una nueva descarga real ni se importaron filas.

## Importación a MySQL

Una vez aplicadas las migraciones y exportadas las variables de entorno, se puede importar el fichero local sin solicitar datos a Overpass:

```bash
php scripts/importar.php
```

Para descargar una vez y después importar, usar:

```bash
php scripts/importar.php --descargar
```

Ambas opciones mantienen el bloqueo exclusivo de importación mientras leen o reemplazan el JSON y escriben en MySQL. La segunda reutiliza el ID devuelto por esa descarga; la primera crea un registro nuevo para el fichero local. No se reutiliza el último registro pendiente de otra ejecución, porque el nombre fijo del fichero no identifica su contenido histórico. Las descargas independientes siguen siendo registros pendientes de importación y no se reclasifican automáticamente. No hay peticiones repetitivas ni endpoint de escritura web.

El servicio lee y procesa el JSON y agrupa los cajeros por tipo e ID OSM. Si un mismo objeto aparece varias veces en la respuesta, conserva el último válido. El repositorio de cajeros prepara una sola sentencia INSERT con ON DUPLICATE KEY UPDATE (alias de fila de MySQL 8.4) y ejecuta sus parámetros por cada objeto distinto. La restricción UNIQUE de V1 permite actualizar los datos y la clave foránea de la última importación sin duplicar la fila. Las etiquetas desconocidas se guardan como NULL, incluso al actualizar. No se eliminan cajeros que no aparezcan en la descarga: puede tratarse de una zona diferente, una respuesta vacía o datos incompletos.

Los cajeros y el cierre correcto del registro se guardan en la misma transacción InnoDB. Si falla la escritura o el cierre, se intenta revertir la transacción y registrar el estado error fuera de ella. Si no se puede confirmar la reversión o registrar el estado, el comando informa del fallo; se debe revisar MySQL antes de repetir. No se borra el JSON al fallar la importación. Las operaciones del fichero y MySQL no son una única transacción.

- Procesados: total de elementos del JSON.
- Guardados: número de objetos distintos válidos insertados o actualizados, no el número de filas afectadas que devuelve MySQL.
- Omitidos: elementos inválidos o repeticiones dentro del fichero (procesados menos guardados).

Prueba de lógica sin MySQL ni red:

```bash
php pruebas/importacion.php
```

En PHP 8.4 se superaron 18 comprobaciones de contadores, parámetros, clave compuesta, fichero intacto y llamadas de transacción y gestión de fallos con un doble PDO y datos sintéticos. No ejecuta SQL real. También se comprobó la validación de argumentos del comando.

Prueba de integración opcional: preparar una base local desechable llamada atm_finder_pruebas, con las migraciones aplicadas por Flyway y ambas tablas vacías. Usar una configuración y volumen de Compose independientes de los datos normales. Exportar las variables de conexión de esa base y ejecutar:

```bash
php pruebas/importacion_mysql.php
```

Comprueba inserción, actualización sin duplicados, conservación del identificador interno, valores NULL, contadores y reversión. Deja datos sintéticos en la base de pruebas y no borra tablas ni registros existentes; solo admite una base de pruebas vacía. Esta prueba no pudo conectarse en el entorno de desarrollo por falta de pdo_mysql y MySQL. No hay una verificación real de la deduplicación SQL ni de Flyway todavía.

## Consultas de búsqueda

El método `RepositorioCajeros::buscar($filtros, $orden, $pagina, $porPagina)` consulta MySQL sin descargar datos ni leer el JSON. Devuelve las claves `cajeros` (filas de la página), `total` (recuento de todos los resultados filtrados), `pagina` y `por_pagina`. No genera HTML.

| Filtro | Valores admitidos |
| --- | --- |
| operador | Texto parcial del operador |
| direccion | Texto parcial de la dirección disponible |
| accesibilidad | yes, no, limited, desconocido |
| comision | yes, no, desconocido |

Los filtros vacíos se ignoran y los demás se combinan con AND. Los textos se limitan a 120 caracteres Unicode sin caracteres de control; se escapan los comodines de LIKE para buscar texto literal. Los filtros de accesibilidad y comisión comparan las etiquetas de OSM, no verifican servicios ni tarifas bancarias reales. Desconocido selecciona únicamente NULL; otros valores originales no reconocidos se conservan y aparecen en búsquedas sin ese filtro. Buscar por dirección no incluye geocodificación: solo busca los textos almacenados.

El orden admite operador (predeterminado), direccion y recientes (ID de la última importación en orden descendente, no fecha de verificación). Las dos primeras opciones dejan los NULL al final. El identificador interno desempata el orden de forma estable. La página comienza en 1, se permiten hasta 1000000 páginas y entre 1 y 100 filas por página (20 por defecto). Los filtros y límites son parámetros; los nombres de columnas y las expresiones ORDER BY provienen de listas cerradas. Las consultas de recuento y listado comparten condiciones; si hay una importación concurrente, ambos resultados pueden diferir temporalmente.

Ejemplo de uso desde código PHP con una conexión PDO ya configurada:

```php
$repositorio = new RepositorioCajeros($conexion);
$resultado = $repositorio->buscar(
    ['operador' => 'Demo', 'accesibilidad' => 'yes'],
    'operador',
    1,
    20
);
```

Prueba local sin red ni MySQL:

```bash
php pruebas/busqueda.php
```

En PHP 8.4 se superaron 23 comprobaciones con un doble PDO: filtros, parámetros, orden, paginación, rechazo de entradas inválidas y propagación de errores. No se ejecuta SQL real. Para verificar también las consultas contra MySQL, preparar una base desechable vacía llamada atm_finder_pruebas con Flyway y exportar su configuración:

```bash
php pruebas/busqueda_mysql.php
```

Esta prueba inserta tres cajeros sintéticos dentro de una transacción y revierte sus filas al terminar; no modifica tablas ni usa Overpass. No se debe ejecutar sobre una base de uso normal. La ejecución real sigue pendiente por falta de pdo_mysql y MySQL en el entorno de desarrollo.

## Buscador web

Con MySQL preparado mediante Flyway y las variables de entorno exportadas, iniciar el servidor PHP con la raíz pública indicada anteriormente. El formulario GET permite buscar por entidad y dirección (texto parcial), accesibilidad y comisión según las etiquetas OSM, y ordenar por entidad, dirección o última importación. No consulta Overpass ni importa datos. Ejemplo: `/?operador=Demo&accesibilidad=yes&pagina=1`.

El controlador valida textos de hasta 120 caracteres Unicode sin caracteres de control, opciones de listas cerradas y página entera entre 1 y 1000000 antes de abrir la conexión. Ante una entrada inválida devuelve HTTP 400, muestra un mensaje y restablece los filtros. Los errores de configuración o PDO devuelven HTTP 503 sin mostrar detalles internos. Si la consulta devuelve cero filas, se muestra un estado vacío distinto de un fallo de conexión.

La vista muestra hasta 20 resultados de MySQL por página, conserva los filtros en los enlaces de navegación, traduce etiquetas conocidas y muestra como desconocidos los valores NULL. No geocodifica lugares ni verifica comisiones o accesibilidad. Los textos y las URL se escapan con `htmlspecialchars`; el repositorio conserva sus consultas preparadas. El mapa, CSS y la acción de importación web se incorporarán posteriormente.

```bash
php pruebas/controlador.php
```

En PHP 8.4 se superaron 18 comprobaciones del controlador y la vista mediante un repositorio de prueba con datos sintéticos: validación, escape HTML, selección, paginación, estados vacíos y fallos PDO. También se comprobó el servidor PHP mediante peticiones HTTP locales GET/HEAD (503 sin controlador MySQL), entradas inválidas (400), POST rechazado (405) y ruta interna no publicada (404). No se ha comprobado una búsqueda con filas reales de MySQL ni se han ejecutado Flyway o Overpass en esta prueba.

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

`configuracion/conexion.php` crea una conexión PDO cuando se solicita, con excepciones, UTF-8 y consultas preparadas nativas. La página inicial necesita la conexión para consultar los cajeros; si falla, muestra un mensaje controlado con HTTP 503. Las pruebas sin MySQL se ejecutan con `php pruebas/base_datos.php` y validan la configuración con valores sintéticos. La opción de integración comprueba las tablas y el historial mediante una consulta parametrizada; requiere que Flyway haya terminado.

Para detener los contenedores: `docker compose down`. El volumen conserva los datos; no usar `down -v` salvo que se quiera borrarlos. No se han ejecutado MySQL ni Flyway en el entorno de este avance.

## Datos y atribución

Datos geográficos: © OpenStreetMap contributors, bajo la licencia [Open Database License (ODbL)](https://www.openstreetmap.org/copyright).

El mapa mostrará la atribución visible y respetará las condiciones de uso del proveedor de teselas. Cualquier distribución de los datos o de una base derivada respetará las obligaciones de la ODbL.

Referencias técnicas: [formato JSON de Overpass](https://dev.overpass-api.de/overpass-doc/en/targets/formats.html), [Leaflet](https://leafletjs.com/) y [Flyway](https://documentation.red-gate.com/flyway).
