<?php
$escapar = static fn ($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$enlacePagina = static fn (int $pagina): string => '/?' . http_build_query(
    array_replace($busqueda, ['pagina' => $pagina]), '', '&', PHP_QUERY_RFC3986
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ATM-Finder</title>
</head>
<body>
    <main>
        <h1>ATM-Finder</h1>
        <p>Busca cajeros automáticos almacenados en MySQL.</p>
        <form action="/" method="get">
            <p><label for="operador">Entidad</label>
                <input id="operador" name="operador" maxlength="120" value="<?= $escapar($busqueda['operador']) ?>"></p>
            <p><label for="direccion">Dirección o lugar</label>
                <input id="direccion" name="direccion" maxlength="120" value="<?= $escapar($busqueda['direccion']) ?>"></p>
            <p>La búsqueda por lugar utiliza solo la dirección almacenada.</p>
            <?php foreach (['accesibilidad' => 'Accesibilidad', 'comision' => 'Comisión según OSM', 'orden' => 'Ordenar por'] as $campo => $titulo): ?>
                <p><label for="<?= $escapar($campo) ?>"><?= $escapar($titulo) ?></label>
                    <select id="<?= $escapar($campo) ?>" name="<?= $escapar($campo) ?>">
                        <?php foreach ($opciones[$campo] as $valor => $etiqueta): ?>
                            <option value="<?= $escapar($valor) ?>"<?= $busqueda[$campo] === $valor ? ' selected' : '' ?>><?= $escapar($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select></p>
            <?php endforeach; ?>
            <button type="submit">Buscar</button>
            <a href="/">Limpiar filtros</a>
        </form>

        <section aria-labelledby="titulo-resultados">
            <h2 id="titulo-resultados">Resultados</h2>
            <?php if ($error !== null): ?>
                <p role="alert"><?= $escapar($error) ?></p>
            <?php elseif ($resultado !== null): ?>
                <?php $ultimaPagina = max(1, min(1000000, (int) ceil($resultado['total'] / $resultado['por_pagina']))); ?>
                <p><?= $escapar($resultado['total']) ?> cajeros encontrados.</p>
                <?php if ($resultado['cajeros'] === []): ?>
                    <p><?= $resultado['total'] === 0 ? 'No hay cajeros que coincidan con la búsqueda.' : 'No hay resultados en esta página.' ?></p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($resultado['cajeros'] as $cajero): ?>
                            <li>
                                <h3><?= $escapar($cajero['operador'] ?? 'Entidad desconocida') ?></h3>
                                <p><?= $escapar($cajero['direccion'] ?? 'Dirección desconocida') ?></p>
                                <p>Accesibilidad: <?= $escapar($opciones['accesibilidad'][$cajero['accesibilidad'] ?? 'desconocido'] ?? $cajero['accesibilidad']) ?>.</p>
                                <p>Comisión según OSM: <?= $escapar($opciones['comision'][$cajero['comision'] ?? 'desconocido'] ?? $cajero['comision']) ?>.</p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <nav aria-label="Paginación">
                    <?php if ($busqueda['pagina'] > 1): ?>
                        <a href="<?= $escapar($enlacePagina(1)) ?>">Primera página</a>
                    <?php endif; ?>
                    <?php if ($busqueda['pagina'] > 1 && $busqueda['pagina'] <= $ultimaPagina): ?>
                        <a href="<?= $escapar($enlacePagina($busqueda['pagina'] - 1)) ?>">Anterior</a>
                    <?php endif; ?>
                    <span>Página <?= $escapar($busqueda['pagina']) ?> de <?= $escapar($ultimaPagina) ?></span>
                    <?php if ($busqueda['pagina'] < $ultimaPagina): ?>
                        <a href="<?= $escapar($enlacePagina($busqueda['pagina'] + 1)) ?>">Siguiente</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
        <p>Los datos de OSM pueden estar incompletos o desactualizados. No garantizan la existencia, accesibilidad ni comisiones actuales de los cajeros.</p>
        <p><?= $escapar($estado) ?> La importación se realiza desde la consola.</p>
    </main>
    <footer>
        <p>Datos: <a href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors (ODbL)</a>.</p>
    </footer>
</body>
</html>
