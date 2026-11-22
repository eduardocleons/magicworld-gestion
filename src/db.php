<?php
/**
 * Conexión PDO a SQLite. Crea el esquema y los datos de ejemplo la primera vez.
 */
declare(strict_types=1);

function ruta_bd(): string
{
    return getenv('MW_DB') ?: __DIR__ . '/../data/magicworld.sqlite';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pdo = conectar(ruta_bd());
    return $pdo;
}

function conectar(string $ruta): PDO
{
    if ($ruta !== ':memory:' && !is_dir(dirname($ruta))) {
        mkdir(dirname($ruta), 0775, true);
    }
    $nueva = $ruta === ':memory:' || !file_exists($ruta);
    $pdo = new PDO('sqlite:' . $ruta, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($nueva) {
        $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
        sembrar_datos($pdo);
    }
    return $pdo;
}

/** Datos de ejemplo para pruebas (no son datos reales del negocio). */
function sembrar_datos(PDO $pdo): void
{
    $pdo->beginTransaction();
    $u = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, clave_hash, rol) VALUES (?,?,?,?)');
    $u->execute(['Administrador', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'administrador']);
    $u->execute(['Vendedor', 'vendedor', password_hash('vendedor123', PASSWORD_DEFAULT), 'vendedor']);

    $c = $pdo->prepare('INSERT INTO categorias (nombre) VALUES (?)');
    foreach (['Decoración', 'Hogar', 'Cocina', 'Papelería', 'Regalos'] as $n) {
        $c->execute([$n]);
    }

    $productos = [
        ['DEC-001', 'Portarretrato madera 10x15', 1, 'Marco en madera natural con vidrio, para mesa o pared.', 18000, 12],
        ['DEC-002', 'Vela aromática lavanda', 1, 'Vela en vaso de vidrio, duración aproximada de 20 horas.', 15000, 3],
        ['DEC-003', 'Florero cerámico blanco', 1, 'Florero de 25 cm de alto, acabado mate.', 32000, 6],
        ['HOG-001', 'Organizador plástico 3 niveles', 2, 'Organizador con ruedas, ideal para baño o cocina.', 45000, 4],
        ['HOG-002', 'Juego de toallas x2', 2, 'Toallas de algodón, color gris.', 38000, 0],
        ['COC-001', 'Set de vasos de vidrio x6', 3, 'Vasos de 350 ml.', 29000, 10],
        ['COC-002', 'Tabla para picar en bambú', 3, 'Tabla de 30 x 20 cm.', 22000, 8],
        ['PAP-001', 'Cuaderno argollado 100 hojas', 4, 'Cuaderno cuadriculado tamaño carta.', 7500, 40],
        ['PAP-002', 'Caja de colores x24', 4, 'Colores de madera con sacapuntas.', 16000, 15],
        ['REG-001', 'Taza personalizada', 5, 'Taza de cerámica de 11 oz con caja de regalo.', 25000, 2],
        ['REG-002', 'Peluche oso 30 cm', 5, 'Peluche suave color café.', 35000, 5],
    ];
    $p = $pdo->prepare('INSERT INTO productos (codigo, nombre, categoria_id, descripcion, precio, stock) VALUES (?,?,?,?,?,?)');
    foreach ($productos as $fila) {
        $p->execute($fila);
    }
    $pdo->commit();
}
