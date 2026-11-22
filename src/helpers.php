<?php
declare(strict_types=1);

function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function pesos(int $valor): string
{
    return '$' . number_format($valor, 0, ',', '.');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Solicitud no válida (token de seguridad).');
    }
}

function redirigir(string $ruta): never
{
    header('Location: index.php?r=' . $ruta);
    exit;
}

function flash(?string $mensaje = null, string $tipo = 'ok'): ?array
{
    if ($mensaje !== null) {
        $_SESSION['flash'] = ['msg' => $mensaje, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function vista(string $nombre, array $datos = []): void
{
    extract($datos);
    ob_start();
    require __DIR__ . '/../views/' . $nombre . '.php';
    $contenido = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

function clase_disponibilidad(string $d): string
{
    return match ($d) {
        'Agotado'        => 'badge rojo',
        'Pocas unidades' => 'badge amarillo',
        default          => 'badge verde',
    };
}

function clase_estado(string $estado): string
{
    return match ($estado) {
        'Recibido'       => 'badge azul',
        'Confirmado'     => 'badge morado',
        'En preparación' => 'badge amarillo',
        'Entregado'      => 'badge verde',
        'Cancelado'      => 'badge gris',
        default          => 'badge',
    };
}

/** Primera letra de un texto (sin depender de la extensión mbstring). */
function inicial(string $texto): string
{
    return preg_match('/^./u', trim($texto), $m) ? strtoupper($m[0]) : '?';
}
