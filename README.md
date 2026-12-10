# Restaurante Comidas XYZ

Aplicación web en PHP para administrar el catálogo de un restaurante, organizar menús semanales y registrar ventas desde un punto de venta (POS). El sistema separa las tareas de administración y caja mediante roles.

[Ver aplicación en Vercel](https://restaurante-comidas-xyz.vercel.app/login) · [Consultar el estado del servicio](https://restaurante-comidas-xyz.vercel.app/api/health)

> La pantalla de acceso está disponible en línea. Para entrar a los módulos necesitas una cuenta activa con el rol correspondiente.

## Funciones

| Rol | Funciones |
| --- | --- |
| Administrador | Crear, editar e inhabilitar productos. Configurar los menús semanales. |
| Operario de facturación | Consultar el menú del día, buscar o registrar clientes, liquidar ventas y consultar el comprobante. |

El POS registra el detalle de cada venta, genera un identificador UUID para el comprobante y aplica el **8 % de impuesto al consumo** definido para el ejercicio.

## Tecnologías

- **Aplicación:** PHP 8.2 o superior, JavaScript, HTML y CSS.
- **Datos:** MySQL o TiDB Cloud con PDO MySQL.
- **Despliegue:** Vercel, Docker y FrankenPHP. En producción, TiDB almacena las sesiones para que puedan compartirse entre instancias.

## Ejecutar en local

**Requisitos:** PHP 8.2 o superior con `pdo_mysql` y `mbstring`, MySQL 8 y Composer.

1. Clona el repositorio y abre la carpeta del proyecto.

   ```bash
   git clone https://github.com/zhrdylan/Restaurante_Comidas_XYZ.git
   cd Restaurante_Comidas_XYZ
   composer install --no-dev
   ```

2. Copia `.env.example` como `.env` y configura el host, el puerto, la base de datos y el usuario de MySQL.
3. Crea la base `comidas_xyz` e importa [database/schema-tidb.sql](database/schema-tidb.sql). El esquema crea las tablas y los roles. Para iniciar sesión, registra una cuenta en `usuario` con el rol correspondiente y una contraseña almacenada como hash bcrypt.
4. Inicia el servidor.

   ```bash
   php -S 127.0.0.1:8000 -t public router.php
   ```

   Abre [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login). En Windows también puedes iniciar el servidor con `INICIAR_RESTAURANTE.bat`.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `public/` | Punto de entrada, rutas y recursos públicos. |
| `src/` | Controladores, modelos, enrutador y validaciones de acceso. |
| `views/` | Pantallas de acceso, administración y punto de venta. |
| `database/` | Esquema SQL y comando de importación para TiDB. |
| `Dockerfile.vercel` y `Caddyfile` | Configuración del contenedor de producción. |
