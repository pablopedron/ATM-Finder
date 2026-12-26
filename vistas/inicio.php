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
        <p>Buscador de cajeros automáticos.</p>
        <h2>Estado de los datos</h2>
        <p><?= htmlspecialchars($estado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <p>La descarga, la importación y la búsqueda todavía no están disponibles.</p>
    </main>
    <footer>
        <p>Fuente prevista: <a href="https://www.openstreetmap.org/copyright">© OpenStreetMap contributors (ODbL)</a>.</p>
    </footer>
</body>
</html>
