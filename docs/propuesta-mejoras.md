# Plan de mejoras del planner

Última revisión: 21/12/2026. Orden de fases decidido por Inmaculada. Recoge todo lo hablado a partir de las capturas de Holded y ClickUp. **Hechas: fase 1 (0.8.0), fase 2 (0.9.0), fase 3 (0.10.0), fase 4 (0.11.0), fase 5 (0.12.0), fase 6 (0.13.0), fase 7 (0.14.0) y fase 8 (0.15.0).** Lo que hace cada una y las decisiones que he tomado están en el README.

## La idea

- **Contactos y presupuestos**: como Holded.
- **Vista de proyectos**: Holded y ClickUp.
- **Tareas dentro de cada proyecto**: como ClickUp.
- **Lo que no tiene ninguno de los dos y no se toca**: la organización automática del tiempo. Cada tarea tiene horas estimadas, el cronómetro apunta las reales, y el reparto llena los días y se reorganiza solo (Hoy, Calendario, semáforo). Todo lo nuevo se monta encima de esto.

Se copian los **patrones** de Holded y ClickUp (tablas, paneles, pestañas), no su marca ni sus colores.

## Cómo se va a hacer (vale para todas las fases)

- Misma tecnología que ahora: PHP y MySQL sin dependencias externas, para que siga funcionando en el hosting.
- Cada cambio en la base de datos va en una **migración nueva**. Al actualizar, sale el aviso de siempre: «Ajustes › Mantenimiento › Actualizar la base de datos». Los datos que ya tienes se pasan a los campos nuevos solos; lo que no se pueda pasar con seguridad se avisa.
- **Pruebas automáticas** de cada fase en `tests/pruebas.php`, sobre todo del reparto del tiempo, para comprobar que lo que ya funcionaba sigue igual. Las pruebas de GitHub se lanzan en cada subida.
- Cada fase sube la **versión** (0.8.0, 0.9.0…) y **actualiza el README** con lo que hace y con las decisiones que tome yo.
- **Una fase cada vez**: la termino, la subo, la revisas y, con tu visto bueno, paso a la siguiente.

---

## Fase 1 · Aspecto general: menú, tablas y panel lateral

- **Menú agrupado**:
  - Hoy
  - Contactos
  - Ventas (Presupuestos, Propuestas)
  - Proyectos (con el **árbol de tipos de proyecto y sus proyectos activos**, como las carpetas de ClickUp, y su número de tareas pendientes)
  - Calendario, Kanban y Gantt
  - Configuración (Servicios, Tipos de tarea, Perfil, Ajustes)
- **Tablas** iguales en todas las listas: columnas, orden al pulsar la cabecera, pestañas, buscador, filtros y paginación.
- **Panel lateral** al pulsar una fila, sin salir de la lista.
- Botón principal «Nuevo…» arriba a la derecha en cada pantalla.

**Cómo:** se hacen piezas reutilizables (tabla, panel, pestañas) en las vistas, el CSS y el JavaScript que ya existen, y luego se aplican a cada lista.

---

## Fase 2 · Contactos (hoy «Clientes»)

- **Tipo**: Cliente o Proveedor, con etiqueta de color. **Empresa o Persona**, para las pestañas *Todos / Empresas / Personas*.
- **Datos del propio contacto**: email, teléfono y móvil (las personas de contacto siguen como ahora).
- **Dirección desglosada**: calle, población, código postal, provincia y país.
- **Etiquetas**.
- **Lista en tabla**: avatar con iniciales, alta, nombre, NIF, email, teléfono, población, provincia, etiquetas y tipo.
- **Panel lateral**:
  - Accesos directos: Email, Llamar, WhatsApp, Web y Mapa.
  - Dirección y personas de contacto.
  - «Crear nuevo»: Nota, Presupuesto, Propuesta, Proyecto y Llamada.
  - Mini-resumen.
- **Ficha con pestañas**: Resumen · Proyectos · Presupuestos · Notas · Archivos.
  - En el Resumen: importes de presupuestos aceptados, presupuestos pendientes, próximas entregas y **horas trabajadas para ese cliente**.
- **Importar contactos desde CSV** (la exportación de Holded):
  1. Subes el archivo.
  2. Ves sus columnas.
  3. Eliges a qué campo va cada una.
  4. Revisas los posibles duplicados (por NIF).
  5. Confirmas la importación.

**Cómo:**
- Una migración añade los campos nuevos y pasa la dirección actual a «calle». Las direcciones que ya tienes habrá que repartirlas en sus campos nuevos a mano.
- El importador lee CSV.

**Pendiente:**
- Un archivo de ejemplo exportado de Holded, para conocer sus columnas.
- Comprobar si Holded exporta en CSV o en Excel. Si es Excel, lo guardas como CSV.
- «Ventas», «cobrado» y «pendiente de cobro» como en Holded necesitan facturas y pagos, que el planner no tiene. Hasta entonces, el resumen usa los presupuestos aceptados.

---

## Fase 3 · Servicios como catálogo y presupuestos como Holded

### Servicios: una sola lista para vender y para planificar
- Las plantillas actuales (servicio con sus tareas y horas, agrupado por tipo de proyecto) siguen igual.
- Ganan:
  - **Código** para el @ (`logo`, `web`, `cartel`…).
  - **Descripción comercial**, la que sale en el presupuesto.
  - **Precio fijo**, que se cambia a mano en cada presupuesto.
  - **Unidad** y **etiquetas**.
- Puede haber **servicios sin tareas**, solo para vender (alquiler de estudio, hora de estudio).
- **Lista en tabla** con panel lateral, como la de Holded.

### Presupuestos
- **Concepto libre**. Al escribir **@** sale el catálogo con código, nombre y precio; al elegir uno se rellena la línea.
- **Líneas en tabla compacta**:
  - Columnas: concepto, descripción, cantidad, unidades, precio, **% de descuento por línea** y total.
  - Se reordenan arrastrando.
  - La calculadora personas × horas × €/h sigue disponible en cada línea.
- **IVA**: se mantiene «I.V.A. no incluido». No se calcula.
- **Fecha de vencimiento** a la vista, calculada con la validez y editable.
- **Texto al inicio** y **mensaje al final**, cada uno con su casilla. El mensaje final sustituye a las observaciones actuales.
- **Bloque Categorización**:
  - Tipo de proyecto principal y etiquetas.
  - **Nota interna** (no sale en el PDF).
  - **Asignar a un proyecto existente**.
- **Lista en tabla**: fecha, número, vencimiento, cliente, descripción, estado, proyecto y total, con filtros.
- **Al aceptar** (como ahora, con estos añadidos):
  - Las líneas con servicio crean sus tareas y horas.
  - Los servicios sin tareas no crean ninguna.
  - Las líneas libres preguntan si se crea una tarea con sus horas o si se añaden tareas de la biblioteca.

**Cómo:**
- Migración con los campos nuevos de servicios y de líneas.
- Los presupuestos que ya existen se pasan al formato nuevo sin cambiar sus importes.
- El PDF A4 se adapta a la tabla nueva.

---

## Fase 4 · Proyectos

- **Crear proyecto** con la ventana «Empieza eligiendo…»:
  - Tus tipos de proyecto en iconos grandes de color, más **Proyecto en blanco**.
  - Una ficha previa con los servicios, las tareas y las horas que trae cada tipo.
  - Después sigue el flujo actual: servicios y qué incluye cada uno.
  - Un proyecto puede usar varios servicios a la vez (por ejemplo, «Mochilas» con Logotipo y Web de 5 páginas), como ya pasa hoy.
- **Proyecto en blanco**: se crea vacío y se le añaden tareas de la **biblioteca** (todas las tareas de todas las plantillas, con su tiempo y su checklist) o tareas nuevas con su tiempo.
- **Ficha del proyecto con pestañas**:
  - **Lista**: tareas agrupadas en bloques de color por servicio o por estado, con «Añadir tarea» en cada bloque (como ClickUp).
  - **Tablero**: kanban del proyecto.
  - **Resumen**:
    - Tareas por hacer, en curso y hechas.
    - **Horas estimadas frente a reales** por servicio y por tipo de tarea.
    - Horas del mes.
    - Pausas activas.
  - **Archivos** (con carpetas y subida arrastrando).
  - **Notas**.
  - **Configuración**.
- **Vista general por tipo de proyecto** (como el Overview de ClickUp): proyectos con **barra de progreso por horas**, inicio y entrega (en rojo si va tarde).

---

## Fase 5 · Tareas como ClickUp

- **Ficha en rejilla**:
  - Estado, fechas inicio → límite, prioridad y etiquetas.
  - **Duración estimada**, **cronómetro** y **tiempo restante** (estimado menos trabajado).
- **Checklists**: lo que hoy son «subtareas» (casillas sin tiempo). Una tarea puede tener varios, con título y barra de progreso.
- **Subtareas de verdad**:
  - Tareas hijas con su estado, su tiempo y su cronómetro.
  - El tiempo de la madre es la suma de las hijas.
  - El reparto coloca las hijas, no la madre, para no contar el tiempo dos veces.
- **Comentarios** con fecha y hora en cada tarea y en el proyecto.

**Cómo:** una migración convierte las subtareas actuales en elementos de checklist sin perder nada. Las pruebas del reparto comprueban que no se cuenta tiempo doble.

---

## Fase 6 · Configuración del proyecto

- **Estados de tarea por bloques** (Por hacer / En progreso / Finalizado), con estados propios y su color dentro de cada bloque.
  - El reparto y el cronómetro siguen funcionando por bloque.
- **Facturación y costes**:
  - **Ingreso**: lo vendido (importes de los servicios).
  - **Coste**: horas reales × coste por hora.
  - **Rentabilidad**: ingreso menos coste.
  - Presupuesto de horas frente a horas reales.
- Los **tipos de tarea** se quedan globales, como ahora (Trabajo, Llamada, Fecha fija, Administrativa…).

---

## Fase 7 · Pausas por espera del cliente

**Aviso:** hasta esta fase sigue el fallo actual: los proyectos en *Revisión de cliente* ocupan días en el reparto.

**Qué cambia:**
- **Pausar un servicio del proyecto** (Web, Foto, Diseño…): se paran todas sus tareas y los demás servicios siguen.
- **Pausar el proyecto entero**.
- Cada pausa lleva un **motivo** (revisión, aprobación, material, presupuesto…) y su fecha de inicio.
- **Revisión de cliente** saca el proyecto del reparto y para su semáforo.
- **Fecha de entrega fija** (casilla nueva en el proyecto):
  - Con la fecha fija, el semáforo sigue contando aunque el proyecto esté en pausa.
  - La app nunca mueve una fecha fija.
- **Esperando pago** no cambia el reparto.
- **Hoy** gana el apartado **«En pausa»**: qué está parado, por qué y desde hace cuántos días.
- **Al quitar la pausa** vuelve al reparto según su urgencia. Lo más urgente y lo que tiene fecha fija va primero; lo que vuelve pasa detrás si no cabe. Un aviso dice cuántas horas vuelven al plan.

**Cómo:**
- La pausa se guarda en el servicio del proyecto y en el propio proyecto.
- El reparto (`app/planificador.php`) deja fuera lo pausado.
- El semáforo tiene en cuenta la fecha fija.
- El cronómetro se para si la tarea en curso queda en pausa.

---

## Fase 8 · Formularios (Adobe)

- **Biblioteca de formularios** en Configuración: nombre, descripción y enlace.
- En cada proyecto, pestaña **Formularios**:
  - «Añadir formulario al proyecto».
  - Copiar el enlace para enviarlo al cliente.
  - Guardar la respuesta en Archivos.

**Hecha en 0.15.0**, para cualquier formulario con enlace. **Sigue pendiente:**
- Que me enseñes cómo son los formularios de Adobe, para ajustar lo que haga falta.
- Que las respuestas entren solas en el planner: depende de lo que permita Adobe (API y cuenta de desarrollador). Hoy se suben a mano.

---

## Fase 9 · Personal

1. **Personas sin usuario** (sin acceso a la app):
   - Se les asignan servicios o tareas.
   - Se apunta su tiempo real.
   - Se ve el tiempo por apartado, por proyecto y por persona, y su coste por hora para la rentabilidad.
2. **Más adelante, usuarios con acceso**: cada uno con su horario, su cronómetro, su reparto automático y su Hoy («Mis tareas»), y una vista de **Carga de trabajo**.

**Pendiente:** decidir si las personas sin usuario también tienen su propio reparto en el calendario o solo se les apunta el tiempo. Hoy el reparto es de una sola persona.

---

## Para más adelante (sin fase todavía)

- **Fases de trabajo** dentro de los servicios (Justificación, Desarrollo, Pruebas y publicación…), para las subvenciones.
- **Dependencias entre tareas**.
- **Facturas, pagos y gastos** (era la fase 7 del README). Con ellos, el resumen económico completo del contacto.
- **Importar el catálogo de servicios desde CSV**.

## Decisiones ya tomadas

| Tema | Decisión |
|---|---|
| IVA | «I.V.A. no incluido», sin calcular |
| Tipos de contacto | Cliente y Proveedor |
| Precio del catálogo | Fijo por servicio, editable en cada presupuesto |
| Servicios sin tareas | Sí, solo para vender |
| Pausas | Por servicio o por proyecto entero, nunca por tarea suelta |
| Revisión de cliente | Fuera del reparto y semáforo parado, salvo con fecha de entrega fija |
| Esperando pago | No cambia el reparto |
| Fecha de entrega al volver de la pausa | La ajusta la app; si es fija no se mueve |
| Bloques de ClickUp | Son fases de trabajo; para más adelante |
| Personal | Aparcado; primero personas sin usuario |

## Lo que no he podido comprobar

- No he arrancado la app para verla en pantalla. El plan sale del código, la base de datos y el README.
- No he visto ni probado los formularios de Adobe ni un archivo exportado de Holded.
