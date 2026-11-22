<?php
/**
 * Magic World Gestión - controlador frontal.
 * Ejecutar con: php -S localhost:8000 -t public
 */
declare(strict_types=1);

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/modelos.php';

$pdo  = db();
$ruta = $_GET['r'] ?? 'inicio';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) {
    csrf_verificar();
}

/** Guarda la foto subida y devuelve el nombre del archivo, o null si no se subió ninguna. */
function guardar_foto(): ?string
{
    if (empty($_FILES['foto']['name']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK || $_FILES['foto']['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('La foto no se pudo cargar (máximo 2 MB).');
    }
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['foto']['tmp_name']);
    if (!isset($tipos[$mime])) {
        throw new InvalidArgumentException('La foto debe ser JPG, PNG o WEBP.');
    }
    $nombre = bin2hex(random_bytes(8)) . '.' . $tipos[$mime];
    if (!is_dir(__DIR__ . '/uploads')) {
        mkdir(__DIR__ . '/uploads', 0775, true);
    }
    move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/uploads/' . $nombre);
    return $nombre;
}

try {
    switch ($ruta) {
        /* ------------------------- Sesión ------------------------- */
        case 'login':
            if ($post) {
                if (iniciar_sesion($pdo, $_POST['usuario'] ?? '', $_POST['clave'] ?? '')) {
                    redirigir('inicio');
                }
                flash('Usuario o contraseña incorrectos.', 'error');
                redirigir('login');
            }
            $f = flash();
            require __DIR__ . '/../views/login.php';
            break;

        case 'salir':
            session_destroy();
            redirigir('login');

        /* ------------------------- Inicio ------------------------- */
        case 'inicio':
            requiere_sesion();
            vista('inicio', ['titulo' => 'Inicio', 'r' => resumen($pdo)]);
            break;

        /* ------------------------ Productos ----------------------- */
        case 'productos':
            requiere_sesion();
            $q = trim($_GET['q'] ?? '');
            $cat = (int) ($_GET['categoria'] ?? 0);
            $disp = $_GET['disp'] ?? '';
            vista('productos', [
                'titulo' => 'Productos',
                'productos' => productos_listar($pdo, $q, $cat, $disp, !es_admin()),
                'categorias' => categorias($pdo), 'q' => $q, 'cat' => $cat, 'disp' => $disp,
            ]);
            break;

        case 'producto':
            requiere_sesion();
            $p = producto_obtener($pdo, (int) ($_GET['id'] ?? 0)) ?? redirigir('productos');
            vista('producto_ver', ['titulo' => $p['nombre'], 'p' => $p, 'historial' => historial_precios($pdo, (int) $p['id'])]);
            break;

        case 'producto_form':
            requiere_admin();
            $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
            $p = $id ? producto_obtener($pdo, $id) : ['codigo' => '', 'nombre' => '', 'categoria_id' => 0,
                'descripcion' => '', 'precio' => '', 'stock' => '', 'foto' => null];
            vista('producto_form', ['titulo' => $id ? 'Editar producto' : 'Nuevo producto', 'p' => $p, 'id' => $id,
                'categorias' => categorias($pdo), 'errores' => []]);
            break;

        case 'producto_guardar':
            $u = requiere_admin();
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
            $errores = producto_validar($pdo, $_POST, $id);
            if ($errores) {
                vista('producto_form', ['titulo' => $id ? 'Editar producto' : 'Nuevo producto',
                    'p' => $_POST + ['foto' => null], 'id' => $id, 'categorias' => categorias($pdo), 'errores' => $errores]);
                break;
            }
            $id = producto_guardar($pdo, $_POST, $u['id'], $id, guardar_foto());
            flash('Producto guardado correctamente.');
            redirigir('producto&id=' . $id);

        case 'producto_activo':
            requiere_admin();
            producto_cambiar_activo($pdo, (int) ($_POST['id'] ?? 0));
            flash('Se actualizó el estado del producto.');
            redirigir('productos');

        /* ------------------------- Pedidos ------------------------ */
        case 'pedidos':
            requiere_sesion();
            $estado = $_GET['estado'] ?? 'Pendientes';
            $q = trim($_GET['q'] ?? '');
            vista('pedidos', ['titulo' => 'Pedidos', 'pedidos' => pedidos_listar($pdo, $estado, $q), 'estado' => $estado, 'q' => $q]);
            break;

        case 'pedido_nuevo':
            requiere_sesion();
            vista('pedido_form', ['titulo' => 'Nuevo pedido', 'productos' => productos_listar($pdo), 'datos' => $_POST, 'error' => null]);
            break;

        case 'pedido_guardar':
            $u = requiere_sesion();
            $items = [];
            foreach ((array) ($_POST['producto_id'] ?? []) as $i => $pid) {
                $items[] = ['producto_id' => $pid, 'cantidad' => $_POST['cantidad'][$i] ?? 0];
            }
            try {
                $id = pedido_crear($pdo, $_POST['cliente'] ?? '', $_POST['telefono'] ?? '', $_POST['canal'] ?? '',
                    $items, $_POST['observaciones'] ?? '', $u['id']);
            } catch (InvalidArgumentException $ex) {
                vista('pedido_form', ['titulo' => 'Nuevo pedido', 'productos' => productos_listar($pdo), 'datos' => $_POST,
                    'error' => $ex->getMessage()]);
                break;
            }
            flash("Pedido #{$id} registrado.");
            redirigir('pedido&id=' . $id);

        case 'pedido':
            requiere_sesion();
            $p = pedido_obtener($pdo, (int) ($_GET['id'] ?? 0)) ?? redirigir('pedidos');
            vista('pedido_ver', ['titulo' => 'Pedido #' . $p['id'], 'p' => $p, 'wa' => enlace_whatsapp($p), 'msg' => mensaje_whatsapp($p)]);
            break;

        case 'pedido_estado':
            $u = requiere_sesion();
            $id = (int) ($_POST['id'] ?? 0);
            try {
                pedido_cambiar_estado($pdo, $id, $_POST['estado'] ?? '', $u['id'], $_POST['nota'] ?? '');
                flash('Estado actualizado a «' . ($_POST['estado'] ?? '') . '».');
            } catch (InvalidArgumentException $ex) {
                flash($ex->getMessage(), 'error');
            }
            redirigir('pedido&id=' . $id);

        default:
            http_response_code(404);
            redirigir('inicio');
    }
} catch (InvalidArgumentException $ex) {
    flash($ex->getMessage(), 'error');
    redirigir('inicio');
}
