# Sistema de Registro de Notas

**Versión 2.5** | Aplicación web de gestión académica para docentes de educación básica

El Sistema de Registro de Notas es una aplicación web que permite a los docentes planificar sus sesiones de aprendizaje y exámenes, registrar las calificaciones de sus estudiantes con la escala de logro AD, A, B y C, evaluar mediante listas de cotejo y obtener reportes y estadísticas del rendimiento de cada curso.

La documentación completa del sistema (descripción de la obra, arquitectura, modelo de datos, manual de usuario y pruebas) se encuentra en [docs/Documentacion_del_Sistema.md](docs/Documentacion_del_Sistema.md).

---

## Contenido

1. [Características](#características)
2. [Tecnologías](#tecnologías)
3. [Requisitos](#requisitos)
4. [Instalación](#instalación)
5. [Configuración](#configuración)
6. [Estructura del proyecto](#estructura-del-proyecto)
7. [Reglas de cálculo](#reglas-de-cálculo)
8. [Seguridad](#seguridad)
9. [Componentes de terceros](#componentes-de-terceros)

---

## Características

| Módulo | Funciones |
|---|---|
| Acceso | Inicio de sesión de docentes con bloqueo temporal ante intentos fallidos y cierre de sesión seguro. |
| Panel general | Indicadores de estudiantes, sesiones, promedio general y avance de registro; gráficas de distribución de calificaciones, promedio por curso, evolución mensual y proporción de logro por curso; estudiantes que requieren apoyo; actividades recientes y próximas. |
| Cursos | Vista por curso con sus sesiones de aprendizaje y exámenes, avance de calificación de cada uno, y creación, edición y eliminación de sesiones y exámenes con confirmación previa. |
| Calificaciones | Registro de notas por sesión y por examen con observaciones, llenado rápido de pendientes, búsqueda de estudiantes y aviso de cambios sin guardar. |
| Listas de cotejo | Evaluación de criterios por estudiante y gestión de criterios (agregar, editar, ordenar, activar, desactivar y eliminar). |
| Reportes | Reporte de sesiones y reporte completo con promedios; exportación a Excel e impresión o guardado en PDF. |
| Estudiantes | Listado con búsqueda y ficha de rendimiento de cada estudiante por curso. |
| Mi cuenta | Actualización de datos personales y cambio de contraseña. |

Además, la interfaz cuenta con modo claro (predeterminado) y modo oscuro, diseño adaptable a computadoras, tabletas y teléfonos, y animaciones que respetan la preferencia de movimiento reducido del sistema operativo.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Servidor | PHP 8 con PDO |
| Base de datos | MySQL 5.7+ o MariaDB 10.4+ |
| Interfaz | HTML5, CSS3 y JavaScript sin frameworks |
| Gráficas | Chart.js 4.4.1 |
| Iconos y tipografía | Font Awesome 6.5.1 e Inter (Google Fonts) |

## Requisitos

- Servidor web con PHP 8.0 o superior y la extensión `pdo_mysql`.
- Servidor de base de datos MySQL 5.7 o superior, o MariaDB 10.4 o superior.
- Navegador actualizado (Chrome, Edge, Firefox o Safari).
- Conexión a internet en el navegador para cargar tipografía, iconos y la librería de gráficas. Sin conexión, el panel general muestra la información en tablas.

## Instalación

1. Copiar la carpeta del proyecto en el directorio público del servidor web.
2. Crear una base de datos con juego de caracteres `utf8mb4` e importar `db/registronotasdb.sql`.
3. (Opcional) Importar `db/datos_demo.sql` para cargar datos de ejemplo.
4. Configurar el acceso a la base de datos según la sección [Configuración](#configuración).
5. Abrir `index.php` en el navegador e ingresar con el usuario de prueba `demo` y la contraseña `password`.

**Actualización desde una versión anterior:** ejecutar `db/actualizacion.sql` sobre la base de datos existente. El script puede ejecutarse más de una vez sin efectos adversos.

**Prueba local con XAMPP (Windows, PowerShell):**

```powershell
$env:DB_HOST="127.0.0.1"; $env:DB_NAME="registronotasdb"; $env:DB_USER="root"; C:\xampp\php\php.exe -S localhost:8000
```

## Configuración

Los parámetros se definen en `includes/config.php`. Los datos de conexión también pueden establecerse mediante variables de entorno, que tienen prioridad sobre los valores del archivo.

| Parámetro | Descripción |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Datos de conexión a la base de datos. |
| `GRADO_SECCION_ID` | Grado y sección con los que trabaja el sistema. |
| `NOMBRE_INSTITUCION`, `NOMBRE_SISTEMA` | Textos que se muestran en la interfaz y en los reportes. |
| `PESO_SESIONES`, `PESO_EXAMENES` | Ponderación del promedio final (por defecto 0.7 y 0.3). |

## Estructura del proyecto

```
RegistroNotas/
|-- index.php                 Página de presentación
|-- login.php, logout.php     Inicio y cierre de sesión
|-- dashboard.php             Panel general
|-- cursos.php                Cursos, sesiones y exámenes
|-- registrar_notas.php       Notas de sesiones
|-- registrar_examen.php      Notas de exámenes y exportación
|-- lista_cotejo.php          Listas de cotejo
|-- gestion_criterios.php     Criterios de evaluación
|-- reportes.php              Reportes y exportación a Excel
|-- estudiantes.php           Estudiantes y rendimiento
|-- configuracion.php         Datos personales y contraseña
|-- includes/                 Configuración, conexión, funciones y plantillas comunes
|-- css/style.css             Hoja de estilos
|-- js/script.js              Comportamiento de la interfaz
|-- js/graficos.js            Gráficas del panel general
|-- img/logo.png              Logotipo
|-- db/                       Scripts de base de datos
`-- docs/                     Documentación del sistema
```

## Reglas de cálculo

- Escala numérica: AD = 4, A = 3, B = 2, C = 1.
- Promedio de sesiones: promedio simple de las sesiones calificadas.
- Promedio de exámenes: promedio ponderado según el peso de cada examen.
- Promedio final: 70 % sesiones y 30 % exámenes. Si el estudiante solo tiene notas de un tipo, se usa ese promedio.
- Conversión del promedio a letra: AD desde 3.5; A desde 2.5; B desde 1.5; C por debajo de 1.5.

## Seguridad

- Contraseñas almacenadas con `password_hash` y verificadas con `password_verify`.
- Consultas preparadas con PDO en todas las operaciones con la base de datos.
- Token CSRF en todos los formularios y acciones que modifican datos.
- Escape de toda la información mostrada para prevenir ataques XSS.
- Control de pertenencia: cada docente solo accede a sus propios cursos, sesiones, exámenes y criterios.
- Regeneración del identificador de sesión al iniciar sesión y cookies `HttpOnly` y `SameSite`.
- Bloqueo temporal de 60 segundos tras cinco intentos de acceso fallidos.
- Cabeceras de seguridad HTTP y bloqueo del acceso directo a la carpeta `includes/`.

## Componentes de terceros

El sistema utiliza los siguientes componentes externos. Se cargan desde redes de distribución de contenido y no forman parte del código fuente propio del sistema:

| Componente | Uso | Licencia |
|---|---|---|
| Chart.js 4.4.1 | Gráficas del panel general | MIT |
| Font Awesome Free 6.5.1 | Iconos de la interfaz | Iconos CC BY 4.0, fuentes SIL OFL 1.1, código MIT |
| Inter | Tipografía | SIL Open Font License 1.1 |
