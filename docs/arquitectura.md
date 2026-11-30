# Traziva — Documento de arquitectura

**Proyecto:** Traziva, plataforma web de trazabilidad agrícola para Amanecer Biocentro Académico (UDLA).
**Equipo:** Dayana Paulette Vallejos Casanova y Vanessa Nicole Torres Chacón.
**Versión del documento:** 1.0 · 30/11/2026 (Sprint 6). Preparado para la revisión del comité de carrera.

---

## 1. Propósito y alcance

Traziva reemplaza el Excel y el libro de campo de la granja por una aplicación web donde se registra, por **plantación**, todo lo que ocurre en el cultivo: labores culturales, aplicaciones (fertilizaciones, drench, controles), eventos fitosanitarios, cosechas con su merma y observaciones. Con esos registros calcula un **Índice de Desempeño del Cultivo (IDC)** referencial, basado en reglas.

**Dentro del alcance:** web responsive (funciona en computadora y celular), autenticación propia con roles, gestión de catálogos y plantaciones, seguimiento operativo, cosecha y poscosecha, IDC, reportes en pantalla y CSV, auditoría.

**Fuera del alcance:** aplicación móvil nativa, modo sin conexión, inicio de sesión con la cuenta institucional (SSO), predicción o recomendaciones con inteligencia artificial, ventas, facturación y pagos, inventario de producto, clima referencial. El módulo de ganadería queda como trabajo futuro.

## 2. Tecnologías

| Capa | Tecnología | Versión |
|---|---|---|
| Lenguaje del servidor | PHP | 8.2 o superior (desarrollo: 8.4) |
| Framework | Laravel | 12 |
| Base de datos | MySQL (producción) · SQLite en memoria (pruebas) | 8 |
| Vistas | Blade con componentes propios | — |
| Estilos | Tailwind CSS | 3 |
| Interacción en el navegador | Alpine.js | 3 |
| Compilación de recursos | Vite | 5 |
| Lectura del Excel de Amanecer | PhpSpreadsheet | 2 |
| Pruebas automáticas | PHPUnit | 11 |
| Control de versiones | Git + GitHub (rama por sprint) | — |

Se eligió un stack **conocido, estable y con un solo lenguaje en el servidor**, que el equipo de TI de la UDLA puede mantener sin herramientas especiales.

## 3. Estilo arquitectónico

Traziva es un **monolito web por capas** sobre el patrón **MVC** de Laravel, con una capa explícita de **servicios** para la lógica de negocio.

- **Por qué un monolito:** es un MVP para un solo cliente y pocos usuarios. Un solo despliegue es más simple de construir, probar, asegurar y alojar en la infraestructura de la UDLA que varios servicios separados.
- **Por qué capas:** cada responsabilidad (validar, autorizar, calcular, guardar, mostrar) tiene un lugar definido, lo que facilita las pruebas y el mantenimiento.

```mermaid
flowchart TD
    N[Navegador<br/>Blade + Tailwind + Alpine.js] -->|HTTPS + token CSRF| R[Rutas<br/>routes/web.php]
    R --> M[Middleware<br/>auth · cuenta.vigente · role · throttle · can]
    M --> FR[Form Requests<br/>validación en el servidor]
    FR --> P[Policies y Gates<br/>autorización por rol y registro]
    P --> C[Controladores delgados]
    C --> S[Servicios<br/>lógica de negocio]
    C --> V[Vistas Blade]
    S --> E[Modelos Eloquent<br/>+ trait Auditable]
    E --> DB[(MySQL)]
    E -.->|cada cambio crítico| A[(Tabla auditoría<br/>solo inserción)]
```

## 4. Capas y responsabilidades

| Capa | Ubicación | Responsabilidad | Ejemplos |
|---|---|---|---|
| Presentación | `resources/views`, `resources/css`, `resources/js` | Pantallas con componentes reutilizables (tarjeta, insignia, tabla, campo, alerta, estado vacío). Interfaz en español de Ecuador | `components/`, `plantaciones/show.blade.php` |
| Rutas y middleware | `routes/web.php`, `app/Http/Middleware` | Sesión, vigencia de la cuenta, rol y límite de intentos | `CheckRole`, `CuentaVigente` |
| Validación | `app/Http/Requests` | Reglas de cada formulario en el servidor | `PlantacionRequest`, `AplicacionRequest`, `CosechaRequest`, `RegistroRequest` |
| Autorización | `app/Policies`, `AppServiceProvider` | Quién puede hacer qué sobre cada registro | `PlantacionPolicy`, `UserPolicy`, Gates `exportar`, `recalcular-idc`, `gestionar-catalogos` |
| Controladores | `app/Http/Controllers` | Reciben la petición ya validada y autorizada, delegan y devuelven la vista | `PlantacionController`, `AplicacionController`, `IdcController` |
| Servicios | `app/Services` | Reglas del dominio, independientes de la pantalla | ver sección 5 |
| Dominio y datos | `app/Models`, `database/migrations` | Entidades y relaciones, con nombres en español coherentes con las tablas | `Plantacion`, `Cosecha`, `IdcCalculo` |
| Configuración | `config/traziva.php` | Lo que cambia sin reprogramar: roles, menú por rol, pesos y rangos del IDC, límites de cuentas | fórmula `borrador-0.1` |
| Consola | `app/Console/Commands` | Tareas de administración en el servidor | `traziva:importar`, `traziva:cambiar-coordinador`, `traziva:borrar-prueba` |

## 5. Servicios de negocio

| Servicio | Qué resuelve |
|---|---|
| `Idc\IdcCalculator` | Calcula el IDC: verifica datos mínimos (si faltan, «incompleto» con la lista de lo que falta), calcula rendimiento, calidad, aprovechamiento y constancia, aplica los pesos y guarda el cálculo con sus variables y la versión de la fórmula |
| `Importacion\ExcelCultivosImporter` | Migración inicial desde el Excel de Amanecer. No corrige en silencio: reporta aceptadas, advertencias y rechazadas. Idempotente (no duplica al reimportar) |
| `Plantaciones\CodigoPlantacion` | Regla única del código `SIGLA-NAVE-AAAAMM` (p. ej. `FRU-N06-202509`), usada por el formulario y por el importador |
| `Plantaciones\HistorialPlantacion` | Reúne la auditoría de una plantación y sus registros y la traduce a texto legible |
| `Sanidad\RegistroAplicaciones` | Guarda una aplicación y sus productos con dosis estructurada en una sola transacción |
| `Usuarios\GestionUsuarios` | Reglas de cuentas: nadie se desactiva a sí mismo, siempre existe un coordinador, límite de cuentas activas por rol |
| `Usuarios\RegistroCuentas` | Registro público: docente y estudiante entran de inmediato; coordinador y responsable requieren el código de su rol y que haya cupo |

## 6. Modelo de datos

La **plantación** es la unidad de trazabilidad: un cultivo sembrado en una nave en una fecha. Todo registro operativo cuelga de una plantación.

```mermaid
erDiagram
    CULTIVO ||--o{ PLANTACION : "se siembra en"
    NAVE ||--o{ PLANTACION : "aloja"
    USUARIO ||--o{ PLANTACION : "es responsable de"
    PLANTACION ||--o{ LABOR_CULTURAL : registra
    PLANTACION ||--o{ APLICACION : registra
    APLICACION ||--|{ APLICACION_DETALLE : "productos y dosis"
    INSUMO ||--o{ APLICACION_DETALLE : "se usa en"
    PLANTACION ||--o{ EVENTO_FITOSANITARIO : registra
    EVENTO_FITOSANITARIO |o--o{ APLICACION : "se controla con"
    PLAGA_ENFERMEDAD ||--o{ EVENTO_FITOSANITARIO : causa
    PLANTACION ||--o{ COSECHA : registra
    CATEGORIA_CALIDAD ||--o{ COSECHA : clasifica
    PLANTACION ||--o{ OBSERVACION : "observaciones etiquetadas"
    PLANTACION ||--o{ IDC_CALCULO : "historial del índice"
    IDC_CALCULO ||--|{ IDC_VARIABLE : "valor crudo, normalizado y peso"
    TIPO_LABOR ||--o{ LABOR_CULTURAL : clasifica
    ROL ||--o{ USUARIO : tiene
```

Decisiones del modelo:
- **Estado** (activa, inactiva, finalizada) y **etapa** (crecimiento, floración, cosecha) son campos separados.
- La **cantidad aprovechable** de una cosecha es una columna calculada por la base de datos (cantidad − merma); nunca se escribe a mano. Todo se guarda en **kilogramos**.
- Las **dosis** son estructuradas: cantidad, unidad (g, ml, kg, L) y base (por litros de mezcla o por planta).
- Las **observaciones etiquetadas** usan una lista fija de etiquetas (inicio de nueva cosecha, terminación de cosecha, problemas en la siembra, otra) para que el IDC pueda interpretarlas.
- Los **datos sintéticos de demostración** se marcan con `es_prueba` y nunca se suman a los totales reales.
- Una plantación con registros **no se elimina**: se cambia su estado. Los catálogos se **desactivan** en lugar de borrarse.

## 7. Seguridad

| Medida | Cómo se implementa |
|---|---|
| Contraseñas | Cifradas con bcrypt; mínimo 8 caracteres con mayúsculas, minúsculas, números y símbolos en el registro |
| Ataques de formulario | Token CSRF en todos los formularios; validación siempre en el servidor (Form Requests) |
| Fuerza bruta | Límite de 6 intentos de ingreso por minuto y de 3 registros cada 10 minutos por dirección |
| Control de acceso | Doble control: middleware de rol en los grupos de rutas **y** Policies por registro. Ocultar un botón nunca es la única protección |
| Cuentas | Una cuenta desactivada o con acceso vencido se expulsa en su siguiente petición |
| Registro de roles privilegiados | Coordinador y responsable requieren un código por rol guardado solo en el servidor (`.env`), comparado en tiempo constante, y un límite de cuentas activas (1 y 2) |
| Trazabilidad | Auditoría automática de crear, modificar y eliminar en una tabla de solo inserción; nunca guarda contraseñas |
| Datos sensibles | El archivo `.env` (claves y credenciales) no se sube al repositorio |
| Bots | Campo trampa invisible en el registro |

### Roles

| Acción | Coordinador/a | Responsable | Docente | Estudiante |
|---|:-:|:-:|:-:|:-:|
| Consultar plantaciones, registros, IDC | ✔ | ✔ | ✔ | ✔ |
| Registrar y editar labores, sanidad, cosechas, observaciones | ✔ | ✔ | ✘ | ✘ |
| Crear y editar plantaciones y catálogos | ✔ | ✔ | ✘ | ✘ |
| Descargar CSV | ✔ | ✔ | ✔ | ✔ |
| Usuarios y roles, auditoría | ✔ | ✘ | ✘ | ✘ |

## 8. Índice de Desempeño del Cultivo (IDC)

Cálculo por reglas, **referencial y en borrador** hasta su validación con el tutor y Amanecer. Pesos y rangos están en `config/traziva.php` para ajustarlos sin reprogramar.

```
IDC = rendimiento × 0,40 + aprovechamiento × 0,25 + calidad × 0,20 + constancia × 0,15
```

- **Datos mínimos:** meta por cama y su período, número de camas, al menos una cosecha y la calidad de todas las cosechas. Si falta alguno, el resultado es «incompleto» con la lista de lo que falta.
- **Categorías:** alto ≥ 80, medio ≥ 60, bajo < 60.
- **Cuándo se calcula:** automáticamente al guardar o editar una cosecha, a pedido en el detalle o para todas las plantaciones activas.
- **Trazabilidad del cálculo:** cada cálculo se guarda con sus variables (valor crudo, normalizado y peso) y la versión de la fórmula, de modo que un resultado se puede explicar y reproducir.

## 9. Despliegue

```mermaid
flowchart LR
    U[Usuarios<br/>navegador en computadora o celular] -->|HTTPS| W[Servidor web<br/>PHP 8.2+ · Laravel 12]
    W --> D[(MySQL 8)]
    W --> F[Archivos compilados<br/>CSS y JS de Vite]
    G[GitHub<br/>repositorio privado] -.->|código| W
```

- **Opción institucional (preferida):** servidores de la UDLA, previa aprobación del comité de carrera, solicitud de Amanecer al equipo de proyectos y revisión de Infraestructura y Seguridad de la Información.
- **Respaldo:** Railway (servidor PHP + MySQL administrado), previsto para el Sprint 8, para demostrar el sistema desplegado mientras avanza la aprobación institucional.
- **Requisitos del servidor:** PHP 8.2+ con extensiones `pdo_mysql`, `mbstring`, `zip`, `xml`; MySQL 8; HTTPS; variables de entorno (`.env`) con credenciales de base de datos, clave de la aplicación y códigos de registro.
- **Pasos:** `composer install --no-dev`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan db:seed --force` (roles y catálogos base), configuración de caché (`php artisan config:cache`, `route:cache`, `view:cache`).

## 10. Calidad

- **Pruebas automáticas** (PHPUnit, base SQLite en memoria, no tocan los datos reales): permisos por rol (respuestas 403), validaciones de formularios, reglas de negocio, cálculo del IDC (incompleto y completo), importador (conteos, idempotencia, rechazos), registro de cuentas y auditoría.
- **Proceso:** Scrum adaptado a 2 personas, sprints de 2 semanas, una rama de Git por sprint, Definition of Done documentada en `docs/sprints.md`.
- **Decisiones registradas:** `docs/decisiones.md`. **Pendientes con Amanecer y el tutor:** `docs/pendientes.md`.

## 11. Evolución prevista

| Sprint | Fechas | Contenido |
|---|---|---|
| 7 | 7–18 dic 2026 | Fecha de fin y justificación de cierre anticipado, IDC por ciclo, destino de la cosecha (venta y procesamiento), compostaje, alertas |
| 8 | 21 dic 2026–8 ene 2027 | Despliegue en Railway, dashboard con gráficos, reportes CSV, pantalla de auditoría, escala de calidad con siglas |
| 9 | 11–22 ene 2027 | Validación con Amanecer usando cosechas reales, ajustes del IDC, importación del Excel desde la web |
| 10 | 25 ene–5 feb 2027 | Despliegue final, manual de usuario, video tutorial, documentación de cierre |
