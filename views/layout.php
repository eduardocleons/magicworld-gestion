<?php $u = usuario_actual(); $f = flash(); $actual = $_GET['r'] ?? 'inicio'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Magic World') ?> · Magic World Gestión</title>
    <link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="index.php?r=inicio">✨ Magic World <span>Gestión</span></a>
    <nav>
        <a class="<?= $actual === 'inicio' ? 'activo' : '' ?>" href="index.php?r=inicio">Inicio</a>
        <a class="<?= str_starts_with($actual, 'producto') ? 'activo' : '' ?>" href="index.php?r=productos">Productos</a>
        <a class="<?= str_starts_with($actual, 'pedido') ? 'activo' : '' ?>" href="index.php?r=pedidos">Pedidos</a>
    </nav>
    <div class="usuario">
        <?= e($u['nombre']) ?> <small>(<?= e($u['rol']) ?>)</small>
        <a href="index.php?r=salir">Salir</a>
    </div>
</header>
<main class="contenedor">
    <?php if ($f): ?>
        <div class="aviso <?= e($f['tipo']) ?>"><?= e($f['msg']) ?></div>
    <?php endif; ?>
    <?= $contenido ?>
</main>
<footer class="pie">Prototipo académico · Proyecto de grado UNAD · Datos de ejemplo</footer>
</body>
</html>
