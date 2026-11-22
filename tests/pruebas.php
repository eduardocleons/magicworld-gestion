<?php
/**
 * Pruebas funcionales automáticas de Magic World Gestión.
 * Ejecutar con: php tests/pruebas.php
 * Usan una base de datos en memoria, por lo que no modifican los datos de la aplicación.
 */
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/modelos.php';

$resultados = [];
function prueba(string $id, string $rf, string $descripcion, callable $fn): void
{
    global $resultados;
    try {
        $ok = $fn() !== false;
        $detalle = '';
    } catch (Throwable $e) {
        $ok = false;
        $detalle = $e->getMessage();
    }
    $resultados[] = [$id, $rf, $descripcion, $ok];
    printf("%-6s %-5s %-70s %s%s\n", $id, $rf, $descripcion, $ok ? 'APROBADA' : 'FALLIDA', $detalle ? " ($detalle)" : '');
}
function lanza(callable $fn): bool
{
    try { $fn(); } catch (InvalidArgumentException) { return true; }
    return false;
}

$pdo = conectar(':memory:');
$admin = 1;

prueba('CP01', 'RF01', 'Inicia sesión con credenciales válidas', fn() => validar_credenciales($pdo, 'admin', 'admin123')['rol'] === 'administrador');
prueba('CP02', 'RF01', 'Rechaza una contraseña incorrecta', fn() => validar_credenciales($pdo, 'admin', 'clave-mala') === null);
prueba('CP03', 'RF01', 'Las contraseñas se guardan cifradas (hash)', function () use ($pdo) {
    $h = $pdo->query("SELECT clave_hash FROM usuarios WHERE usuario='admin'")->fetchColumn();
    return $h !== 'admin123' && password_verify('admin123', $h);
});

$nuevo = 0;
prueba('CP04', 'RF02', 'Registra un producto nuevo con sus datos', function () use ($pdo, $admin, &$nuevo) {
    $nuevo = producto_guardar($pdo, ['codigo' => 'TST-001', 'nombre' => 'Lámpara de mesa', 'categoria_id' => 2,
        'descripcion' => 'Lámpara LED', 'precio' => 55000, 'stock' => 7], $admin);
    return producto_obtener($pdo, $nuevo)['nombre'] === 'Lámpara de mesa';
});
prueba('CP05', 'RF02', 'Impide registrar un código de producto repetido', fn() => lanza(fn() =>
    producto_guardar($pdo, ['codigo' => 'TST-001', 'nombre' => 'Otro', 'categoria_id' => 2, 'precio' => 1000, 'stock' => 1], $admin)));
prueba('CP06', 'RF02', 'Impide registrar un precio negativo', fn() => lanza(fn() =>
    producto_guardar($pdo, ['codigo' => 'TST-002', 'nombre' => 'X', 'categoria_id' => 2, 'precio' => -5, 'stock' => 1], $admin)));
prueba('CP07', 'RF03', 'Busca productos por nombre', fn() => count(productos_listar($pdo, 'lámpara')) === 1);
prueba('CP08', 'RF03', 'Filtra productos por categoría', function () use ($pdo) {
    $lista = productos_listar($pdo, '', 4);
    return count($lista) === 2 && array_unique(array_column($lista, 'categoria')) === ['Papelería'];
});
prueba('CP09', 'RF04', 'Al cambiar el precio guarda el valor anterior en el historial', function () use ($pdo, $admin, &$nuevo) {
    producto_guardar($pdo, ['codigo' => 'TST-001', 'nombre' => 'Lámpara de mesa', 'categoria_id' => 2, 'precio' => 59000, 'stock' => 7], $admin, $nuevo);
    $h = historial_precios($pdo, $nuevo);
    return count($h) === 1 && (int) $h[0]['precio_anterior'] === 55000 && (int) $h[0]['precio_nuevo'] === 59000;
});
prueba('CP10', 'RF05', 'Calcula la disponibilidad según las unidades', fn() =>
    disponibilidad(0) === 'Agotado' && disponibilidad(2) === 'Pocas unidades' && disponibilidad(10) === 'Disponible');
prueba('CP11', 'RF05', 'Filtra los productos agotados', fn() => array_column(productos_listar($pdo, '', 0, 'Agotado'), 'codigo') === ['HOG-002']);

$pedido = 0;
prueba('CP12', 'RF06', 'Registra un pedido y calcula el total automáticamente', function () use ($pdo, $admin, &$pedido) {
    // 2 x portarretrato (18.000) + 1 x set de vasos (29.000) = 65.000
    $pedido = pedido_crear($pdo, 'Cliente de prueba', '300 123 4567', 'WhatsApp',
        [['producto_id' => 1, 'cantidad' => 2], ['producto_id' => 6, 'cantidad' => 1]], 'Entregar en la tarde', $admin);
    $p = pedido_obtener($pdo, $pedido);
    return (int) $p['total'] === 65000 && $p['estado'] === 'Recibido' && $p['cliente_telefono'] === '3001234567';
});
prueba('CP13', 'RF06', 'Rechaza un pedido sin productos', fn() => lanza(fn() =>
    pedido_crear($pdo, 'Cliente', '', 'Presencial', [['producto_id' => 1, 'cantidad' => 0]], '', $admin)));
prueba('CP14', 'RF06', 'Rechaza un pedido sin nombre de cliente', fn() => lanza(fn() =>
    pedido_crear($pdo, '  ', '', 'Presencial', [['producto_id' => 1, 'cantidad' => 1]], '', $admin)));
prueba('CP15', 'RF07', 'Al confirmar descuenta las unidades del inventario', function () use ($pdo, $admin, &$pedido) {
    pedido_cambiar_estado($pdo, $pedido, 'Confirmado', $admin);
    return (int) producto_obtener($pdo, 1)['stock'] === 10 && (int) producto_obtener($pdo, 6)['stock'] === 9;
});
prueba('CP16', 'RF07', 'Impide confirmar si no hay unidades suficientes', function () use ($pdo, $admin) {
    $id = pedido_crear($pdo, 'Cliente', '', 'Teléfono', [['producto_id' => 10, 'cantidad' => 5]], '', $admin); // solo hay 2
    return lanza(fn() => pedido_cambiar_estado($pdo, $id, 'Confirmado', $admin))
        && pedido_obtener($pdo, $id)['estado'] === 'Recibido' && (int) producto_obtener($pdo, 10)['stock'] === 2;
});
prueba('CP17', 'RF08', 'Impide saltar estados (de Recibido a Entregado)', function () use ($pdo, $admin) {
    $id = pedido_crear($pdo, 'Cliente', '', 'Presencial', [['producto_id' => 8, 'cantidad' => 1]], '', $admin);
    return lanza(fn() => pedido_cambiar_estado($pdo, $id, 'Entregado', $admin));
});
prueba('CP18', 'RF08', 'Registra el historial de cambios de estado', function () use ($pdo, $admin, &$pedido) {
    pedido_cambiar_estado($pdo, $pedido, 'En preparación', $admin, 'Empacando');
    pedido_cambiar_estado($pdo, $pedido, 'Entregado', $admin);
    $estados = array_column(pedido_obtener($pdo, $pedido)['historial'], 'estado_nuevo');
    return $estados === ['Recibido', 'Confirmado', 'En preparación', 'Entregado'];
});
prueba('CP19', 'RF07', 'Al cancelar un pedido confirmado devuelve las unidades', function () use ($pdo, $admin) {
    $id = pedido_crear($pdo, 'Cliente', '', 'Presencial', [['producto_id' => 9, 'cantidad' => 3]], '', $admin);
    pedido_cambiar_estado($pdo, $id, 'Confirmado', $admin);
    $tras = (int) producto_obtener($pdo, 9)['stock'];
    pedido_cambiar_estado($pdo, $id, 'Cancelado', $admin, 'El cliente desistió');
    return $tras === 12 && (int) producto_obtener($pdo, 9)['stock'] === 15;
});
prueba('CP20', 'RF09', 'Consulta los pedidos pendientes y busca por cliente', fn() =>
    count(pedidos_listar($pdo, 'Pendientes')) === 2 && count(pedidos_listar($pdo, 'Todos', 'prueba')) === 1);
prueba('CP21', 'RF10', 'El resumen muestra pendientes y productos con pocas unidades', function () use ($pdo) {
    $r = resumen($pdo);
    return $r['pendientes'] === 2 && in_array('HOG-002', array_column($r['bajo_stock'], 'codigo'), true);
});
prueba('CP22', 'RF11', 'Genera el mensaje y el enlace de WhatsApp del pedido', function () use ($pdo, &$pedido) {
    $p = pedido_obtener($pdo, $pedido);
    $msg = mensaje_whatsapp($p);
    return str_contains($msg, 'Total: $65.000') && str_starts_with((string) enlace_whatsapp($p), 'https://wa.me/573001234567?text=');
});
prueba('CP23', 'RNF02', 'Las consultas resisten intentos de inyección SQL', fn() =>
    productos_listar($pdo, "' OR '1'='1") === [] && (int) $pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn() === 12);
prueba('CP24', 'RNF04', 'Busca entre 500 productos en menos de 1 segundo', function () use ($pdo, $admin) {
    $st = $pdo->prepare('INSERT INTO productos (codigo, nombre, categoria_id, precio, stock) VALUES (?,?,?,?,?)');
    $pdo->beginTransaction();
    for ($i = 1; $i <= 500; $i++) { $st->execute(['GEN-' . $i, 'Producto genérico ' . $i, 1 + $i % 5, 1000 * $i, $i % 20]); }
    $pdo->commit();
    $t = microtime(true);
    $n = count(productos_listar($pdo, 'genérico 4'));
    $ms = (microtime(true) - $t) * 1000;
    echo sprintf("       (tiempo de búsqueda: %.1f ms, resultados: %d)\n", $ms, $n);
    return $ms < 1000 && $n > 0;
});

$aprobadas = count(array_filter($resultados, fn($r) => $r[3]));
printf("\nResultado: %d de %d pruebas aprobadas.\n", $aprobadas, count($resultados));
exit($aprobadas === count($resultados) ? 0 : 1);
