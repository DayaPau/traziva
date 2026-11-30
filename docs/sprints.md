# Traziva — Registro de sprints

Scrum adaptado a un equipo de 2 personas (Dayana Vallejos y Vanessa Torres) con Amanecer Biocentro Académico como cliente/auspiciante.
Sprints de 2 semanas; una rama por sprint (`sprint-N`) que se fusiona a `main` al cerrar.
Fuente de verdad del producto: [`PROMPT_BASE.md`](PROMPT_BASE.md). Decisiones: [`decisiones.md`](decisiones.md). Pendientes con Amanecer: [`pendientes.md`](pendientes.md).

## Definition of Done (aplica a toda historia)
Funciona en el navegador con el rol correcto · validaciones en servidor (Form Requests) · permisos con middleware **y** Policy ·
acciones críticas auditadas · `php artisan test` en verde · `npm run build` sin errores · sin consultas N+1 ·
interfaz en español y acorde a la referencia visual · documentada en este archivo.

## Calendario (línea base reprogramada)

| Sprint | Fechas | Objetivo | Fase de `PROMPT_BASE` | Estado |
|---|---|---|---|---|
| 0 | 31 ago – 11 sep | Levantar y definir | — | Cumplido |
| 1 | 14 – 25 sep | Base funcional (dominio anterior) | 1 y parte de 2 | Parcial; se rehízo en Sprint 5 |
| 2 | 28 sep – 9 oct | Seguimiento operativo | 2 y 3 | Reprogramado → Sprint 6 |
| 3 | 12 – 23 oct | Cosecha e historial | 4 | Reprogramado → Sprint 6 |
| 4 | 26 oct – 6 nov | Análisis referencial | 5 y 6 | Reprogramado → Sprint 7 |
| 5 | 9 – 20 nov | Base reconstruida | 1 y 2 | Cumplido |
| **6** | **23 nov – 4 dic** | **Registro de campo completo** | **3** | **En curso** |
| 7 | 7 – 18 dic | Cosecha completa e IDC por ciclo | 4 y 5 + acta 26-nov | Planificado |
| 8 | 21 dic – 8 ene | Análisis y despliegue de respaldo (Railway) | 5 y 6 | Planificado |
| 9 | 11 – 22 ene | Validación con Amanecer y calidad | 7 | Planificado |
| 10 | 25 ene – 5 feb | Cierre y despliegue final | — | Planificado |

**Replanificación del 30/11/2026** a partir del [acta de la reunión con Amanecer del 26/11/2026](#acta-26-nov). Defensa final: febrero–marzo de 2027.

<a id="acta-26-nov"></a>
### Cambios pedidos por Amanecer (acta del 26/11/2026) y dónde quedan

| # | Cambio | Sprint | Depende de Amanecer |
|---|---|---|---|
| 1 | Fertilizaciones y *drench* como eventos fitosanitarios → sección **Sanidad** (aplicaciones + eventos); los datos ya estaban separados de las labores | 6 | No |
| 2 | Cosecha en una sola unidad: se escribe en g, kg o lb y se guarda en kg | 6 | No |
| 3 | Fecha estimada de fin de producción + justificación de cierre anticipado, reflejado en el IDC | 7 | Sí: duración por cultivo |
| 4 | Observaciones con etiquetas (terminación de cosecha, inicio de nueva cosecha, problemas en la siembra) que alimentan el IDC | 6 (registro) · 7 (IDC) | No |
| 5 | Destino de la cosecha: kg a venta y kg a procesamiento (venta + procesamiento ≤ aprovechable). Solo cantidades: sin precios, clientes ni facturación | 7 | Sí: registro de producción interna |
| 6 | Sección **Compostaje** alimentada automáticamente con la merma (sin volver a digitar) | 7 | No |
| 7 | Escala de calidad con siglas (A, B, C…) | 8 | Sí: definición de la escala |
| 8 | Retirar los datos de prueba antes de producción (`traziva:borrar-prueba`) | 10 | No |
| 9 | Despliegue de respaldo en Railway | 8 | No |

**Fuera del alcance (acta):** inventario de producto (descartado por Amanecer), ventas/facturación/pagos, **clima referencial** (retirado por el equipo el 30/11/2026). **Ganadería:** trabajo futuro salvo que el tutor decida otra cosa (Sprint 9).

---

## Primer avance ante el jurado (14 nov 2026) — rama `avance-nov14`

**Objetivo:** un recorrido de punta a punta que funcione sin errores y se pueda demostrar en vivo. Se adelantaron del Sprint 6 las labores y las cosechas (solo lo necesario para el guion).

| # | Entregable | Estado |
|---|---|---|
| 1 | Layout con barra lateral, cabecera y menú por rol | Hecho (Sprint 5) |
| 2 | Login seguro | Hecho (Sprint 5) — se mantiene el registro con aprobación (D-02, confirmado) |
| 3 | Permisos con middleware y Policies, 403 probados | Hecho |
| 4 | Plantaciones: crear, editar, listar, buscar, detalle con pestañas | Hecho (Sprint 5) |
| 5 | Cambio de estado/etapa auditado; no se borra con registros | Hecho (Sprint 5) |
| 6 | Labores culturales: registrar, editar, listado con filtros | Hecho — solo coordinador/a y responsable (D-14) |
| 7 | Cosechas: crear y editar, aprovechable en vivo, acumulados, IDC recalculado | Hecho |
| 8 | IDC visible: puntaje, categoría, variables, faltantes, versión, recalcular | Hecho |
| 9 | Datos reales (11/57/79 verificado) y `DatosPruebaSeeder` (alto 91,3 · medio 68,9 · incompleto) | Hecho |
| 10 | Pruebas y documentación | Hecho — 64 pruebas en verde |

**Fuera de este avance:** aplicaciones con varios productos, eventos fitosanitarios, clima, alertas, calendario, gráficos del dashboard, importación web, CSV nuevos, pantalla de auditoría.

### Guion de demostración (verificado en el navegador el 09/11/2026)
Preparación: `php artisan db:seed --class=DatosPruebaSeeder` (el mismo día de la presentación, porque el IDC evalúa hasta «hoy»).

1. `coordinador@traziva.test` → Dashboard: totales reales (11 plantaciones, 57 labores, 79 aplicaciones) y aviso de 3 plantaciones de prueba.
2. **Cultivos** → listado con las 11 plantaciones de Amanecer (IDC «Incompleto»: aún no hay cosechas reales).
3. **Registrar nueva plantación** → cultivo, nave, fecha, camas, meta kg/cama y período → el código se genera solo → Registrar.
4. En el detalle: pestaña **Labores** → registrar una; pestaña **Cosechas** → registrar una con calidad (probar merma > cantidad para mostrar la validación).
5. Pestaña **IDC** → puntaje y variables; **Recalcular IDC**.
6. Cerrar sesión → `estudiante@traziva.test`: menú reducido, sin formularios; abrir `/usuarios` → 403.
7. Volver como coordinador → Cultivos → filtro «Solo datos de prueba»: TEST-01 (91, alto), TEST-02 (69, medio), TEST-03 (Incompleto, explica qué falta).

### Decisiones
D-14 (labores y cosechas) y D-15 (datos de demostración) en [`decisiones.md`](decisiones.md).

### Riesgos para la presentación
- **IDC con pocos datos:** con una sola cosecha reciente el IDC puede salir «alto» (ver `pendientes.md`). Si el jurado pregunta: es un borrador por validar; mostrar el caso TEST-02 y explicar las variables.
- Si se presenta otro día distinto al de la siembra de datos de prueba, volver a ejecutar `DatosPruebaSeeder` (los puntajes dependen de la fecha).
- Si la red de la sala bloquea Google Fonts, la interfaz usa tipografías del sistema (funciona igual).
- La plantación creada en vivo queda en la base real: después de la demo se puede eliminar si no tiene registros, o cambiar su estado.

## Sprint 5 — Base reconstruida (9 – 20 nov 2026)

**Objetivo:** que la granja pueda administrar usuarios, catálogos y plantaciones desde la interfaz, con permisos por rol, sobre el nuevo modelo de datos (plantación = cultivo + nave + siembra).

**Rama:** `sprint-5`. Nota: las fases 1 y 2 se programaron el 08/11/2026, antes de adoptar la regla de una rama por sprint; esos commits se movieron a `sprint-5` y `main` volvió al estado inicial, para que `main` solo contenga sprints cerrados.

### Historias

| ID | Historia | Esfuerzo | Estado |
|---|---|---|---|
| S5-01 | Layout con barra lateral, cabecera y menú por rol | M | Hecha |
| S5-02 | Login claro y seguro | S | Hecha |
| S5-03 | Cada rol ve solo lo que le corresponde | M | Hecha |
| S5-04 | Administrar usuarios y roles | M | Hecha |
| S5-05 | Administrar catálogos | M | Hecha |
| S5-06 | Registrar plantación desde la interfaz | L | Hecha |
| S5-07 | Ver y buscar plantaciones | M | Hecha |
| S5-08 | Detalle de plantación con pestañas | M | Hecha |
| S5-09 | Cambiar estado sin perder historial | S | Hecha |
| S5-10 | Pruebas y documentación del sprint | M | Hecha |

### Criterios ajustados en el Sprint Planning (09/11/2026)
- **S5-02:** el criterio «sin registro público» se reemplaza por **registro con aprobación** (D-02): cualquiera solicita acceso eligiendo rol, pero la cuenta queda *pendiente* y no entra hasta que el/la coordinador/a la aprueba.
- **Roles:** docente y estudiante **solo consultan** (D-03). Pendiente de validar con Amanecer (difiere del prompt base); impacta el Sprint 6.

### Decisiones del sprint
D-01 a D-13 en [`decisiones.md`](decisiones.md).

### Cómo probar cada historia (contraseña: `TRAZIVA_SEED_PASSWORD` del `.env`)
| ID | Usuario | Ruta | Qué debe verse |
|---|---|---|---|
| S5-01 | coordinador | `/dashboard` | Barra lateral verde con 9 ítems, insignia de rol en la cabecera; en celular, menú ☰ |
| S5-02 | (sin sesión) | `/login`, `/registro` | Errores claros; 7.º intento en 1 min bloqueado; solicitud queda «pendiente» y no entra |
| S5-03 | estudiante | `/usuarios`, `/plantaciones/crear` | Página 403 «Acceso no autorizado»; menú sin Catálogos/Usuarios/Auditoría |
| S5-04 | coordinador | `/usuarios` | Registrar, Editar (rol, estado, vigencia), Restablecer contraseña; aprobar pendientes |
| S5-05 | responsable | `/catalogos/cultivos` | Pestañas de 6 catálogos; crear/editar/desactivar; aviso «Provisional» en calidades |
| S5-06 | responsable | `/plantaciones/crear` | Código sugerido al elegir cultivo/nave/fecha; errores si fechas incoherentes o duplicado |
| S5-07 | docente | `/plantaciones` | Buscador, filtros, insignias estado/etapa, IDC «Incompleto»; sin botones de edición |
| S5-08 | cualquiera | `/plantaciones/{id}` | 7 pestañas; vacías con mensaje claro; aplicaciones con dosis completa |
| S5-09 | responsable | `/plantaciones` → «Estado ▾» | Cambia estado y etapa; aparece en pestaña Historial; «Eliminar» solo sin registros |
| S5-10 | — | consola | `php artisan test` → 49 pruebas en verde; `npm run build` sin errores |

### Resultados al cierre (09/11/2026)
- `php artisan test`: **49 pruebas, 275 verificaciones, todas en verde** (AccesoYPermisos 13, CatalogosYPlantaciones 18, Usuarios 10, Traziva 8).
- `npm run build`: sin errores. Migraciones: 7 aplicadas en MySQL.
- Verificación en navegador (coordinador y estudiante, escritorio y 375 px): layout, usuarios, listado, detalle con pestañas, menú de estado/etapa, 403.

### Deuda técnica
- `CosechaController` valida en línea (sin Form Request) y `PlantacionController::exportar` arma el CSV en el controlador → se rehacen en Sprint 6 (cosechas) y Sprint 7 (CSV).
- El formulario de catálogos consulta las opciones de relación desde la vista (`catalogos/form`): mover al controlador.
- Los campos de fecha usan el selector nativo del navegador: en un navegador en inglés se ven como `mm/dd/yyyy` (los datos guardados y mostrados sí son `dd/mm/aaaa`).
- Cambiar de pestaña con un enlace `#pestaña` en la misma página no la activa (solo al cargar).
- Tipografías desde Google Fonts: si la red de la UDLA lo bloquea se usan las del sistema.

### Riesgos
- Amanecer aún no valida categorías de calidad ni metas por cama: el IDC seguirá «incompleto» en datos reales.
- Diferencia de permisos de docente/estudiante con el prompt base (D-03) podría cambiar el Sprint 6.
- Las cuentas demo `@traziva.test` deben desactivarse antes del piloto (Sprint 10).
- El repositorio aún no tiene copia remota (GitHub): riesgo de pérdida.

### Retrospectiva
- **Funcionó:** definir el catálogo una sola vez y reutilizar componentes Blade aceleró el sprint; las pruebas por rol detectaron errores antes del navegador.
- **No funcionó:** se programó en `main` antes de fijar la regla de ramas; la verificación visual llegó tarde por no tener contraseñas demo comunes.
- **Mejorar:** verificar en navegador al terminar cada historia (ya hay contraseña común); subir el repositorio a GitHub; validar con Amanecer las decisiones D-02/D-03 antes de planificar.
- **Mejorar:** editar archivos con el editor y no con `sed` cuando hay barras invertidas (causó retrabajo en modelos y vistas).
- **Hallazgo:** la auditoría podía guardar el hash de contraseñas al auditar usuarios; se corrigió antes de habilitarla.

---

## Sprint 6 — Registro de campo completo (23 nov – 4 dic) · EN CURSO — rama `sprint-6`

**Objetivo:** registrar desde la interfaz todo el seguimiento de una plantación (labores, sanidad, cosechas y observaciones) para dejar de usar el libro de campo.

| ID | Historia | Esfuerzo | Estado |
|---|---|---|---|
| S6-01 | Registrar labores culturales | M | Hecha (avance 14-nov) |
| S6-02 | Registrar eventos fitosanitarios (plaga/enfermedad, fecha, nivel bajo/medio/alto) | S | Hecha |
| S6-03 | Aplicaciones con varios productos y dosis estructurada, ligables a un evento; sección **Sanidad** (acta #1) | L | Hecha |
| S6-04 | Pantalla «Labores culturales» con filtros y edición auditada | M | Hecha (avance 14-nov) |
| S6-05 | Cosechas con Form Request, aprovechable, acumulados e IDC recalculado | M | Hecha (avance 14-nov) |
| S6-06 | Pantalla «Cosecha y postcosecha» | M | Hecha |
| S6-07 | Cosecha en g, kg o lb guardada en kg (acta #2) | S | Hecha |
| S6-08 | Observaciones con etiquetas por plantación (acta #4, registro) | M | Hecha |
| S6-09 | Documento de arquitectura para el comité de carrera ([`arquitectura.md`](arquitectura.md)) | S | Hecha |
| S6-10 | Registro normal con código por rol y límite de cuentas (D-16) | M | Hecha |
| S6-11 | Sección «Índice de Desempeño» (adelantada) | M | Hecha |
| S6-12 | Pruebas y documentación del sprint | M | En curso |

Pasan al Sprint 7: alertas y calendario. Retirado del alcance: clima referencial.

**Dependencias / preguntas:**
1. ~~Confirmar D-03~~ → confirmado: docente y estudiante solo consultan.
2. Umbral provisional de «merma alta» (propuesta: > 15 % de lo cosechado) y de «retraso» (propuesta: > 14 días después del inicio estimado sin cosecha). Se marcarán como provisionales en `config/traziva.php` (Sprint 7).

**Cómo probar S6-11:** cualquier usuario → menú **Índice de Desempeño** (`/idc`). Debe verse el aviso «referencial · fórmula en borrador», 4 tarjetas (alto/medio/bajo/incompleto; clic = filtrar), la tabla ordenada por puntaje con barras por variable y los datos faltantes, y al final «¿Cómo se calcula el IDC?». Docente y estudiante no ven «Recalcular todos» (403 si lo fuerzan).


---

## Sprint 7 — Cosecha completa e IDC por ciclo (7 – 18 dic) · PLANIFICADO

| ID | Historia | Esfuerzo | Acta |
|---|---|---|---|
| S7-01 | Fecha estimada de fin de producción sugerida por la vida productiva; al finalizar antes de lo previsto se exige motivo (plaga, sequía, falta de demanda, otro) y comentario | M | #3 |
| S7-02 | IDC por ciclo: las observaciones «inicio de nueva cosecha» y «terminación de cosecha» delimitan el período evaluado; el cierre anticipado justificado se muestra junto al IDC; período mínimo de evaluación (validar con el tutor) | M | #3, #4 |
| S7-03 | Destino de la cosecha: kg a venta y kg a procesamiento interno, editables después; venta + procesamiento ≤ aprovechable | M | #5 |
| S7-04 | Sección «Compostaje»: se llena sola con la merma de cada cosecha; totales por mes y plantación | S | #6 |
| S7-05 | Alertas visibles: merma alta, retraso de cosecha, evento fitosanitario alto, registros incompletos | M | — |
| S7-06 | Calendario mensual de actividades por plantación | M (opcional) | — |
| S7-07 | Pruebas y documentación | M | — |

## Sprint 8 — Análisis y despliegue de respaldo (21 dic – 8 ene) · PLANIFICADO

| ID | Historia | Esfuerzo | Acta |
|---|---|---|---|
| S8-01 | Despliegue de respaldo en Railway (al inicio del sprint, para que el comité y Amanecer tengan una URL) | M | #9 |
| S8-02 | Dashboard con los 4 gráficos de la referencia (Chart.js) | M | — |
| S8-03 | Reportes CSV: plantaciones, labores, aplicaciones (una fila por producto), cosechas con destino, compostaje e IDC | M | — |
| S8-04 | Pantalla de auditoría (solo coordinador/a) | S | — |
| S8-05 | Escala de calidad con siglas y descripción (cuando Amanecer la defina) | S | #7 |

## Sprint 9 — Validación con Amanecer y calidad (11 – 22 ene) · PLANIFICADO

| ID | Historia | Esfuerzo |
|---|---|---|
| S9-01 | Prueba de usabilidad: Amanecer registra sus cosechas reales de los lunes en el sistema desplegado | M |
| S9-02 | Ajustes del IDC validados con el tutor; corrección de defectos | M |
| S9-03 | Importación del Excel desde la web con simulación previa | M |
| S9-04 | Decisión sobre el módulo de ganadería con el tutor (por defecto: trabajo futuro) | — |

## Sprint 10 — Cierre y despliegue final (25 ene – 5 feb) · PLANIFICADO

| ID | Historia |
|---|---|
| S10-01 | Retirar datos de prueba (acta #8) y dejar a la coordinadora real con `traziva:cambiar-coordinador` |
| S10-02 | Despliegue final (infraestructura UDLA si se aprueba; si no, Railway) |
| S10-03 | Manual de usuario, video tutorial, carta de auspiciante y documentación final |

## Gestión institucional (en paralelo, equipo)
1. Pedir a Eddy Armas fecha para la revisión del comité de carrera (**ruta crítica**: de ella dependen la solicitud de Amanecer y el despliegue en la UDLA).
2. Confirmar con él a quién dirige Amanecer la solicitud de despliegue.
3. Seguimiento de los envíos de Amanecer (ver `pendientes.md`).
4. Informar a Amanecer del avance de las aprobaciones.
