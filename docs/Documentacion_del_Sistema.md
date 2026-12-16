# Documentación del Sistema de Registro de Notas

**Versión del software:** 2.5
**Tipo:** Aplicación web cliente-servidor
**Idioma de la interfaz:** Español

---

## Índice

1. [Datos generales del sistema](#1-datos-generales-del-sistema)
2. [Descripción del sistema](#2-descripción-del-sistema)
3. [Objetivos y alcance](#3-objetivos-y-alcance)
4. [Usuarios del sistema](#4-usuarios-del-sistema)
5. [Descripción funcional por módulos](#5-descripción-funcional-por-módulos)
6. [Reglas de negocio](#6-reglas-de-negocio)
7. [Arquitectura del sistema](#7-arquitectura-del-sistema)
8. [Estructura del código fuente](#8-estructura-del-código-fuente)
9. [Modelo de datos](#9-modelo-de-datos)
10. [Seguridad](#10-seguridad)
11. [Interfaz de usuario](#11-interfaz-de-usuario)
12. [Requisitos técnicos](#12-requisitos-técnicos)
13. [Instalación, configuración y despliegue](#13-instalación-configuración-y-despliegue)
14. [Manual de usuario](#14-manual-de-usuario)
15. [Pruebas realizadas](#15-pruebas-realizadas)
16. [Métricas del código fuente](#16-métricas-del-código-fuente)
17. [Componentes de terceros](#17-componentes-de-terceros)
18. [Limitaciones conocidas y mejoras previstas](#18-limitaciones-conocidas-y-mejoras-previstas)
19. [Historial de versiones](#19-historial-de-versiones)

---

## 1. Datos generales del sistema

| Campo | Información |
|---|---|
| Título | Sistema de Registro de Notas |
| Versión | 2.5 |
| Tipo | Aplicación web cliente-servidor |
| Lenguajes de programación | PHP, SQL, JavaScript, HTML y CSS |
| Sistema gestor de base de datos | MySQL / MariaDB |

## 2. Descripción del sistema

El Sistema de Registro de Notas es una aplicación web desarrollada para apoyar la labor de evaluación de los docentes de educación básica. Permite organizar los cursos que dicta cada docente, programar sesiones de aprendizaje y exámenes, registrar las calificaciones de los estudiantes con la escala de niveles de logro (AD: logro destacado, A: logro esperado, B: en proceso, C: en inicio) y evaluar el desempeño mediante listas de cotejo con criterios configurables.

A partir de la información registrada, el sistema calcula automáticamente promedios por sesión, por examen y finales, presenta indicadores y gráficas del rendimiento del grupo, identifica a los estudiantes que requieren apoyo y genera reportes que pueden exportarse a Excel o imprimirse.

La aplicación funciona en el navegador, no requiere instalación en los equipos de los docentes y se adapta a computadoras, tabletas y teléfonos.

## 3. Objetivos y alcance

### 3.1 Objetivo general

Facilitar a los docentes el registro, seguimiento y análisis de las calificaciones de sus estudiantes en un único sistema, reduciendo el trabajo manual y los errores de cálculo.

### 3.2 Objetivos específicos

- Centralizar la información de cursos, sesiones de aprendizaje, exámenes y calificaciones.
- Agilizar el registro de notas mediante controles de un solo clic y llenado rápido de pendientes.
- Calcular los promedios de forma automática y consistente.
- Ofrecer listas de cotejo con criterios propios para cada sesión.
- Presentar indicadores y gráficas que apoyen la toma de decisiones pedagógicas.
- Generar reportes listos para entregar, en Excel o impresos.
- Proteger la información con controles de acceso y buenas prácticas de seguridad.

### 3.3 Alcance

El sistema cubre la gestión académica de un grado y sección configurables, para uno o varios docentes, cada uno con sus propios cursos. Incluye el registro de sesiones, exámenes, calificaciones y evaluaciones por criterios, el cálculo de promedios y la emisión de reportes. La administración de docentes, estudiantes y cursos se realiza directamente en la base de datos.

## 4. Usuarios del sistema

| Perfil | Descripción | Acceso |
|---|---|---|
| Docente | Usuario principal. Gestiona sus cursos, registra notas y consulta reportes. | Mediante usuario (DNI) y contraseña. Solo visualiza y modifica su propia información. |
| Visitante | Persona no autenticada. | Solo puede ver la página de presentación y el formulario de acceso. |

## 5. Descripción funcional por módulos

### 5.1 Presentación y acceso

- **Página de presentación** (`index.php`): describe el sistema y dirige al formulario de acceso.
- **Inicio de sesión** (`login.php`): valida el usuario y la contraseña. Tras cinco intentos fallidos, bloquea temporalmente el acceso durante 60 segundos. Incluye la opción de mostrar la contraseña y datos de una cuenta de prueba.
- **Cierre de sesión** (`logout.php`): elimina la sesión y su cookie. Se ejecuta mediante un formulario protegido con token.

### 5.2 Panel general

Pantalla principal tras el inicio de sesión (`dashboard.php`). Muestra:

- **Indicadores:** número de estudiantes, sesiones realizadas frente a programadas, promedio general con su nivel de logro y avance de registro (notas registradas frente a las esperadas en las sesiones ya realizadas).
- **Gráficas:**
  - Distribución de calificaciones (gráfico de dona) con el total de notas.
  - Promedio por curso (barras horizontales en la escala de 1 a 4).
  - Evolución mensual del promedio (gráfico de línea).
  - Proporción de niveles de logro por curso (barras apiladas al 100 %).
- **Tabla de datos de cada gráfica,** accesible con el botón "Ver tabla".
- **Estudiantes que requieren apoyo:** los cinco promedios más bajos, con acceso a su ficha.
- **Próximas actividades y actividad reciente:** sesiones y exámenes ordenados por fecha.

### 5.3 Cursos

Módulo `cursos.php`. Presenta la lista de cursos del docente con su promedio y, al seleccionar uno, su detalle:

- Datos del curso, número de sesiones, exámenes y estudiantes, y promedio.
- Accesos directos a notas de sesiones, notas de exámenes y reporte del curso.
- Pestaña **Sesiones de aprendizaje:** cada sesión muestra fecha, título, duración, evidencia, competencia y avance de calificación, con botones para registrar notas, abrir la lista de cotejo y gestionar criterios.
- Pestaña **Exámenes:** cada examen muestra tipo, descripción, fecha, peso y avance, con botones para registrar notas y exportar a Excel.
- **Nueva sesión:** formulario con curso, título, fecha, duración, evidencia y competencia. Al guardar, el sistema genera el código de la sesión, registra la competencia, crea la lista de cotejo con cuatro criterios iniciales y la vincula con todos los estudiantes de la sección.
- **Nuevo examen:** formulario con curso, tipo (bimestral, recuperación o sustitutorio), fecha, descripción y peso.
- **Editar sesión o examen:** formulario con los datos actuales ya completados. Las notas y la lista de cotejo se conservan.
- **Eliminar sesión o examen:** ventana de confirmación que indica cuántas notas registradas se perderán. Al eliminar una sesión se eliminan también sus notas, su competencia y su lista de cotejo con sus criterios y evaluaciones; al eliminar un examen se eliminan sus notas.

### 5.4 Registro de notas de sesiones y exámenes

Módulos `registrar_notas.php` y `registrar_examen.php`, con la misma forma de trabajo:

1. Selección del curso y de la sesión o examen.
2. Ficha informativa del elemento seleccionado.
3. Tabla de estudiantes con botones AD, A, B, C y "sin nota", y un campo de observaciones.
4. Herramientas de apoyo: completar con una misma nota a los estudiantes sin calificación, búsqueda de estudiantes, leyenda de la escala, contador de estudiantes con nota y aviso de cambios sin guardar.
5. Guardado de todas las notas en una sola operación.

El módulo de exámenes permite además exportar las notas del examen a Excel.

### 5.5 Listas de cotejo y criterios

- **Selección** (`lista_cotejo.php` sin parámetros): permite elegir el curso y la sesión a evaluar.
- **Evaluación** (`lista_cotejo.php?sesion=...`): matriz de estudiantes y criterios con casillas de verificación, porcentaje de cumplimiento por estudiante, resumen del grupo (progreso total, completos, parciales y sin criterios cumplidos), opciones para marcar o desmarcar todo, búsqueda y guardado.
- **Gestión de criterios** (`gestion_criterios.php`): agregar, editar, subir, bajar, desactivar, activar y eliminar criterios. Un criterio con evaluaciones cumplidas no puede eliminarse, solo desactivarse.

### 5.6 Reportes

Módulo `reportes.php`:

- **Reporte de sesiones:** nota de cada estudiante en cada sesión, promedio y estado.
- **Reporte completo:** notas de sesiones y exámenes, promedio de sesiones, promedio de exámenes, promedio final y estado.
- **Resumen:** promedio final general y cantidad de estudiantes por nivel de logro.
- **Exportación:** archivo Excel de sesiones, archivo Excel completo e impresión o guardado en PDF desde el navegador.

### 5.7 Estudiantes

Módulo `estudiantes.php`:

- Listado de estudiantes de la sección con búsqueda por nombre, apellido o DNI y número de notas registradas.
- Ficha del estudiante con su rendimiento en cada curso: sesiones calificadas, promedio de sesiones, promedio de exámenes, promedio final y estado.

### 5.8 Mi cuenta

Módulo `configuracion.php`:

- Actualización de nombres, apellidos, correo electrónico y teléfono, con validación de formato y de correo no repetido.
- Cambio de contraseña con verificación de la contraseña actual, longitud mínima de ocho caracteres y confirmación.

## 6. Reglas de negocio

| Código | Regla |
|---|---|
| RN-01 | Las calificaciones válidas son AD, A, B y C. |
| RN-02 | Para los cálculos, AD equivale a 4, A a 3, B a 2 y C a 1. |
| RN-03 | El promedio de sesiones es el promedio simple de las sesiones calificadas del estudiante en el curso. |
| RN-04 | El promedio de exámenes es el promedio ponderado por el peso de cada examen calificado. |
| RN-05 | El promedio final es 70 % del promedio de sesiones y 30 % del promedio de exámenes. Si solo existe uno de los dos, se usa ese promedio. Los porcentajes son configurables. |
| RN-06 | Conversión del promedio a nivel de logro: AD desde 3.5, A desde 2.5, B desde 1.5 y C por debajo de 1.5. |
| RN-07 | Estado según el promedio: Excelente (desde 3.5), Bueno (desde 2.5), Regular (desde 1.5) y Necesita mejorar (por debajo de 1.5). |
| RN-08 | El peso de un examen debe estar entre 10 y 50. |
| RN-09 | La duración de una sesión debe estar entre 30 y 180 minutos. |
| RN-10 | Los códigos de sesión, lista de cotejo y examen se asignan automáticamente en orden correlativo. |
| RN-11 | Cada sesión nueva crea su lista de cotejo con cuatro criterios iniciales. |
| RN-12 | Una nota en blanco sin observación elimina la calificación anterior; con observación, se conserva la observación sin nota. |
| RN-13 | Al guardar una lista de cotejo, cada casilla mostrada se registra como cumplida o no cumplida. |
| RN-14 | Un criterio con evaluaciones cumplidas no puede eliminarse; puede desactivarse. |
| RN-15 | Cada docente solo puede ver y modificar sus propios cursos y la información asociada. |
| RN-16 | El avance de registro considera solo las sesiones con fecha igual o anterior a la actual. |
| RN-17 | La eliminación de una sesión borra en una sola operación sus notas, competencia, lista de cotejo, criterios y evaluaciones. Si alguna parte falla, no se elimina nada. |
| RN-18 | La eliminación de un examen borra también sus notas. |
| RN-19 | Toda eliminación requiere confirmación expresa del docente. |

## 7. Arquitectura del sistema

### 7.1 Modelo general

El sistema sigue una arquitectura cliente-servidor de tres capas:

```
+-----------------------+       HTTP/HTTPS       +-------------------------+       PDO       +------------------+
|  Navegador web        | <--------------------> |  Servidor web con PHP   | <-------------> |  MySQL / MariaDB |
|  HTML, CSS, JS        |                        |  Páginas y lógica       |                 |  Datos           |
|  Chart.js (gráficas)  |                        |  includes/ (comunes)    |                 |                  |
+-----------------------+                        +-------------------------+                 +------------------+
```

- **Presentación:** páginas HTML generadas en el servidor, con estilos propios y JavaScript para la interacción (menús, ventanas, filtros, contadores, gráficas).
- **Lógica:** cada página PHP procesa sus formularios, valida los datos, aplica las reglas de negocio y consulta la base de datos mediante funciones comunes.
- **Datos:** base de datos relacional con integridad referencial.

### 7.2 Flujo de una petición

1. El navegador solicita una página.
2. La página carga `includes/funciones.php`, que inicia la sesión, abre la conexión y define las funciones comunes.
3. Se verifica que el docente haya iniciado sesión.
4. Si la petición es un envío de formulario, se valida el token CSRF y los datos, se ejecutan las operaciones dentro de una transacción y se redirige con un mensaje de resultado.
5. Si es una consulta, se obtienen los datos verificando que pertenezcan al docente y se genera la página con la plantilla común (`includes/header.php` y `includes/footer.php`).

### 7.3 Componentes comunes

| Archivo | Responsabilidad |
|---|---|
| `includes/config.php` | Parámetros de conexión y de funcionamiento. |
| `includes/database.php` | Conexión PDO con manejo de errores. |
| `includes/funciones.php` | Sesión, cabeceras de seguridad, escape de datos, mensajes, CSRF, escala de notas, consultas con verificación de pertenencia y exportación a Excel. |
| `includes/head.php` | Metadatos, tema de color, tipografía, iconos y estilos. |
| `includes/header.php` | Estructura superior: menú lateral, barra superior y mensajes. |
| `includes/sidebar.php` | Menú lateral agrupado con subopciones y detección de la opción activa. |
| `includes/footer.php` | Pie de página y carga de scripts. |
| `includes/tabla_notas.php` | Tabla de registro de notas compartida por sesiones y exámenes. |
| `includes/guardar_notas.php` | Guardado transaccional de notas de sesiones y exámenes. |
| `includes/boton_tema.php` | Botón de cambio entre modo claro y oscuro. |

## 8. Estructura del código fuente

| Archivo | Líneas | Descripción |
|---|---:|---|
| `index.php` | 74 | Página de presentación. |
| `login.php` | 137 | Inicio de sesión con bloqueo por intentos fallidos. |
| `logout.php` | 14 | Cierre de sesión. |
| `dashboard.php` | 392 | Panel general con indicadores, gráficas y listas. |
| `cursos.php` | 715 | Cursos, sesiones y exámenes: creación, edición y eliminación. |
| `registrar_notas.php` | 128 | Registro de notas de sesiones. |
| `registrar_examen.php` | 164 | Registro de notas de exámenes y exportación a Excel. |
| `lista_cotejo.php` | 336 | Selección y evaluación de listas de cotejo. |
| `gestion_criterios.php` | 253 | Gestión de criterios de evaluación. |
| `reportes.php` | 348 | Reportes, promedios y exportación a Excel. |
| `estudiantes.php` | 186 | Listado y ficha de rendimiento de estudiantes. |
| `configuracion.php` | 168 | Datos personales y cambio de contraseña. |
| `includes/config.php` | 22 | Configuración. |
| `includes/database.php` | 19 | Conexión a la base de datos. |
| `includes/funciones.php` | 277 | Funciones comunes. |
| `includes/head.php` | 20 | Encabezado HTML común. |
| `includes/header.php` | 50 | Estructura superior común. |
| `includes/sidebar.php` | 141 | Menú lateral. |
| `includes/footer.php` | 13 | Pie de página común. |
| `includes/tabla_notas.php` | 99 | Tabla de registro de notas. |
| `includes/guardar_notas.php` | 52 | Guardado de notas. |
| `includes/boton_tema.php` | 4 | Botón de tema. |
| `includes/.htaccess` | 8 | Bloqueo de acceso directo a la carpeta. |
| `css/style.css` | 1286 | Hoja de estilos completa (modo claro y oscuro, adaptable e impresión). |
| `js/script.js` | 464 | Interacción de la interfaz. |
| `js/graficos.js` | 270 | Gráficas del panel general. |
| `db/registronotasdb.sql` | 624 | Estructura y datos iniciales de la base de datos. |
| `db/actualizacion.sql` | 14 | Actualización de bases de datos de versiones anteriores. |
| `db/datos_demo.sql` | 195 | Datos de ejemplo. |
| `img/logo.png` | - | Logotipo (426 x 426 píxeles). |

## 9. Modelo de datos

### 9.1 Diagrama de relaciones

```
docente 1---N curso 1---N sesion_de_aprendizaje 1---N notas N---1 estudiante
   |               |              |       |                          |
   1               1              1       1                          N
   |               |              |       |                          |
   N               N              N       1                          1
telefono_docente  examen     competencia  lista_de_cotejo         gradoseccion
                   |                       |        |
                   1                       1        1
                   |                       |        |
                   N                       N        N
              notas_examen              criterio  evaluacion
                                           |
                                           1
                                           |
                                           N
                                   evaluacion_detalle
```

### 9.2 Descripción de las tablas

**docente** - Docentes usuarios del sistema.

| Campo | Tipo | Descripción |
|---|---|---|
| DNIdocente | varchar(8), PK | DNI del docente; se usa como usuario. |
| nombres | varchar(100) | Nombres. |
| apellidos | varchar(100) | Apellidos. |
| correo | varchar(100), único | Correo electrónico. |
| contrasena | varchar(255) | Contraseña cifrada con hash. |

**telefono_docente** - Teléfonos de contacto del docente.

| Campo | Tipo | Descripción |
|---|---|---|
| DNIdocente | varchar(8), PK, FK | Docente. |
| telefono | varchar(20), PK | Número de teléfono. |

**gradoseccion** - Grados y secciones.

| Campo | Tipo | Descripción |
|---|---|---|
| id_grado_seccion | int, PK | Identificador. |
| grado | varchar(20) | Grado. |
| seccion | varchar(10) | Sección. |

**estudiante** - Estudiantes.

| Campo | Tipo | Descripción |
|---|---|---|
| DNIestudiante | varchar(8), PK | DNI del estudiante. |
| nombres | varchar(100) | Nombres. |
| apellidos | varchar(100) | Apellidos. |
| id_grado_seccion | int, FK | Grado y sección. |

**curso** - Cursos asignados a cada docente.

| Campo | Tipo | Descripción |
|---|---|---|
| codigo_curso | int, PK | Código del curso. |
| nombre | varchar(100) | Nombre del curso. |
| DNIdocente | varchar(8), FK | Docente a cargo. |

**sesion_de_aprendizaje** - Sesiones de aprendizaje de cada curso.

| Campo | Tipo | Descripción |
|---|---|---|
| codigo_sesion | int, PK | Código de la sesión. |
| fecha | date | Fecha. |
| duracion | int | Duración en minutos. |
| titulo | varchar(150) | Título. |
| evidencia_aprendizaje | varchar(150) | Evidencia de aprendizaje. |
| codigo_curso | int, FK | Curso. |
| id_grado_seccion | int, FK | Grado y sección. |

**competencia** - Competencia trabajada en cada sesión.

| Campo | Tipo | Descripción |
|---|---|---|
| id_competencia | int, PK | Identificador. |
| descripcion | varchar(150) | Descripción de la competencia. |
| codigo_sesion | int, FK | Sesión. |

**notas** - Calificaciones de sesiones.

| Campo | Tipo | Descripción |
|---|---|---|
| DNIestudiante | varchar(8), PK, FK | Estudiante. |
| codigo_sesion | int, PK, FK | Sesión. |
| nota_final | varchar(2) | AD, A, B o C. |
| observaciones | varchar(200) | Observaciones del docente. |

**examen** - Exámenes de cada curso.

| Campo | Tipo | Descripción |
|---|---|---|
| codigo_examen | int, PK | Código del examen. |
| codigo_curso | int, FK | Curso. |
| tipo_examen | enum | Bimestral, recuperación o sustitutorio. |
| fecha | date | Fecha. |
| descripcion | varchar(200) | Descripción. |
| peso | decimal(5,2) | Peso del examen (10 a 50). |

**notas_examen** - Calificaciones de exámenes.

| Campo | Tipo | Descripción |
|---|---|---|
| DNIestudiante | varchar(8), PK, FK | Estudiante. |
| codigo_examen | int, PK, FK | Examen. |
| nota_final | varchar(2) | AD, A, B o C. |
| observaciones | varchar(200) | Observaciones. |

**lista_de_cotejo** - Lista de cotejo de cada sesión.

| Campo | Tipo | Descripción |
|---|---|---|
| codigo_listacot | int, PK | Código de la lista. |
| proposito | varchar(150) | Propósito de la evaluación. |
| codigo_sesion | int, FK | Sesión. |
| id_grado_seccion | int, FK | Grado y sección. |

**criterio** - Criterios de cada lista de cotejo.

| Campo | Tipo | Descripción |
|---|---|---|
| id_criterio | int, PK | Identificador. |
| descripcion | varchar(150) | Descripción del criterio. |
| codigo_listacot | int, FK | Lista de cotejo. |
| activo | tinyint(1) | Indica si el criterio está activo. |
| orden | int | Posición del criterio en la lista. |

**evaluacion** - Estudiantes asignados a cada lista de cotejo.

| Campo | Tipo | Descripción |
|---|---|---|
| DNIestudiante | varchar(8), PK, FK | Estudiante. |
| codigo_listacot | int, PK, FK | Lista de cotejo. |

**evaluacion_detalle** - Resultado de cada criterio por estudiante.

| Campo | Tipo | Descripción |
|---|---|---|
| id_evaluacion_detalle | int, PK | Identificador. |
| DNIestudiante | varchar(8), FK | Estudiante. |
| codigo_listacot | int, FK | Lista de cotejo. |
| id_criterio | int, FK | Criterio. |
| cumplido | tinyint(1) | 1 si el criterio se cumple, 0 si no. |
| observaciones | text | Observaciones. |
| fecha_evaluacion | timestamp | Fecha y hora de la última evaluación. |

La combinación de estudiante, lista y criterio es única.

**password_resets** - Tabla reservada para la recuperación de contraseñas (no utilizada en la versión actual).

### 9.3 Scripts de base de datos

| Script | Propósito |
|---|---|
| `db/registronotasdb.sql` | Crea la estructura completa con índices, claves foráneas y datos iniciales. |
| `db/actualizacion.sql` | Actualiza bases de datos de versiones anteriores (peso de exámenes y limpieza de notas vacías). Puede ejecutarse varias veces. |
| `db/datos_demo.sql` | Agrega sesiones, exámenes, notas y evaluaciones de ejemplo sin duplicar ni alterar registros existentes. |

## 10. Seguridad

| Riesgo | Medida implementada |
|---|---|
| Robo de contraseñas | Almacenamiento con `password_hash` y actualización automática del hash si el algoritmo cambia. |
| Inyección SQL | Consultas preparadas con PDO y desactivación de la emulación de sentencias preparadas. |
| Secuencias de comandos en sitios cruzados (XSS) | Escape de toda la información mostrada con `htmlspecialchars` y datos de gráficas codificados con protección de etiquetas. |
| Falsificación de peticiones (CSRF) | Token aleatorio por sesión validado en todos los formularios, incluido el cierre de sesión. |
| Acceso a datos de otros docentes | Verificación de pertenencia en cada consulta de cursos, sesiones, exámenes y criterios. |
| Fijación de sesión | Regeneración del identificador de sesión al iniciar sesión y al cambiar la contraseña. |
| Ataques de fuerza bruta | Bloqueo de 60 segundos tras cinco intentos fallidos. |
| Exposición de errores | Los errores técnicos se registran en el servidor y el usuario recibe mensajes genéricos. |
| Acceso directo a archivos internos | Regla `.htaccess` que bloquea la carpeta `includes/`. |
| Inserción en marcos de otros sitios | Cabecera `X-Frame-Options: SAMEORIGIN`. |
| Inconsistencia de datos | Transacciones en las operaciones de varias tablas y validación de datos en el servidor. |

Las cookies de sesión se configuran como `HttpOnly`, `SameSite=Lax` y `Secure` cuando el sitio funciona con HTTPS.

## 11. Interfaz de usuario

- **Estilo visual:** paneles translúcidos con desenfoque sobre un fondo de color ("liquid glass"), tipografía Inter e iconos de Font Awesome.
- **Temas:** modo claro predeterminado y modo oscuro, con botón en la barra superior. La elección se guarda en el navegador.
- **Navegación:** menú lateral agrupado (Inicio, Cursos, Calificaciones, Reportes, Estudiantes y Mi cuenta) con subopciones desplegables, y barra superior con la ubicación actual y la fecha.
- **Diseño adaptable:** en pantallas pequeñas el menú lateral se oculta y se abre con un botón, y las tablas de notas se presentan como tarjetas por estudiante.
- **Animaciones:** entrada progresiva de secciones, contadores numéricos, barras de progreso, transiciones de menús y ventanas. Se desactivan si el sistema operativo tiene activada la preferencia de movimiento reducido.
- **Accesibilidad:** contraste adecuado, foco visible para navegación con teclado, etiquetas para lectores de pantalla, colores de gráficas validados para personas con daltonismo y tabla de datos alternativa para cada gráfica.
- **Impresión:** los reportes se imprimen en orientación horizontal sin elementos de navegación.

## 12. Requisitos técnicos

### 12.1 Servidor

| Componente | Requisito mínimo |
|---|---|
| PHP | 8.0 o superior con la extensión `pdo_mysql` |
| Base de datos | MySQL 5.7 o MariaDB 10.4, o superiores |
| Servidor web | Apache, Nginx o el servidor integrado de PHP |
| Espacio en disco | Menos de 1 MB para la aplicación, más el tamaño de la base de datos |

### 12.2 Cliente

| Componente | Requisito |
|---|---|
| Navegador | Chrome, Edge, Firefox o Safari en versiones actuales |
| Resolución | Desde 360 píxeles de ancho |
| Conexión | Internet para cargar tipografía, iconos y la librería de gráficas |

## 13. Instalación, configuración y despliegue

### 13.1 Instalación

1. Copiar los archivos del proyecto en el directorio público del servidor.
2. Crear una base de datos con juego de caracteres `utf8mb4`.
3. Importar `db/registronotasdb.sql`.
4. Opcionalmente, importar `db/datos_demo.sql` para disponer de datos de ejemplo.
5. Configurar los datos de conexión.
6. Ingresar desde el navegador a `index.php`.

### 13.2 Configuración

Los parámetros se encuentran en `includes/config.php`. Los datos de conexión pueden definirse también mediante las variables de entorno `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS`.

| Parámetro | Valor por defecto | Descripción |
|---|---|---|
| `GRADO_SECCION_ID` | 1 | Grado y sección con los que trabaja el sistema. |
| `NOMBRE_INSTITUCION` | Institución Nacional | Nombre mostrado en la interfaz y en los reportes. |
| `NOMBRE_SISTEMA` | Sistema de Registro de Notas | Nombre del sistema. |
| `PESO_SESIONES` | 0.7 | Peso del promedio de sesiones en el promedio final. |
| `PESO_EXAMENES` | 0.3 | Peso del promedio de exámenes en el promedio final. |

### 13.3 Despliegue en un alojamiento web

1. Crear la base de datos desde el panel del alojamiento e importar los scripts con phpMyAdmin.
2. Subir los archivos por FTP o con el administrador de archivos del alojamiento.
3. Registrar en `includes/config.php` los datos de conexión que proporciona el alojamiento.
4. Verificar el acceso con la cuenta de prueba y cambiar las contraseñas de las cuentas reales.

### 13.4 Ejecución local

Con XAMPP en Windows, desde PowerShell y en la carpeta del proyecto:

```powershell
$env:DB_HOST="127.0.0.1"; $env:DB_NAME="registronotasdb"; $env:DB_USER="root"; C:\xampp\php\php.exe -S localhost:8000
```

Luego se abre `http://localhost:8000` en el navegador.

## 14. Manual de usuario

### 14.1 Ingresar al sistema

1. Abrir la dirección del sistema y pulsar **Acceder al sistema**.
2. Escribir el usuario (DNI) y la contraseña.
3. Pulsar **Iniciar sesión**. Se mostrará el panel general.

### 14.2 Moverse por el sistema

- Usar el menú lateral. Las opciones con flecha se despliegan para mostrar sus subopciones.
- En teléfonos y tabletas, abrir el menú con el botón de tres líneas de la barra superior.
- Cambiar entre modo claro y oscuro con el botón de luna o sol de la barra superior.

### 14.3 Crear una sesión de aprendizaje

1. Ir a **Cursos > Nueva sesión**, o pulsar **Nueva sesión** en la página de cursos.
2. Elegir el curso y completar título, fecha, duración, evidencia y competencia.
3. Pulsar **Guardar sesión**. La sesión aparece en la pestaña **Sesiones de aprendizaje** del curso con su lista de cotejo creada.

### 14.4 Crear un examen

1. Ir a **Cursos > Nuevo examen**.
2. Elegir el curso, el tipo de examen, la fecha, la descripción y el peso.
3. Pulsar **Guardar examen**. El examen aparece en la pestaña **Exámenes** del curso.

### 14.5 Editar o eliminar una sesión o un examen

1. Ir a **Cursos > Mis cursos** y elegir el curso.
2. En la pestaña **Sesiones de aprendizaje** o **Exámenes**, ubicar el elemento.
3. Para modificarlo, pulsar **Editar**, cambiar los datos y pulsar **Guardar cambios**.
4. Para borrarlo, pulsar **Eliminar**. Se mostrará una ventana con el número de notas que se perderán; pulsar **Eliminar sesión** o **Eliminar examen** para confirmar, o **Cancelar** para volver sin cambios.

### 14.6 Registrar notas

1. Ir a **Calificaciones > Notas de sesiones** (o **Notas de exámenes**), o pulsar **Registrar notas** en la sesión o examen dentro de **Cursos**.
2. Elegir el curso y la sesión o examen.
3. Pulsar AD, A, B o C para cada estudiante. El botón con aspa deja al estudiante sin nota.
4. Opcionalmente, escribir observaciones o usar **Completar los que no tienen nota con** para asignar una misma nota a los pendientes.
5. Pulsar **Guardar notas** en la barra inferior. Mientras haya cambios sin guardar, se muestra un aviso.

### 14.7 Evaluar con la lista de cotejo

1. Ir a **Calificaciones > Listas de cotejo**, elegir el curso y pulsar **Evaluar** en la sesión.
2. Marcar las casillas de los criterios que cumple cada estudiante. El porcentaje se actualiza al instante.
3. Pulsar **Guardar evaluaciones**.
4. Para cambiar los criterios, pulsar **Gestionar criterios** o **Criterios**.

### 14.8 Consultar reportes

1. Ir a **Reportes > Reporte de sesiones** o **Reportes > Reporte completo** y elegir el curso.
2. Cambiar entre **Solo sesiones** y **Completo** con el selector superior.
3. Descargar con **Excel sesiones** o **Excel completo**, o imprimir con **Imprimir / PDF**.

### 14.9 Consultar el rendimiento de un estudiante

1. Ir a **Estudiantes** y buscar por nombre, apellido o DNI.
2. Pulsar el botón del ojo para ver su ficha de rendimiento por curso.

### 14.10 Actualizar datos o contraseña

1. Ir a **Mi cuenta > Datos personales** para modificar nombres, apellidos, correo o teléfono.
2. Ir a **Mi cuenta > Cambiar contraseña**, escribir la contraseña actual y la nueva dos veces, y pulsar **Actualizar contraseña**.

### 14.11 Salir del sistema

Pulsar **Cerrar sesión** en la parte inferior del menú lateral.

## 15. Pruebas realizadas

| Tipo de prueba | Descripción | Resultado |
|---|---|---|
| Sintaxis | Revisión de sintaxis de todos los archivos PHP y JavaScript. | Sin errores. |
| Base de datos | Importación de `registronotasdb.sql`, `actualizacion.sql` y `datos_demo.sql`, esta última dos veces para comprobar que no duplica registros. | Correcto. |
| Funcional | Carga de todas las páginas y exportaciones a Excel sin errores ni advertencias. | Correcto. |
| Funcional | Creación, edición y eliminación de sesiones y exámenes; registro, modificación y eliminación de notas; evaluación y corrección de listas de cotejo; reordenamiento de criterios. | Correcto. |
| Integridad | Eliminación de una sesión con notas y lista de cotejo: se comprobó que no quedan notas, criterios, evaluaciones ni competencias huérfanas. | Correcto. |
| Validación | Rechazo de notas no válidas, fechas incorrectas, pesos y duraciones fuera de rango y campos obligatorios vacíos. | Correcto. |
| Seguridad | Envío de formularios sin token CSRF. | Rechazado. |
| Seguridad | Acceso, edición o eliminación de sesiones, exámenes y criterios de otro docente. | Rechazado. |
| Seguridad | Ingreso de etiquetas HTML en textos para comprobar el escape. | Se muestran como texto. |
| Seguridad | Cinco intentos de acceso fallidos consecutivos. | Bloqueo temporal activado. |
| Interfaz | Revisión en pantallas de escritorio, tableta y teléfono, en modo claro y oscuro. | Correcto. |
| Interfaz | Consola del navegador durante la navegación. | Sin errores. |
| Accesibilidad | Validación de los colores de las gráficas para distintos tipos de daltonismo y contraste. | Aprobado. |

## 16. Métricas del código fuente

| Lenguaje | Archivos | Líneas |
|---|---:|---:|
| PHP | 22 | 3 612 |
| JavaScript | 2 | 734 |
| CSS | 1 | 1 286 |
| SQL | 3 | 833 |
| **Total** | **28** | **6 465** |

Base de datos: 15 tablas y 19 relaciones de clave foránea.

## 17. Componentes de terceros

El sistema utiliza los siguientes componentes externos bajo sus respectivas licencias de libre uso. Se cargan desde redes de distribución de contenido y no forman parte del código fuente propio del sistema:

| Componente | Versión | Uso | Licencia |
|---|---|---|---|
| Chart.js | 4.4.1 | Gráficas del panel general | MIT |
| Font Awesome Free | 6.5.1 | Iconos | Iconos CC BY 4.0, fuentes SIL OFL 1.1, código MIT |
| Inter (Google Fonts) | - | Tipografía | SIL Open Font License 1.1 |

## 18. Limitaciones conocidas y mejoras previstas

### 18.1 Limitaciones

- El sistema trabaja con un grado y sección definidos en la configuración.
- El registro de docentes, estudiantes y cursos se realiza directamente en la base de datos.
- La recuperación de contraseña se solicita al administrador.
- El bloqueo por intentos fallidos se controla por sesión del navegador.
- La tipografía, los iconos y la librería de gráficas requieren conexión a internet.

### 18.2 Mejoras previstas

- Módulo de administración de docentes, estudiantes, cursos, grados y secciones.
- Recuperación de contraseña por correo electrónico.
- Soporte para varios grados y secciones por docente.
- Registro de asistencia.
- Exportación de reportes en formato PDF desde el servidor.

## 19. Historial de versiones

| Versión | Cambios principales |
|---|---|
| 1.x - 2.0 | Primeras versiones: acceso de docentes, cursos, sesiones, registro de notas, listas de cotejo y reportes. |
| 2.5 | Rediseño completo de la interfaz con estilo "liquid glass", modo claro y oscuro, menú lateral con subopciones y animaciones. Panel general con indicadores y gráficas. Nueva vista de cursos con edición y eliminación de sesiones y exámenes. Registro de notas con botones y llenado rápido. Selección de listas de cotejo y ficha de rendimiento de estudiantes. Refuerzo de seguridad (CSRF, control de pertenencia, bloqueo de intentos, cabeceras HTTP). Cálculo de promedios optimizado, transacciones en el guardado y corrección de la base de datos. |
