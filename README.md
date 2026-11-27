# 📦 Inventario & Ventas

Sistema web para controlar el **inventario** de un negocio pequeño y registrar **ventas** con ticket imprimible. Proyecto académico desarrollado con PHP, MySQL, HTML, CSS y JavaScript, pensado para correr localmente con **XAMPP**.

## ✨ Funcionalidades

- **Autenticación** con sesiones y contraseñas cifradas (`password_hash`), con dos roles:
  - `admin`: gestiona productos y categorías.
  - `vendedor`: registra ventas y consulta el inventario.
- **Panel** con ventas e ingresos del día y del mes, productos con stock bajo y los más vendidos.
- **Productos**: alta, edición, búsqueda, filtro por categoría y desactivación (borrado lógico para no perder el historial).
- **Categorías**: alta y baja.
- **Nueva venta**: buscador en vivo (fetch + JSON), carrito dinámico en JavaScript y descuento automático de stock.
- **Historial de ventas** con filtro por rango de fechas y **ticket** imprimible.

## 🛠️ Tecnologías

| Capa | Tecnología |
|------|-----------|
| Frontend | HTML5, CSS3 (Grid/Flexbox, diseño responsivo), JavaScript (ES6, `fetch`) |
| Backend | PHP 8 con PDO |
| Base de datos | MySQL / MariaDB |
| Entorno | XAMPP, VS Code |
| Control de versiones | Git y GitHub |

## 🔒 Buenas prácticas aplicadas

- Consultas **preparadas** (PDO) contra inyección SQL.
- Escape de salida con `htmlspecialchars` y `textContent` en JS contra XSS.
- Token **CSRF** en todos los formularios que modifican datos.
- `session_regenerate_id` al iniciar sesión.
- Las ventas se guardan en una **transacción** (`beginTransaction` / `commit`) con bloqueo de filas (`FOR UPDATE`) para evitar sobreventa.
- El servidor **no confía** en precios ni cantidades enviados por el navegador: los vuelve a leer de la base de datos.
- Credenciales fuera del repositorio (`config/config.php` está en `.gitignore`).

## 🚀 Instalación con XAMPP

1. Instala [XAMPP](https://www.apachefriends.org/) y enciende **Apache** y **MySQL**.
2. Copia la carpeta del proyecto en `C:\xampp\htdocs\inventario-ventas` (en Linux/macOS: `/opt/lampp/htdocs/`).
3. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`), ve a la pestaña **Importar** y selecciona `database/schema.sql`.
4. Copia `config/config.example.php` como `config/config.php` y ajusta usuario/contraseña si cambiaste los de XAMPP (por defecto `root` sin contraseña).
5. Entra a `http://localhost/inventario-ventas/`.

### Usuarios de prueba

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `admin123` | Administrador |
| `vendedor` | `vendedor123` | Vendedor |

> ⚠️ Son credenciales de demostración. Cámbialas si vas a publicar el sistema en un servidor real.

## 🗂️ Estructura

```
inventario-ventas/
├── api/productos.php        # Endpoint JSON para el buscador de ventas
├── assets/
│   ├── css/styles.css       # Estilos
│   └── js/venta.js          # Carrito y búsqueda en vivo
├── config/config.example.php
├── database/schema.sql      # Tablas + datos de ejemplo
├── includes/                # Conexión PDO, autenticación, helpers, layout
├── index.php                # Panel
├── login.php / logout.php
├── productos.php / producto_form.php
├── categorias.php
├── venta_nueva.php / venta_detalle.php / ventas.php
└── README.md
```

## 🗃️ Modelo de datos

```
usuarios ──< ventas ──< detalle_venta >── productos >── categorias
```

- `ventas` guarda el total y quién la hizo.
- `detalle_venta` guarda el **precio al momento de la venta**, así los reportes no cambian si el precio se modifica después.

## 🧭 Ideas para seguir mejorándolo

- Administración de usuarios (crear, editar, cambiar contraseña).
- Reporte de ventas en PDF o CSV.
- Paginación en listados y gráficas con Chart.js.
- Movimientos de inventario (entradas de mercancía).
- Pruebas automatizadas con PHPUnit.

## 👩‍💻 Autora

**María de Jesús Rivera Gómez**
Ingeniería en Sistemas Computacionales · Instituto Tecnológico de Orizaba
GitHub: [@marigo2312](https://github.com/marigo2312)

## 📄 Licencia

Distribuido bajo licencia MIT. Consulta el archivo `LICENSE`.
