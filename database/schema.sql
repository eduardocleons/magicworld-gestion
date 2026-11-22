-- Esquema de base de datos - Magic World Gestión (SQLite)
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS usuarios (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre        TEXT    NOT NULL,
    usuario       TEXT    NOT NULL UNIQUE,
    clave_hash    TEXT    NOT NULL,
    rol           TEXT    NOT NULL CHECK (rol IN ('administrador','vendedor')),
    activo        INTEGER NOT NULL DEFAULT 1,
    creado_en     TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS categorias (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre  TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS productos (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    codigo         TEXT    NOT NULL UNIQUE,
    nombre         TEXT    NOT NULL,
    categoria_id   INTEGER NOT NULL REFERENCES categorias(id),
    descripcion    TEXT,
    precio         INTEGER NOT NULL CHECK (precio >= 0),
    stock          INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    foto           TEXT,
    activo         INTEGER NOT NULL DEFAULT 1,
    actualizado_en TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS historial_precios (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    producto_id      INTEGER NOT NULL REFERENCES productos(id),
    precio_anterior  INTEGER NOT NULL,
    precio_nuevo     INTEGER NOT NULL,
    usuario_id       INTEGER NOT NULL REFERENCES usuarios(id),
    fecha            TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS pedidos (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    cliente_nombre    TEXT    NOT NULL,
    cliente_telefono  TEXT,
    canal             TEXT    NOT NULL CHECK (canal IN ('WhatsApp','Teléfono','Presencial')),
    estado            TEXT    NOT NULL DEFAULT 'Recibido'
                      CHECK (estado IN ('Recibido','Confirmado','En preparación','Entregado','Cancelado')),
    observaciones     TEXT,
    total             INTEGER NOT NULL DEFAULT 0,
    usuario_id        INTEGER NOT NULL REFERENCES usuarios(id),
    creado_en         TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS pedido_detalle (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    pedido_id        INTEGER NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
    producto_id      INTEGER NOT NULL REFERENCES productos(id),
    cantidad         INTEGER NOT NULL CHECK (cantidad > 0),
    precio_unitario  INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS historial_estados (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    pedido_id        INTEGER NOT NULL REFERENCES pedidos(id) ON DELETE CASCADE,
    estado_anterior  TEXT,
    estado_nuevo     TEXT    NOT NULL,
    nota             TEXT,
    usuario_id       INTEGER NOT NULL REFERENCES usuarios(id),
    fecha            TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE INDEX IF NOT EXISTS idx_productos_nombre ON productos(nombre);
CREATE INDEX IF NOT EXISTS idx_pedidos_estado   ON pedidos(estado);
