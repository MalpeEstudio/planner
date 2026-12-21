# Propuesta de mejoras: usabilidad tipo Holded sin perder la organización del tiempo

Revisión del planner (versión 0.7.6) frente a las capturas de Holded. **Es una propuesta: no hay nada programado todavía.**

Regla que manda en todo: **la base es el tiempo**. Cada tarea tiene horas estimadas, el cronómetro apunta las reales y el reparto automático llena los días. Todo lo nuevo tiene que alimentar o respetar eso. Lo que de Holded no encaje con esa regla se adapta o no se hace.

Leyenda: ✅ ya existe · 🟡 existe pero hay que cambiarlo · ➕ no existe

---

## 1. Navegación y aspecto general

| Holded | Planner hoy | Propuesta |
|---|---|---|
| Menú lateral agrupado (Contactos, Ventas, Proyectos › Mis tareas, Registros horarios, Carga de trabajo…) | 🟡 Menú plano de 11 entradas | Agrupar: **Hoy** · **Contactos** · **Ventas** (Presupuestos, Propuestas) · **Proyectos** (Proyectos, Mis tareas/Kanban, Calendario, Gantt, Registros de tiempo) · **Configuración** (Servicios, Tipos de tarea, Perfil, Ajustes) |
| Listas en tabla: columnas, orden, pestañas, filtro, buscador, paginación | 🟡 Listas sencillas | Un mismo componente de **tabla** para contactos, presupuestos y proyectos: columnas, orden al pulsar la cabecera, pestañas, buscador, filtros y paginación |
| Panel lateral al pulsar una fila | ➕ | **Panel lateral rápido** (sin salir de la lista) en contactos y, después, en presupuestos y proyectos |
| Botón principal arriba a la derecha («Nuevo …») | 🟡 | Igual en todas las pantallas |

Se copian los **patrones** (tabla, panel lateral, pestañas), no la marca ni los colores de Holded: el planner mantiene su identidad.

---

## 2. Contactos (hoy «Clientes»)

**Ya existe:** nombre comercial, razón social, NIF, dirección (un solo campo), web, personas de contacto (cargo, teléfono, correo), redes, notas fechadas, documentos, proyectos y presupuestos/propuestas del cliente, archivar y cliente recurrente.

**Cambios:**
- ➕ **Tipo de contacto** con etiqueta de color: Cliente, Proveedor, Colaborador (editable), y **Empresa / Persona** para las pestañas *Todos / Empresas / Personas*.
- ➕ Email, teléfono y móvil **del propio contacto** (además de las personas de contacto).
- 🟡 **Dirección desglosada**: calle, población, código postal, provincia y país. Hay que pasar la dirección actual (un campo) a los nuevos, así que alguna habrá que revisarla a mano.
- ➕ **Etiquetas** libres.
- 🟡 **Lista en tabla**: avatar con iniciales, alta, nombre, NIF, email, teléfono, población, provincia, etiquetas y tipo.
- ➕ **Panel lateral** con:
  - Accesos directos: Email, Llamar, WhatsApp, Web y Mapa.
  - Dirección.
  - «Crear nuevo»: Nota, Presupuesto, Propuesta, Proyecto y Llamada.
  - Personas de contacto.
  - Mini-resumen económico.
- 🟡 **Ficha completa con pestañas**: *Resumen · Proyectos · Presupuestos · Notas · Archivos*.
  - Resumen, a la izquierda: los datos fijos.
  - Resumen, a la derecha: próximas tareas o entregas de sus proyectos, importes del año en gráfica y presupuestos pendientes.
  - **Con tiempo**: horas trabajadas para ese cliente en el año, el dato que Holded no tiene y que el planner ya registra.

**Aviso:** Holded calcula ventas, cobros y pendiente de cobro a partir de **facturas y pagos**, y el planner no tiene ninguna de las dos cosas (es la fase 7, sin hacer). Hasta entonces el resumen solo puede usar los **presupuestos aceptados** y los importes de los proyectos. «Pendiente de cobro» no se puede calcular de forma fiable sin pagos.

---

## 3. Presupuestos

**Ya existe:**
- Numeración P26-001, cliente, información extra (concepto, fecha y lugar).
- Líneas por servicio con título, notas, calculadora personas × horas × €/h y cantidad.
- Descuento en % y en importe, observaciones, forma de pago (40/60, mensual, fraccionado), validez, cuenta bancaria y plantilla.
- Estados, PDF A4, y al aceptar se crea el proyecto con sus servicios y tareas.

**Diferencias importantes con Holded:**

| Holded | Planner hoy | Propuesta |
|---|---|---|
| Concepto **libre**, y con **@** se busca en el catálogo | 🟡 Hay que elegir un servicio del desplegable sí o sí | Concepto libre; al escribir **@** sale el catálogo de servicios (nombre y precio orientativo). Al elegir uno, la línea queda enlazada al servicio |
| Líneas en **tabla**: concepto, descripción, cantidad, unidades, precio, dto. %, impuestos, total; se arrastran para ordenar | 🟡 Cada línea es una tarjeta grande con botones subir/bajar | Tabla compacta como la de Holded. La calculadora personas × horas × €/h se mantiene como opción de la línea |
| Unidades por línea | ➕ | Unidades: h, ud., página, foto, minuto… |
| Dto. % por línea | 🟡 Solo general | Dto. % por línea, sin quitar el general |
| IVA por línea y total con IVA | 🟡 Nunca se calcula IVA («I.V.A. no incluido», decisión del brief) | **Decisión tuya** (ver preguntas) |
| Vencimiento | 🟡 Validez en días | Mostrar la fecha de vencimiento calculada, que se puede cambiar |
| «Añadir texto en el documento» (inicio) y «Mensaje al final» | 🟡 Hay observaciones (final) | ➕ Texto al inicio y 🟡 texto al final, cada uno con su casilla |
| Categorización aparte: cuenta, etiquetas, nota interna, asignar a proyecto | 🟡 El proyecto solo se enlaza al aceptar | ➕ Bloque **Categorización**: tipo de proyecto principal (Gráfico, Web, Foto, Vídeo), etiquetas, **nota interna** (no sale en el PDF) y **asignar a un proyecto existente** |
| Lista en tabla con filtros por fecha y estado | 🟡 | Tabla: fecha, número, vencimiento, cliente, descripción, estado, proyecto y total |

**Cómo se mantiene la base del tiempo con conceptos libres:**
- **Línea con @servicio**: al aceptar, crea sus tareas de plantilla con sus horas, como ahora.
- **Línea libre**: al aceptar, la app pregunta si crea **una tarea con las horas de la línea** (si se usó la calculadora o la unidad es «h») o si se le añaden tareas de la biblioteca (ver «Proyecto en blanco»). Así ninguna línea vendida se queda sin tiempo planificado.

**Catálogo con precio:** hoy los servicios no tienen precio, solo horas. Hay dos formas de mostrar un precio en el catálogo del @ (ver preguntas): calcularlo como horas de la plantilla × €/h, o añadir un precio fijo a cada servicio.

---

## 4. Proyectos y tareas

**Ya existe:**
- Tipos de proyecto (Gráfico, Web, Foto, Vídeo, Propio) con servicios y tareas de plantilla con horas y subtareas.
- Alta en 2 pasos, estados del proyecto y semáforo.
- Ficha con tareas por servicio, recurrentes, notas y documentos.
- Kanban y Gantt **generales**, cronómetro, reparto automático en el calendario y Hoy.

### 4.1 Crear proyecto

- 🟡 Ventana **«Empieza eligiendo…»**: tus tipos de proyecto como iconos grandes de color, más **«Proyecto en blanco»**.
- ➕ **Ficha previa** del tipo elegido antes de «Siguiente»: qué servicios trae, cuántas tareas y cuántas horas.
- Después sigue vuestro flujo actual (servicios → qué incluye cada uno), que ya te gusta.
- ➕ **Proyecto en blanco**: se crea vacío y se le añaden tareas de la **biblioteca**, con su tiempo y sus subtareas. La biblioteca son todas las tareas de plantilla de todos los servicios; se buscan con @ o con un buscador. También se pueden añadir tareas sueltas nuevas con su tiempo estimado.

### 4.2 Dentro del proyecto: pestañas

| Pestaña | Planner hoy | Propuesta |
|---|---|---|
| **Board** | 🟡 Kanban solo general, no dentro del proyecto | Kanban del proyecto por estados, con «Añadir tarea» en cada columna. Vistas Tablero / Lista (la actual por servicio) / Calendario del proyecto |
| **Resumen** | 🟡 Recuento de tareas | Tareas por hacer / en curso / hechas; tareas por estado; **horas estimadas frente a reales** por servicio y por tipo de tarea (las «Categorías» de Holded); horas del mes por día; y, con varias personas, tareas y horas por usuario |
| **Archivos** | ✅ Documentos del proyecto | ➕ Carpetas y subir arrastrando |
| **Notas** | ✅ | Igual, con su pestaña |
| **Formularios** | ➕ | Ver punto 5 |
| **Configuración** | 🟡 «Datos del proyecto» al final de la ficha | Menú propio: General · Estados de tarea · Facturación y costes · Miembros |

### 4.3 Configuración del proyecto

- **Estados de tarea**: hoy son fijos (Por hacer, En curso, Hecha). El cronómetro, «solo una en curso» y el reparto dependen de ellos. Propuesta:
  - Mantener esos tres **bloques**, como hace Holded (Por hacer / Progreso / Finalizado).
  - Permitir estados propios dentro de cada bloque, con color, y activarlos por proyecto. Por ejemplo: «Esperando al cliente» dentro de Progreso, que **no** reparte tiempo; o «Rechazada» dentro de Finalizado.
  - El reparto y el cronómetro siguen funcionando por bloque, sin cambiar la lógica del tiempo.
- **Tipos de tarea**: ✅ ya son configurables (Trabajo, Llamada, Fecha fija, Administrativa…). Los de Holded (Bug, Story, Epic) son de programación y no aportan. Propongo **no** activarlos por proyecto: complica sin ganar nada.
- **Facturación y costes**:
  - Ingreso: la suma de los importes de los servicios del proyecto, que ya existe. También se podría elegir tarifa por hora o tarifa fija.
  - Coste: el coste por hora de cada persona × las horas registradas.
  - Presupuesto de horas: las horas estimadas, que ya existen.
  - Con eso sale la **rentabilidad**: lo vendido frente a lo que ha costado en horas reales. Encaja directamente con la base del tiempo.
- **Miembros**: ver punto 6.

---

## 5. Formularios (briefing, etc. hechos con Adobe)

➕ **Biblioteca de formularios** en Configuración. Cada uno con nombre, descripción y, según lo que sean, un **enlace** (formulario web) o un **PDF rellenable**.

En el proyecto, pestaña *Formularios*:
- Ver los formularios activos.
- «Añadir formulario al proyecto» eligiendo de la biblioteca.
- Copiar el enlace para enviárselo al cliente.
- Guardar la respuesta (el PDF rellenado o el resultado) en *Archivos*.

**Pendiente:** necesito saber qué herramienta de Adobe usas (Acrobat con PDF rellenables, Adobe Express, Acrobat Sign…). **No puedo asegurar** que las respuestas del cliente entren solas en el planner: depende de si esa herramienta lo permite, y aún no lo he comprobado.

---

## 6. Varias personas y carga de trabajo

Es el **cambio más grande**. El planner está hecho para **una sola usuaria**: hay un único horario laboral, un único cronómetro, un único reparto en el calendario y un único «Hoy».

Para que cada persona tenga su carga de trabajo hace falta:
- **Usuarios** con acceso propio y rol (propietaria, miembro).
- Su **horario laboral**, su **coste por hora** y, si quiere, su Google Calendar.
- **Tareas asignadas** a una persona.
- **Cronómetro** y registros de tiempo por persona.
- **Reparto automático por persona**: cada una con su calendario y su «Hoy» (Mis tareas).
- Vista nueva de **Carga de trabajo**: horas asignadas frente a horas disponibles por persona y semana.
- **Resumen** del proyecto con horas por usuario.

Toca el núcleo (el planificador), así que propongo hacerlo **en una fase propia, cuando el resto esté estable**, y con pruebas de que el reparto de una sola persona sigue saliendo igual.

---

## 7. Orden propuesto

| Fase | Contenido | Por qué en este orden |
|---|---|---|
| **A** | Menú agrupado + componente de tabla + panel lateral | Es la base visual de todo lo demás |
| **B** | Contactos completos | Cambio acotado, se nota enseguida |
| **C** | Presupuestos: tabla de líneas, @catálogo, conceptos libres, textos inicio/fin, categorización, vencimiento | Lo que más usas a diario |
| **D** | Proyectos: «Empieza eligiendo», proyecto en blanco con biblioteca de tareas, pestañas Board / Resumen / Archivos / Notas | El corazón visual de proyectos |
| **E** | Configuración del proyecto: estados por bloques, facturación, costes y rentabilidad | Depende de D |
| **F** | Formularios | Depende de tu respuesta sobre Adobe |
| **G** | Varias personas y carga de trabajo | Lo más grande y lo que más toca el reparto del tiempo |

Cada fase se entrega por separado, con sus pruebas, y se revisa antes de pasar a la siguiente.

---

## 8. Decisiones tomadas (17/12/2026)

- **IVA**: se mantiene «I.V.A. no incluido». No se calcula IVA; desaparece la columna de impuestos de la propuesta.
- **Proyectos y servicios**: hay que diferenciarlos. Pendiente de las pantallas que va a enviar Inmaculada.
- **Personal**: se aparca. Más adelante, primero **personas sin usuario** (sin acceso a la app) para asignarles tareas y saber el tiempo real de cada apartado o proyecto; después, usuarios con acceso.
- **Formularios de Adobe**: son formularios web con enlace que el cliente rellena. Pendiente de verlos.
- **Tipos de contacto**: Cliente y Proveedor.
- ➕ **Importar contactos desde CSV** (por ejemplo, la exportación de contactos de Holded). Primero se ven las columnas, después se eligen a qué campo va cada una y se marcan los duplicados por NIF. Necesito un archivo de ejemplo exportado de Holded para conocer sus columnas exactas.

## 9. Visión acordada (17/12/2026)

- **Contactos y presupuestos**: como Holded.
- **Vista de proyectos**: Holded también vale (resumen, pestañas).
- **Tareas dentro de cada proyecto**: como ClickUp.
  - Lista agrupada en bloques de color con «Añadir tarea» en cada bloque.
  - Ficha de tarea con rejilla de propiedades: estado, fechas, prioridad, duración estimada, cronómetro, tiempo restante y etiquetas.
  - **Checklists** por tarea, con barra de progreso.
  - **Subtareas**.
  - **Comentarios**.
- **Lo que no tiene ninguna de las dos y es la base del planner**: el reparto y la organización automática del tiempo de cada tarea (Hoy, Calendario, semáforo). Todo lo anterior se monta encima sin quitarlo.

### Servicios y plantillas (una sola lista)

Las plantillas actuales (hoy «Servicios», con tareas y horas) son también el catálogo que se vende. Cada una gana código para el @, descripción comercial, precio, unidad y tags. Un proyecto («Mochilas») puede usar varias (Logotipo + Web de X páginas), como ya pasa hoy.

### Checklists, subtareas y comentarios (propuesta)

- **Checklist**: lo que hoy son las subtareas (casillas sin tiempo propio). Pasan a llamarse checklist; una tarea puede tener varias, con título y barra de progreso.
- **Subtarea**: una tarea hija con su propio estado, tiempo estimado y cronómetro. El tiempo de la tarea madre es la suma de sus hijas. El reparto automático planifica las hijas, no la madre, para no contar el tiempo dos veces.
- **Comentarios**: hilo con fecha y hora en cada tarea (y en el proyecto). Ahora los escribe una sola persona; cuando haya más, llevarán su nombre.

## 10. Prioridad: proyectos y apartados en espera del cliente (standby)

**Lo que pide Inmaculada:** cuando un proyecto, o un apartado de un proyecto, queda esperando al cliente (presupuesto enviado, o una revisión), sus tareas se apartan, el resto pasa delante y, al cambiar el estado, todo se reorganiza otra vez.

**Lo que hace hoy la app (comprobado en `app/planificador.php`):**
- El plan se recalcula solo cada vez que cambia algo; no se guarda. La parte de «volver a reorganizar» ya funciona en cuanto cambia el estado.
- Solo se quedan fuera del reparto los proyectos en *Presupuesto enviado*, *Presupuesto rechazado* y *Terminado*.
- **Revisión de cliente y Esperando pago siguen repartiendo sus tareas** como si se pudieran hacer. Esto es lo que falla.
- No hay forma de poner en espera **solo un apartado** (por ejemplo, el logo en revisión mientras la web sigue).

**Propuesta:**
1. Los proyectos en **Revisión de cliente** dejan de repartir tiempo (y *Esperando pago*, según lo que decida ella). El semáforo del proyecto se pausa mientras espera.
2. **Espera por apartado**: en una tarea o en un servicio/plantilla del proyecto, la acción «En espera del cliente» (con motivo opcional: revisión, aprobación, material…). Lo que está en espera sale del reparto y lo demás ocupa su sitio. Al quitar la espera vuelve a entrar, con la misma prioridad que tenía.
3. **Visible siempre**: una etiqueta «En espera · desde hace N días» en la tarea y el proyecto, un apartado «Esperando al cliente» en Hoy y un filtro en la lista de proyectos, para que no se olvide.
4. **Al volver de la espera**: aviso «Vuelve al plan: X h de trabajo» y recolocación automática.

### Decisiones sobre la espera (21/12/2026)

- **Revisión de cliente**: el proyecto sale del reparto y su semáforo se pausa, **salvo que tenga fecha de entrega fija**. En ese caso el semáforo sigue contando, porque la fecha no se mueve.
  - ➕ Hace falta una casilla «Fecha de entrega fija» en el proyecto.
- **Esperando pago**: no afecta al reparto. Es posterior, para la factura.
- **Dos niveles de pausa**, los dos necesarios:
  - **Por servicio** del proyecto (Web, Foto, Diseño…): se paralizan **todas las tareas de ese servicio** y los demás siguen.
  - **Proyecto entero**.
  - No hay pausa de una tarea suelta.
- **Página de inicio (Hoy)**: todo lo que esté en pausa aparece, con su motivo y desde cuándo.
- **Al volver de la pausa**: la app lo recoloca según su urgencia frente al resto. Si hay tareas más urgentes, o con fecha fija de entrega, esas van primero y lo que vuelve pasa a fechas posteriores.
- **Fecha de entrega al volver**: la decide la app según el resto de tareas. Una fecha fija no se mueve nunca.

### Otras decisiones (21/12/2026)

- **Precio del catálogo**: un precio fijo por plantilla/servicio que se cambia a mano en cada presupuesto.
- **Lo que no tiene tareas** (alquiler de estudio, hora de estudio): servicio del catálogo **sin tareas**.
- **Bloques de Etera en ClickUp**: son **fases de trabajo**, pensadas para subvenciones. Se dejan para más adelante.

## 11. Preguntas iniciales (ya respondidas en los puntos 8 a 10)

1. **IVA en presupuestos**: ¿se mantiene «I.V.A. no incluido» sin calcularlo, o se calcula (21 % por defecto, cambiable por línea) y se muestra el total con IVA?
2. **Precio en el catálogo (@)**: ¿precio calculado (horas de la plantilla × €/h) o un precio fijo que pones tú en cada servicio?
3. **Varias personas**: ¿cuántas, entran con su propio usuario, y cada una necesita su propio reparto del tiempo o basta con asignarles tareas?
4. **Formularios de Adobe**: ¿qué son exactamente (PDF rellenable, enlace web…)?
5. **Tipos de contacto**: ¿Cliente y Proveedor, o alguno más (Colaborador, Freelance…)?
6. **Por dónde empezamos**: ¿el orden A → G te vale?

## Qué no he podido comprobar

- No he arrancado la app para verla en pantalla. La comparación sale del código, la base de datos y el README.
- No he probado nada de Adobe.
