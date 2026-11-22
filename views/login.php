<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Magic World Gestión</title>
    <link rel="stylesheet" href="assets/estilos.css">
</head>
<body class="pagina-login">
<form class="tarjeta login" method="post" action="index.php?r=login">
    <h1>✨ Magic World</h1>
    <p class="sub">Gestión de productos y pedidos</p>
    <?php if ($f): ?><div class="aviso <?= e($f['tipo']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
    <?= csrf_campo() ?>
    <label>Usuario <input name="usuario" required autofocus autocomplete="username"></label>
    <label>Contraseña <input type="password" name="clave" required autocomplete="current-password"></label>
    <button class="btn primario">Ingresar</button>
    <p class="ayuda">Usuarios de prueba: <b>admin</b> / admin123 · <b>vendedor</b> / vendedor123</p>
</form>
</body>
</html>
