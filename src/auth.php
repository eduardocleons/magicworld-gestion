<?php
declare(strict_types=1);

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function validar_credenciales(PDO $pdo, string $usuario, string $clave): ?array
{
    $st = $pdo->prepare('SELECT * FROM usuarios WHERE usuario = ? AND activo = 1');
    $st->execute([trim($usuario)]);
    $u = $st->fetch();
    if (!$u || !password_verify($clave, $u['clave_hash'])) {
        return null;
    }
    return ['id' => (int) $u['id'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
}

function iniciar_sesion(PDO $pdo, string $usuario, string $clave): bool
{
    $u = validar_credenciales($pdo, $usuario, $clave);
    if ($u === null) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['usuario'] = $u;
    return true;
}

function requiere_sesion(): array
{
    $u = usuario_actual();
    if (!$u) {
        redirigir('login');
    }
    return $u;
}

function es_admin(): bool
{
    return (usuario_actual()['rol'] ?? '') === 'administrador';
}

function requiere_admin(): array
{
    $u = requiere_sesion();
    if ($u['rol'] !== 'administrador') {
        flash('Solo el administrador puede realizar esta acción.', 'error');
        redirigir('productos');
    }
    return $u;
}
