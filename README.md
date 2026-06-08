# Dashboard KPI con PHP MVC, MySQL, AJAX y Chart.js

Proyecto académico mejorado para la TAREA SEMANAL 4.

## Qué incluye

- Dashboard PHP MVC con modelo, controlador y vista separados
- KPIs de ventas totales, ticket promedio, transacciones y ventas de hoy
- Gráficos con Chart.js:
  - Ventas por mes
  - Ventas por categoría
  - Top 5 productos
- Tabla de rendimiento por vendedor
- Tabla de detalle paginada de 15 registros por página
- Filtro por rango de fechas
- Filtro por categoría
- Botón `Aplicar filtros` con actualización por AJAX sin recargar
- Exportación a PDF profesional con Dompdf
- Exportación opcional a CSV
- Mensajes de éxito/error y estado de carga
- Diseño responsive mejorado

## Estructura principal

- `config/Database.php`: conexión PDO
- `controllers/DashboardController.php`: dashboard, API AJAX y CSV
- `controllers/ReporteController.php`: exportación PDF
- `models/KPIModel.php`: consultas de KPIs y reportes
- `views/dashboard/index.php`: interfaz principal
- `public/assets/js/dashboard.js`: interactividad y AJAX
- `public/assets/css/dashboard.css`: estilos responsivos
- `database/schema.sql`: tabla `ventas` y datos de ejemplo

## KPIs calculados

- `Ventas totales`: suma del campo `total`
- `Ticket promedio`: promedio de venta por transacción
- `Transacciones`: cantidad de registros en el rango filtrado
- `Ventas hoy`: total y transacciones del día actual

## Instalación

1. Importar la base de datos:

```sql
database/schema.sql
```

Esto crea y usa la base `dashboard_kpi_v2`, separada de la versión 1.

### Opción rápida desde consola

Si estás en la raíz del proyecto y tienes XAMPP instalado, puedes importar directo desde terminal:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
```

Si tu MySQL tiene contraseña:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
```

El archivo `schema.sql` ya incluye:

- creación de la base `dashboard_kpi_v2`
- selección automática de esa base
- creación de la tabla `ventas`
- carga de datos de ejemplo

2. Instalar dependencias de PHP:

```bash
composer install
```

3. Configurar la conexión en:

```text
config/Database.php
```

4. Iniciar el servidor local desde la carpeta `public`:

```bash
php -S localhost:8000
```

5. Abrir en el navegador:

```text
http://localhost:8000
```

## Cómo probar

1. Cambia el rango de fechas y la categoría.
2. Presiona `Aplicar filtros`.
3. Verifica que cambien:
   - KPIs
   - gráficos
   - tabla de vendedores
4. Usa `Exportar PDF` para generar el reporte con los mismos filtros.
5. Usa `Exportar CSV` para descargar los datos filtrados.
6. Navega la sección de detalle con `Anterior` y `Siguiente` para ver los registros de 15 en 15.

## Funcionamiento por consola

Si quieres dejar la base limpia y volver a cargarla sin abrir phpMyAdmin:

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS dashboard_kpi_v2;"
C:\xampp\mysql\bin\mysql.exe -u root dashboard_kpi_v2 < database\schema.sql
```

Eso recrea la base de la v2 y deja los datos listos para el dashboard.

## Retos superados

- El dashboard ahora responde por AJAX sin recarga completa.
- Los filtros afectan tanto KPIs como gráficos y tabla.
- El PDF respeta `fecha_inicio`, `fecha_fin` y `categoria`.
- Se añadió un logo ficticio para el reporte.
- Se mejoró la experiencia móvil y los estados de carga.
- Se agregó una base de datos con datos recientes de los últimos 6 meses.

## Notas

- Si quieres cambiar credenciales de MySQL, edita `config/Database.php`.
- Si importas la base varias veces, el script recrea la tabla `ventas`.
- La versión 2 usa `dashboard_kpi_v2`; la versión 1 puede seguir usando su propia base sin mezclarse.
- Puedes importar la base desde consola o desde phpMyAdmin; ambas opciones usan el mismo `schema.sql`.
- El bloque de detalle del dashboard está paginado a 15 registros por página.
