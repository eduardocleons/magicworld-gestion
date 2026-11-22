<?php
/**
 * Lógica de negocio de Magic World Gestión.
 * Las funciones reciben el PDO como parámetro para poder probarlas de forma aislada.
 */
declare(strict_types=1);

const ESTADOS_PEDIDO = ['Recibido', 'Confirmado', 'En preparación', 'Entregado', 'Cancelado'];
const CANALES        = ['WhatsApp', 'Teléfono', 'Presencial'];
const STOCK_MINIMO   = 3;

/** Transiciones de estado permitidas (RF08). */
const TRANSICIONES = [
    'Recibido'       => ['Confirmado', 'Cancelado'],
    'Confirmado'     => ['En preparación', 'Cancelado'],
    'En preparación' => ['Entregado', 'Cancelado'],
    'Entregado'      => [],
    'Cancelado'      => [],
];

/* ---------------------------- PRODUCTOS ---------------------------- */

function disponibilidad(int $stock): string
{
    if ($stock <= 0) {
        return 'Agotado';
    }
    return $stock <= STOCK_MINIMO ? 'Pocas unidades' : 'Disponible';
}

function categorias(PDO $pdo): array
{
    return $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
}

function productos_listar(PDO $pdo, string $busqueda = '', int $categoriaId = 0, string $disp = '', bool $soloActivos = true): array
{
    $sql = 'SELECT p.*, c.nombre AS categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE 1=1';
    $params = [];
    if ($soloActivos) {
        $sql .= ' AND p.activo = 1';
    }
    if ($busqueda !== '') {
        $sql .= ' AND (p.nombre LIKE ? OR p.codigo LIKE ? OR p.descripcion LIKE ?)';
        $like = '%' . $busqueda . '%';
        array_push($params, $like, $like, $like);
    }
    if ($categoriaId > 0) {
        $sql .= ' AND p.categoria_id = ?';
        $params[] = $categoriaId;
    }
    if ($disp === 'Agotado') {
        $sql .= ' AND p.stock = 0';
    } elseif ($disp === 'Pocas unidades') {
        $sql .= ' AND p.stock BETWEEN 1 AND ' . STOCK_MINIMO;
    } elseif ($disp === 'Disponible') {
        $sql .= ' AND p.stock > ' . STOCK_MINIMO;
    }
    $sql .= ' ORDER BY p.nombre';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $filas = $st->fetchAll();
    foreach ($filas as &$f) {
        $f['disponibilidad'] = disponibilidad((int) $f['stock']);
    }
    return $filas;
}

function producto_obtener(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT p.*, c.nombre AS categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id WHERE p.id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        return null;
    }
    $p['disponibilidad'] = disponibilidad((int) $p['stock']);
    return $p;
}

/**
 * Valida los datos de un producto. Devuelve la lista de errores (vacía si es válido).
 */
function producto_validar(PDO $pdo, array $d, ?int $id = null): array
{
    $errores = [];
    if (trim($d['codigo'] ?? '') === '') {
        $errores[] = 'El código es obligatorio.';
    } else {
        $st = $pdo->prepare('SELECT id FROM productos WHERE codigo = ? AND id <> ?');
        $st->execute([trim($d['codigo']), $id ?? 0]);
        if ($st->fetch()) {
            $errores[] = 'Ya existe un producto con ese código.';
        }
    }
    if (trim($d['nombre'] ?? '') === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if (!isset($d['precio']) || !is_numeric($d['precio']) || (int) $d['precio'] < 0) {
        $errores[] = 'El precio debe ser un número mayor o igual a cero.';
    }
    if (!isset($d['stock']) || !is_numeric($d['stock']) || (int) $d['stock'] < 0) {
        $errores[] = 'Las unidades disponibles deben ser un número mayor o igual a cero.';
    }
    if ((int) ($d['categoria_id'] ?? 0) <= 0) {
        $errores[] = 'Seleccione una categoría.';
    }
    return $errores;
}

/**
 * Crea o actualiza un producto. Si el precio cambia, registra el historial (RF04).
 * Devuelve el id del producto.
 */
function producto_guardar(PDO $pdo, array $d, int $usuarioId, ?int $id = null, ?string $foto = null): int
{
    $errores = producto_validar($pdo, $d, $id);
    if ($errores) {
        throw new InvalidArgumentException(implode(' ', $errores));
    }
    $precio = (int) $d['precio'];
    $pdo->beginTransaction();
    try {
        if ($id === null) {
            $st = $pdo->prepare('INSERT INTO productos (codigo, nombre, categoria_id, descripcion, precio, stock, foto)
                                 VALUES (?,?,?,?,?,?,?)');
            $st->execute([trim($d['codigo']), trim($d['nombre']), (int) $d['categoria_id'],
                trim($d['descripcion'] ?? ''), $precio, (int) $d['stock'], $foto]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $actual = producto_obtener($pdo, $id);
            if (!$actual) {
                throw new InvalidArgumentException('El producto no existe.');
            }
            if ((int) $actual['precio'] !== $precio) {
                $pdo->prepare('INSERT INTO historial_precios (producto_id, precio_anterior, precio_nuevo, usuario_id) VALUES (?,?,?,?)')
                    ->execute([$id, (int) $actual['precio'], $precio, $usuarioId]);
            }
            $st = $pdo->prepare("UPDATE productos SET codigo=?, nombre=?, categoria_id=?, descripcion=?, precio=?, stock=?,
                                 foto=COALESCE(?, foto), actualizado_en=datetime('now','localtime') WHERE id=?");
            $st->execute([trim($d['codigo']), trim($d['nombre']), (int) $d['categoria_id'],
                trim($d['descripcion'] ?? ''), $precio, (int) $d['stock'], $foto, $id]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return $id;
}

function producto_cambiar_activo(PDO $pdo, int $id): void
{
    $pdo->prepare('UPDATE productos SET activo = 1 - activo WHERE id = ?')->execute([$id]);
}

function historial_precios(PDO $pdo, int $productoId): array
{
    $st = $pdo->prepare('SELECT h.*, u.nombre AS usuario FROM historial_precios h JOIN usuarios u ON u.id = h.usuario_id
                         WHERE h.producto_id = ? ORDER BY h.id DESC');
    $st->execute([$productoId]);
    return $st->fetchAll();
}

/* ----------------------------- PEDIDOS ----------------------------- */

/**
 * Registra un pedido (RF06). $items = [['producto_id' => int, 'cantidad' => int], ...]
 * El total se calcula con el precio vigente de cada producto. Devuelve el id del pedido.
 */
function pedido_crear(PDO $pdo, string $cliente, string $telefono, string $canal, array $items, string $obs, int $usuarioId): int
{
    $cliente = trim($cliente);
    if ($cliente === '') {
        throw new InvalidArgumentException('El nombre del cliente es obligatorio.');
    }
    if (!in_array($canal, CANALES, true)) {
        throw new InvalidArgumentException('Canal no válido.');
    }
    $telefono = preg_replace('/[^0-9+]/', '', $telefono) ?? '';

    // Agrupa cantidades por producto y descarta filas vacías.
    $lineas = [];
    foreach ($items as $it) {
        $pid = (int) ($it['producto_id'] ?? 0);
        $cant = (int) ($it['cantidad'] ?? 0);
        if ($pid > 0 && $cant > 0) {
            $lineas[$pid] = ($lineas[$pid] ?? 0) + $cant;
        }
    }
    if (!$lineas) {
        throw new InvalidArgumentException('Agregue al menos un producto con cantidad mayor a cero.');
    }

    $pdo->beginTransaction();
    try {
        $total = 0;
        $detalle = [];
        foreach ($lineas as $pid => $cant) {
            $p = producto_obtener($pdo, $pid);
            if (!$p || !(int) $p['activo']) {
                throw new InvalidArgumentException('Uno de los productos no existe o está inactivo.');
            }
            $total += (int) $p['precio'] * $cant;
            $detalle[] = [$pid, $cant, (int) $p['precio']];
        }
        $pdo->prepare('INSERT INTO pedidos (cliente_nombre, cliente_telefono, canal, observaciones, total, usuario_id) VALUES (?,?,?,?,?,?)')
            ->execute([$cliente, $telefono, $canal, trim($obs), $total, $usuarioId]);
        $pedidoId = (int) $pdo->lastInsertId();
        $st = $pdo->prepare('INSERT INTO pedido_detalle (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?,?,?,?)');
        foreach ($detalle as [$pid, $cant, $precio]) {
            $st->execute([$pedidoId, $pid, $cant, $precio]);
        }
        $pdo->prepare('INSERT INTO historial_estados (pedido_id, estado_anterior, estado_nuevo, nota, usuario_id) VALUES (?,?,?,?,?)')
            ->execute([$pedidoId, null, 'Recibido', 'Pedido registrado', $usuarioId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return $pedidoId;
}

function pedido_obtener(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT p.*, u.nombre AS registrado_por FROM pedidos p JOIN usuarios u ON u.id = p.usuario_id WHERE p.id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        return null;
    }
    $st = $pdo->prepare('SELECT d.*, pr.nombre, pr.codigo, pr.stock FROM pedido_detalle d JOIN productos pr ON pr.id = d.producto_id
                         WHERE d.pedido_id = ? ORDER BY d.id');
    $st->execute([$id]);
    $p['items'] = $st->fetchAll();
    $st = $pdo->prepare('SELECT h.*, u.nombre AS usuario FROM historial_estados h JOIN usuarios u ON u.id = h.usuario_id
                         WHERE h.pedido_id = ? ORDER BY h.id');
    $st->execute([$id]);
    $p['historial'] = $st->fetchAll();
    $p['siguientes'] = TRANSICIONES[$p['estado']] ?? [];
    return $p;
}

function pedidos_listar(PDO $pdo, string $estado = '', string $busqueda = ''): array
{
    $sql = 'SELECT p.*, (SELECT SUM(cantidad) FROM pedido_detalle d WHERE d.pedido_id = p.id) AS unidades FROM pedidos p WHERE 1=1';
    $params = [];
    if ($estado === 'Pendientes') {
        $sql .= " AND p.estado IN ('Recibido','Confirmado','En preparación')";
    } elseif (in_array($estado, ESTADOS_PEDIDO, true)) {
        $sql .= ' AND p.estado = ?';
        $params[] = $estado;
    }
    if ($busqueda !== '') {
        $sql .= ' AND (p.cliente_nombre LIKE ? OR p.cliente_telefono LIKE ? OR CAST(p.id AS TEXT) = ?)';
        array_push($params, '%' . $busqueda . '%', '%' . $busqueda . '%', ltrim($busqueda, '#'));
    }
    $sql .= ' ORDER BY p.id DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/**
 * Cambia el estado de un pedido respetando las transiciones permitidas (RF08).
 * Al confirmar, valida y descuenta las unidades disponibles (RF07);
 * al cancelar un pedido ya confirmado, las devuelve al inventario.
 */
function pedido_cambiar_estado(PDO $pdo, int $id, string $nuevo, int $usuarioId, string $nota = ''): void
{
    $pdo->beginTransaction();
    try {
        $pedido = pedido_obtener($pdo, $id);
        if (!$pedido) {
            throw new InvalidArgumentException('El pedido no existe.');
        }
        $actual = $pedido['estado'];
        if (!in_array($nuevo, TRANSICIONES[$actual] ?? [], true)) {
            throw new InvalidArgumentException("No se puede pasar de «{$actual}» a «{$nuevo}».");
        }
        if ($nuevo === 'Confirmado') {
            foreach ($pedido['items'] as $it) {
                if ((int) $it['stock'] < (int) $it['cantidad']) {
                    throw new InvalidArgumentException("No hay unidades suficientes de «{$it['nombre']}» "
                        . "(disponibles: {$it['stock']}, solicitadas: {$it['cantidad']}).");
                }
            }
            $st = $pdo->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?');
            foreach ($pedido['items'] as $it) {
                $st->execute([(int) $it['cantidad'], (int) $it['producto_id']]);
            }
        }
        if ($nuevo === 'Cancelado' && in_array($actual, ['Confirmado', 'En preparación'], true)) {
            $st = $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?');
            foreach ($pedido['items'] as $it) {
                $st->execute([(int) $it['cantidad'], (int) $it['producto_id']]);
            }
        }
        $pdo->prepare('UPDATE pedidos SET estado = ? WHERE id = ?')->execute([$nuevo, $id]);
        $pdo->prepare('INSERT INTO historial_estados (pedido_id, estado_anterior, estado_nuevo, nota, usuario_id) VALUES (?,?,?,?,?)')
            ->execute([$id, $actual, $nuevo, trim($nota), $usuarioId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Texto listo para enviar por WhatsApp con el resumen del pedido (RF11). */
function mensaje_whatsapp(array $pedido): string
{
    $lineas = ["Hola {$pedido['cliente_nombre']}, te saluda Miscelánea Magic World.",
        "Resumen de tu pedido #{$pedido['id']} (estado: {$pedido['estado']}):"];
    foreach ($pedido['items'] as $it) {
        $lineas[] = "- {$it['cantidad']} x {$it['nombre']}: " . pesos((int) $it['precio_unitario'] * (int) $it['cantidad']);
    }
    $lineas[] = 'Total: ' . pesos((int) $pedido['total']);
    $lineas[] = '¡Gracias por tu compra!';
    return implode("\n", $lineas);
}

function enlace_whatsapp(array $pedido): ?string
{
    $tel = preg_replace('/\D/', '', (string) $pedido['cliente_telefono']);
    if ($tel === '') {
        return null;
    }
    if (strlen($tel) === 10) {
        $tel = '57' . $tel; // Número celular colombiano sin indicativo.
    }
    return 'https://wa.me/' . $tel . '?text=' . rawurlencode(mensaje_whatsapp($pedido));
}

/* ----------------------------- RESUMEN ----------------------------- */

function resumen(PDO $pdo): array
{
    $porEstado = array_fill_keys(ESTADOS_PEDIDO, 0);
    foreach ($pdo->query('SELECT estado, COUNT(*) n FROM pedidos GROUP BY estado') as $f) {
        $porEstado[$f['estado']] = (int) $f['n'];
    }
    $bajoStock = $pdo->query('SELECT p.*, c.nombre categoria FROM productos p JOIN categorias c ON c.id = p.categoria_id
                              WHERE p.activo = 1 AND p.stock <= ' . STOCK_MINIMO . ' ORDER BY p.stock, p.nombre')->fetchAll();
    foreach ($bajoStock as &$b) {
        $b['disponibilidad'] = disponibilidad((int) $b['stock']);
    }
    return [
        'por_estado'   => $porEstado,
        'pendientes'   => $porEstado['Recibido'] + $porEstado['Confirmado'] + $porEstado['En preparación'],
        'productos'    => (int) $pdo->query('SELECT COUNT(*) FROM productos WHERE activo = 1')->fetchColumn(),
        'bajo_stock'   => $bajoStock,
        'ultimos'      => pedidos_listar($pdo, 'Pendientes'),
    ];
}
