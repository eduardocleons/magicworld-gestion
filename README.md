# Magic World Gestión

Prototipo funcional para organizar la información comercial de **Miscelánea Magic World** (Santiago de Cali): productos, precios, disponibilidad y pedidos.

Proyecto de grado – Ingeniería de Sistemas, Universidad Nacional Abierta y a Distancia (UNAD), curso 202016907.
Autor: Eduardo César León Sánchez.

## Funcionalidades

| Código | Requerimiento funcional |
|---|---|
| RF01 | Inicio de sesión con roles (administrador y vendedor) |
| RF02 | Registro y edición de productos (código, nombre, categoría, características, precio, unidades y foto) |
| RF03 | Consulta de productos por nombre, código, categoría o disponibilidad |
| RF04 | Historial de cambios de precio |
| RF05 | Disponibilidad automática según unidades (Disponible, Pocas unidades, Agotado) |
| RF06 | Registro de pedidos con cálculo automático del total |
| RF07 | Validación y descuento de unidades al confirmar; devolución al cancelar |
| RF08 | Seguimiento de estados con historial (Recibido → Confirmado → En preparación → Entregado / Cancelado) |
| RF09 | Consulta de pedidos por estado, cliente, teléfono o número |
| RF10 | Panel de resumen con pedidos pendientes y productos con pocas unidades |
| RF11 | Mensaje del pedido listo para copiar o abrir en WhatsApp |

## Tecnologías

- PHP 8.1 o superior, sin frameworks (arquitectura en capas: controlador, lógica de negocio y vistas).
- SQLite mediante PDO (consultas preparadas). El esquema está en `database/schema.sql` y puede migrarse a MySQL o PostgreSQL.
- HTML, CSS y JavaScript sin dependencias externas; diseño adaptable a celular.

## Cómo ejecutarlo

1. Instale PHP 8.1+ con las extensiones `pdo_sqlite` y `fileinfo` (vienen activas en XAMPP y en la mayoría de instalaciones).
2. Desde la carpeta del proyecto ejecute:

   ```bash
   php -S localhost:8000 -t public
   ```

3. Abra <http://localhost:8000> en el navegador.

La primera vez se crea la base de datos `data/magicworld.sqlite` con datos de ejemplo.

| Usuario | Contraseña | Rol |
|---|---|---|
| admin | admin123 | Administrador (gestiona productos y precios) |
| vendedor | vendedor123 | Vendedor (consulta productos y gestiona pedidos) |

Para reiniciar los datos de ejemplo, borre el archivo `data/magicworld.sqlite`.

## Pruebas

```bash
php tests/pruebas.php
```

Ejecuta 24 casos de prueba sobre una base de datos en memoria (no modifica los datos de la aplicación).

## Estructura

```
public/        Punto de entrada (index.php), estilos y fotos cargadas
src/           Conexión, autenticación, utilidades y lógica de negocio
views/         Pantallas (plantillas PHP)
database/      Esquema de la base de datos
tests/         Pruebas automáticas
data/          Base de datos SQLite (se genera al ejecutar)
```

## Seguridad y datos personales

Contraseñas cifradas con `password_hash`, protección CSRF en formularios, consultas preparadas contra inyección SQL, control de permisos por rol y registro mínimo de datos del cliente (nombre y teléfono), en atención a la Ley 1581 de 2012. Los datos incluidos son de ejemplo y no corresponden a información real del negocio.
