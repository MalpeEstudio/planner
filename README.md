# Planner

App web de gestión de proyectos, tareas y tiempos de una sola usuaria. En español. PHP + MySQL, sin dependencias externas: funciona en un hosting compartido normal.

Estado: **fases 1 (base), 2 (clientes, proyectos y tareas) y 3 (tiempos y vistas)** terminadas. Ver [Fases](#fases).

## Qué hay en la fase 1

- Instalación desde el navegador y acceso con usuario y contraseña (contraseña fuerte, bloqueo tras 5 intentos fallidos en 15 minutos, sesión de 30 días).
- **Perfil de empresa**: datos fiscales y de contacto, logo versión 1 y versión 2, varias cuentas bancarias con alias (el IBAN se valida y en la app solo se ve abreviado), valores por defecto (50 €/h, validez 30 días, pagos 40/60 y 60/40 con material).
- **Ajustes**: formato de fecha y hora, inicio de semana, horario laboral por tramos, umbrales del semáforo, mensajes breves (encendidos) y confeti (apagado), valores de los avisos, cambio de contraseña y actualización de la base de datos.
- **Tipos de tarea**: Trabajo, Llamada, Fecha fija y Administrativa, más los que se creen, con nombre, icono y paso de 15 o 5 minutos.
- **Servicios** con sus plantillas: los 15 servicios del Checklist con todas sus tareas, horas y subtareas (✱ incluidas). Se pueden crear, duplicar, desactivar, borrar y reordenar servicios, tareas y subtareas con botones; las horas pueden ser fijas o depender de un dato (páginas, fotos, segundos de vídeo, duración del evento) y hay una calculadora de horas por servicio.
- Barra inferior en móvil (Llamada, Tarea, Más).
- `noindex` en cabecera y meta, `robots.txt` que bloquea buscadores, CSRF en todos los formularios y cabeceras de seguridad.

## Qué hay en la fase 2

- **Clientes**: datos fiscales, varios contactos (con enlace para llamar y escribir), web y redes, notas fechadas (opcionalmente ligadas a un proyecto) y documentos guardados en el almacenamiento de la app (PDF, imágenes, Office, ZIP; hasta 50 MB). Búsqueda, archivo y cliente recurrente. Un cliente con proyectos no se puede borrar, solo archivar.
- **Proyectos** en dos pasos: datos y servicios; después, por cada servicio, los datos que cambian las horas (páginas, fotos, segundos...) y **qué incluye**, tarea a tarea. Se crean las tareas con sus subtareas copiadas de la plantilla. Se pueden añadir servicios a un proyecto ya creado.
- Estados del proyecto con confirmación al pasar a Terminado. Lista de proyectos con pestañas (activos, presupuestos, terminados, todos) y recuento de tareas.
- **Tareas**: por hacer, en curso (solo una a la vez) y hecha; prioridad; fecha y hora opcionales; subtareas que se marcan, editan, ordenan y borran. Etiquetas combinables: Prioritario, Urgente, Importante y Fecha fija. Una tarea hecha no se edita salvo que se reabra.
- **Llamadas**: las de 10 min o menos se apuntan como subtarea en la tarea «Llamadas» del proyecto (sus horas son la suma); las más largas se crean como tarea.
- **Tareas recurrentes** del proyecto Propio «Malpe (tareas propias)», ya cargadas con las del brief. Reglas: cada día laborable, un día de la semana o fechas fijas del año (si caen en no laborable, se mueven al laborable anterior o siguiente).
- **Hoy** muestra las tareas en curso, atrasadas y fechadas hoy, y las entregas de los próximos 14 días.
- **Festivos** editables en Ajustes.

## Qué hay en la fase 3

- **Cronómetro**: arranca solo al poner una tarea En curso y se para al pausarla, terminarla o cambiar el proyecto a un estado sin trabajo. Barra fina arriba con la tarea en curso, Pausar y Finalizar. En la ficha de la tarea: tiempo trabajado, tramos registrados (se pueden borrar) y «Apuntar tiempo a mano».
- **Reparto automático**: el horario laboral menos lo ocupado en Google Calendar, menos un margen diario. Las tareas largas se parten entre días; las de «una por unidad» de la plantilla (p. ej. una página web) no se parten. Orden: tareas con hora → en curso → lo que sigue del día anterior → fechadas ese día y atrasadas (primero las de «Fecha fija») → el resto: Prioritario, Urgente e importante y Urgente delante; después por entrega del proyecto, Importante y orden.
- **Hoy** (como la maqueta): resumen (Hoy toca, Ayer, Movido), plan del día con etiquetas, calendario del mes con el detalle de cada día al pasar el ratón, tarea activa con cronómetro y barra de progreso (o la siguiente, con «Empezar»), capacidad en barra de colores, registrar llamada, «No cabe hoy» y entregas con semáforo. «Finalizar jornada» para el cronómetro y pasa lo que quedaba a los próximos días; «Reanudar jornada» (o empezar una tarea) lo deshace.
- **Calendario** mensual (lunes a domingo; el fin de semana se oculta si no se usa). Bloques gris claro con el borde del color de la etiqueta (Prioritario, Urgente o Importante) y marco negro si tienen fecha fija, llamadas en verde pistacho, eventos de Google en blanco. Días pasados con el tiempo real. «⋯ ver más» abre un panel lateral con el día. En el ordenador se arrastra una tarea a otro día; si no cabe, pide confirmación.
- **Kanban** de tareas y de proyectos, agrupado por estado (o etiquetas / proyecto), con botones y flechas ‹ › en vez de barra horizontal.
- **Semáforo** en proyectos, tareas, Hoy, Kanban y Gantt: tres luces, la activa en color pleno; el texto sale al pasar por encima.
- **Gantt** (solo ordenador): una fila por proyecto con tareas desplegables, selector de proyecto, ventana de un mes con flecha para ampliar hasta el proyecto más largo, tareas terminadas plegadas. Se arrastran los extremos del proyecto (inicio y entrega) y las barras de tareas.
- **Google Calendar** en Ajustes → Conexiones: se pueden conectar varios calendarios, cada uno con su dirección iCal, su nombre y su color. En cada uno se elige si se muestra y si sus eventos ocupan tiempo (por ejemplo, Cumpleaños se ve pero no ocupa). Se leen todos a la vez.

## Qué hay en las fases 5 y 6

- **Plantillas de documento** (Presupuestos y propuestas → Plantillas): logo v1/v2 o sin logo, cuatro colores, imagen de fondo opcional, tipografía de títulos y de texto, cuenta bancaria por defecto y sus Términos y condiciones (cláusulas que se añaden una a una, se suben, bajan y borran). No viene ninguna: las creas tú. Se pueden subir tipografías propias en TTF.
- **Presupuestos** (PDF A4): número P26-001… que vuelve a 001 cada 1 de enero, fecha automática, cliente de la lista, información extra (concepto, fecha, lugar), servicios con un título propio (es lo único que sale en el PDF, no el nombre del servicio), notas, calculadora personas × horas × €/hora (50 €/h por defecto) o precio a mano, cantidad, «Agregar servicio» y «Eliminar servicio», observaciones, descuento parcial (%) y descuento total (concepto e importe), casilla «No mostrar totales», forma de pago (40/60, 60/40, mensual o en varios pagos iguales, por porcentajes o por importes), validez (30 días por defecto) y cuenta. Siempre «I.V.A. no incluido»; nunca se calcula el IVA.
- **Estados** borrador → enviado → aceptado / rechazado. Al marcarlo como enviado se guarda el PDF en los documentos del cliente. Al aceptarlo la app lleva a crear el proyecto con los servicios y sus importes ya puestos y enlazado al número.
- **Propuestas** (PDF 16:9) página a página: portada, servicios, separador, texto libre, tabla de columnas (hasta 3 filas de 1 a 3 columnas, sin fondos: solo ordenan los textos; cada columna, en lista de puntos o en texto corrido), imágenes (hasta 4), precios con unidad, línea de tiempo, condiciones y cierre con contacto. Se añaden, duplican, borran y ordenan páginas; se puede ver cada página sola en PDF. Nombre Cliente-AAAAMMDD (y -2 si hay otra ese día). Se puede partir de una propuesta anterior. Las condiciones se copian de la plantilla y se cambian solo para esa propuesta. Al aceptarla, la app lleva a crear el proyecto.
- En la ficha del cliente salen sus presupuestos y propuestas, con botones para crear uno nuevo.

## Diseño de páginas de propuesta (en la plantilla)

- En cada plantilla, **Diseño de páginas** tiene un lienzo 16:9 por cada uno de los 10 tipos de página. En él se pone el fondo (color de la plantilla u otro, e imagen o ninguna) y se colocan con el ratón: logo, formas (rectángulos, círculos, franjas), imágenes subidas a la plantilla, textos fijos y **huecos de contenido** (título, subtítulo, lista de servicios, tabla de precios, fases, cláusulas, cliente, fecha, contacto, número de página…). De cada elemento se elige tipografía, tamaño, color, negrita, cursiva, mayúsculas, alineación, relleno, esquinas, borde y opacidad.
- El diseño es **fijo**: en las propuestas solo se rellena el contenido, como antes. El presupuesto A4 no cambia.
- Cada tipo de página puede tener **varios diseños** (hasta 6, con nombre: «Otro diseño (copia de este)»). En cada página de la propuesta se elige cuál usar.
- **Imágenes**: «Imagen fija» es una imagen de la plantilla, igual en todas las propuestas. «Imagen de la propuesta» es un sitio (Imagen 1 a 4) que se rellena en cada propuesta con las imágenes que se suben a esa página; vale para cualquier tipo de página.
- En las páginas de propuesta, precios, servicios y fases tienen botón «Añadir…» (sin quedarse en 3 filas), y el texto libre y el de cierre tienen editor con negrita, cursiva, subrayado y listas. Al pegar, el texto entra sin formato.
- Las plantillas que ya existían siguen con el diseño de serie (el de antes) hasta que diseñes una página. «Volver al diseño de serie» lo deshace página a página, y se puede copiar el fondo y los elementos fijos de otra página.
- Si el contenido de una propuesta **no cabe** en su hueco, la app lo dice al guardar la página, al ver o guardar el PDF y en la lista de páginas. En el PDF sale cortado: hay que recortarlo (o agrandar el hueco en la plantilla).
- El lienzo es una vista aproximada; el resultado exacto es «Ver PDF de muestra».

## Plan de mejoras (docs/propuesta-mejoras.md)

### Fase 1 · Nuevo diseño de las pantallas (0.8.0)

- **Menú lateral agrupado**: Hoy; Planificación (Calendario, Kanban, Gantt); Clientes; Ventas (Presupuestos, Propuestas, Plantillas de documento); Proyectos; Configuración (Servicios, Tipos de tarea, Perfil de empresa, Ajustes). Cada grupo se pliega y la app recuerda cómo lo dejaste. En el móvil, «Más» muestra lo mismo por grupos.
- **Árbol de proyectos** en el menú: bajo Proyectos sale cada tipo de proyecto con sus proyectos activos y las tareas pendientes de cada uno. Pulsar un tipo abre la lista de proyectos de ese tipo.
- **Listas como tablas** (clientes, proyectos, presupuestos, propuestas y servicios): pestañas con recuento, buscador, filtros, ordenar pulsando la cabecera de cada columna y páginas de 25, 50 o 100 filas cuando hay más de 25. En el móvil se ocultan las columnas secundarias.
- **Panel lateral**: al pulsar una fila se abre a la derecha un resumen (cliente: accesos directos a email, teléfono, WhatsApp, web y mapa, crear presupuesto/propuesta/proyecto/nota, cifras del año, contactos y proyectos activos; proyecto: tiempo estimado, trabajado y pendiente, entrega, progreso y lo siguiente que toca; presupuesto, propuesta y servicio: sus datos principales). Ctrl+clic o clic con la rueda abre la ficha completa. Esc lo cierra.
- Las cifras del panel del cliente son **sin IVA** (aceptado este año y enviado pendiente de respuesta). Facturas y cobros llegarán más adelante.
- No cambia nada de cómo la app reparte el tiempo.

### Fase 2 · Contactos (0.9.0)

- «Clientes» pasa a llamarse **Contactos** (la dirección sigue siendo /clientes). Cada contacto es **Cliente o Proveedor** y **Empresa o Persona**, y tiene su propio email, teléfono y móvil, la dirección desglosada (calle, código postal, población, provincia y país) y **etiquetas** (separadas por comas, cada una con su color).
- **Lista**: pestañas Todos / Empresas / Personas / Archivados, filtros por tipo y por etiqueta, y columnas alta, nombre (con la primera persona de contacto debajo), tipo, NIF, email, teléfono, población, provincia, etiquetas y proyectos activos.
- **Ficha con pestañas**: Resumen · Proyectos · Presupuestos · Notas · Archivos · Datos. El Resumen muestra lo aceptado este año y en total, lo enviado sin respuesta, las horas trabajadas para ese contacto (este año y en total), los proyectos activos y las próximas entregas, más los datos de contacto, las personas de contacto y las redes.
- **Panel lateral**: «Crear nuevo» añade Llamada (va al primer proyecto activo del contacto, porque las llamadas se apuntan en un proyecto).
- **Importar contactos** (Contactos › Importar CSV): vale el **Excel (.xlsx) que exporta Holded tal cual** o un CSV. Subes el archivo, eliges a qué dato va cada columna (las de Holded vienen puestas), revisas los posibles duplicados y confirmas. Nada se guarda hasta el último paso.

**Decisiones de la fase 2 (revísalas):**
- La dirección que ya tenías se queda en «Calle». Población, código postal, provincia y país empiezan vacíos: hay que repartirlos a mano.
- Al actualizar, los contactos con NIF de persona (DNI o NIE) pasan a «Persona»; el resto, a «Empresa». Al importar se hace igual. Se puede cambiar en cada contacto.
- Los **proveedores no salen** al elegir cliente en proyectos, presupuestos y propuestas, ni tienen los botones de crear presupuesto, propuesta o proyecto.
- **WhatsApp** solo se ofrece con un móvil (español que empieza por 6 o 7, o un número extranjero con prefijo). Si el contacto no tiene, se usa el de su primera persona de contacto que lo tenga. Llamar y Email usan los del contacto y, si no tiene, los de sus personas de contacto.
- Al importar, **duplicado** = mismo NIF que un contacto que ya existe (o, si no hay NIF, mismo nombre). Por defecto no se importa; se puede elegir «Actualizar el que ya existe» (rellena lo que trae el archivo sin borrar lo demás y suma las etiquetas) o «Crear otro contacto». También avisa si el mismo NIF se repite dentro del archivo.
- En la columna de tipo, «Proveedor» o «Acreedor» entra como proveedor; cualquier otra cosa, como cliente. Un email que no es válido no se pierde: pasa a las notas del contacto.
- Del Excel se lee la primera hoja; la fila de columnas es la primera con dos o más celdas escritas (así se saltan los títulos que pone Holded encima), y una fila suelta de una sola celda sin nombre (el pie) no cuenta. Un Excel antiguo (.xls) hay que guardarlo como .xlsx o CSV. El CSV puede ir separado por punto y coma, comas o tabuladores, en UTF-8 o en la codificación de Excel. Máximo 5.000 contactos y 5 MB.
- Columnas de la exportación de Holded que se importan: Creado (fecha de alta), Nombre, ID (es el NIF), Email, Teléfono, Móvil, Dirección, Población, Código postal, Provincia, País, Tags, Tipo (Cliente, Proveedor o Acreedor) y Tipo de contacto (Empresa o Persona). El resto (cuenta contable, régimen, idioma, moneda, IBAN…) no se importa. Probado con una exportación real de 201 contactos.
- Limpieza al importar: un teléfono «0» (Holded lo pone cuando no hay) queda vacío; un código postal español de 4 cifras recupera el 0 (6001 → 06001); «España - Península y Baleares» queda en «España». Si la columna Empresa/Persona dice una cosa, vale esa aunque el NIF parezca de la otra.

### Fase 3 · Servicios y presupuestos (0.10.0)

- **Servicios = catálogo + plantilla.** Cada servicio tiene ahora **código** (para escribir @ en el presupuesto), **precio** (sin IVA, se puede cambiar en cada presupuesto), **unidad** (ud, h, día, página…), **descripción comercial** (el texto que se copia en la línea del presupuesto) y **etiquetas**. Lo que antes era «Descripción» pasa a llamarse «Notas internas». Un servicio **sin tareas** sirve solo para vender (por ejemplo, un alquiler de estudio): sale marcado «Solo venta» y no crea trabajo en el planificador.
- **Lista de servicios**: columnas código, servicio, tipo, precio, horas, calculado con, tareas, subtareas y etiquetas; filtro por etiqueta.
- **Presupuesto en tabla, como Holded**: cada línea tiene concepto, descripción, cantidad, unidad, precio, **descuento por línea (%)** y total. En el concepto se escribe libre o se pulsa **@** para buscar en el catálogo (por código, nombre o tipo; flechas e Intro para elegir): rellena concepto, descripción, precio y unidad, y deja la línea unida al servicio (se ve como una etiqueta «@CÓDIGO · servicio», con una × para dejarla libre). Las líneas se **ordenan arrastrando** el asa (o con las flechas arriba y abajo sobre el asa). La **calculadora** personas × horas × €/hora sigue en cada línea (botón de la calculadora). Los totales se recalculan mientras escribes.
- **Texto al inicio** y **mensaje al final**, cada uno con su casilla «Mostrar en el PDF». El mensaje al final es lo que antes eran las observaciones.
- **Vencimiento** visible y editable en los datos; la validez en días se calcula sola.
- **Categorización** (no sale en el PDF): tipo de proyecto principal, etiquetas, nota interna y asignar a un proyecto ya creado.
- **Lista de presupuestos**: fecha, número, vencimiento, cliente, descripción (el concepto de la información extra o, si no hay, la primera línea, con el tipo y las etiquetas debajo), estado, proyecto y total; filtros por estado, tipo de proyecto y etiqueta.
- **PDF A4**: tabla Concepto · Cantidad · Precio · (Dto., solo si alguna línea lo tiene) · Total, con el texto al inicio y el mensaje al final si están marcados. Sigue poniendo «I.V.A. no incluido».
- **Al aceptar**: cada línea con servicio trae sus tareas y horas al proyecto (como hasta ahora); un servicio sin tareas no crea ninguna; cada **línea libre** pregunta «Sin tarea» o «Crear una tarea» con sus horas y su tipo de tarea. Si el presupuesto estaba **asignado a un proyecto ya creado**, al aceptarlo se abre «Pasar al proyecto», donde eliges qué se añade a ese proyecto (los servicios que ya tiene no se repiten), o «No añadir nada».

**Decisiones de la fase 3 (revísalas):**
- Los servicios que ya tenías reciben un **código sacado del nombre** (Diseño de logotipo → DIS-LOG; si se repite, DIS-IDE2…). Se puede cambiar; tiene que ser único. Su **precio empieza vacío**: ponlo en cada servicio para que el @ lo rellene.
- **Ningún importe cambia**: las líneas que ya existían tienen descuento 0. El descuento general (%) y el descuento en euros con concepto se mantienen, debajo del subtotal.
- Las horas que propone una línea libre al aceptar: las de la calculadora (personas × horas × cantidad) o la cantidad si la unidad es «h». Si no hay horas, propone «Sin tarea». La tarea se crea suelta en el proyecto (sin servicio).
- Si dejas el tipo de proyecto principal sin indicar, al guardar se pone el del primer servicio del presupuesto. Al crear el proyecto desde el presupuesto, ese tipo viene elegido.
- Los presupuestos que ya estaban aceptados se dan por pasados al proyecto: no sale el botón «Añadir sus servicios al proyecto».
- Al quitar una línea con el botón de la papelera se quita de la pantalla y se borra al guardar. Una línea nueva que dejas vacía no se guarda.
- El @ busca solo en los servicios **activos**.

### Fase 4 · Proyectos (0.11.0)

- **Nuevo proyecto con «Empieza eligiendo…»**: los tipos de proyecto en tarjetas con su icono y su color, cada una con sus servicios, las tareas y las horas que trae cada uno, y la tarjeta **Proyecto en blanco**. Al elegir un tipo se abre el paso 1 de siempre con los servicios de ese tipo delante y abiertos (cada uno con sus tareas, horas, puntos de checklist y precio, y «Ver tareas»); los demás tipos quedan plegados y se pueden marcar también: un proyecto puede llevar servicios de varios tipos. Desde un presupuesto o propuesta aceptados se va directo al paso 1.
- **Proyecto en blanco**: nombre, cliente, tipo y fechas. Al crearlo se abre la **biblioteca de tareas**.
- **Biblioteca de tareas** (botón «Añadir de la biblioteca» en la lista del proyecto y en cada bloque): todas las tareas de todas las plantillas, agrupadas por tipo y servicio, con buscador, sus horas (editables antes de añadir) y su checklist. Se marcan las que quieras, se elige el bloque donde van y se pueden escribir **tareas nuevas** con sus horas y su tipo en la misma pantalla. Cada tarea se copia con su tipo, sus notas y su checklist.
- **Ficha del proyecto con pestañas**:
  - **Lista**: las tareas en **bloques de color por servicio** (o **por estado**, con el selector de arriba). Cada bloque muestra hechas/total y horas, las tareas hechas plegadas, y **«Añadir tarea»** dentro del propio bloque (o «O elegir de la biblioteca» para ese bloque).
  - **Tablero**: el kanban del proyecto (Por hacer, En curso, Hecha) con las mismas tarjetas y botones que el Kanban general.
  - **Resumen**: por hacer, en curso, hechas; horas reales frente a estimadas; horas trabajadas este mes; y tablas de **horas estimadas frente a reales por servicio y por tipo de tarea**, con el porcentaje consumido (en rojo si se pasa).
  - **Archivos**: zona para **arrastrar** varios archivos a la vez (o pulsar y elegirlos), con **carpetas** (se escribe el nombre o se elige una que ya existe) y, en cada archivo, editar nombre, carpeta, tipo y fecha, o borrarlo.
  - **Notas**: escribir, editar y borrar notas del proyecto sin salir de él.
  - **Configuración**: datos del proyecto, servicios del proyecto y borrar.
- **Vista general por tipo** (en Proyectos, «Vista general»): los proyectos agrupados por tipo, cada uno con su barra de progreso **por horas** (trabajadas de estimadas), inicio y entrega, **en rojo y con «va tarde»** si la entrega ya pasó y no está terminado. Usa los mismos filtros (Activos, Presupuestos, Terminados, Todos).

**Decisiones de la fase 4 (revísalas):**
- Los tipos de proyecto tienen ahora **icono y color** (Gráfico morado, Web azul, Foto naranja, Vídeo granate, Propio verde). De momento no se cambian desde la app; se podrá en la configuración (fase 6).
- «Propio» no sale en «Empieza eligiendo…»: es el proyecto de las tareas propias del estudio.
- Un proyecto **sin cliente** ya puede tener notas y archivos (antes no). Se guardan con el proyecto; si se borra el proyecto, se borran con él. Los de un proyecto con cliente se siguen viendo también en la ficha del cliente y, si se borra el proyecto, se quedan en el cliente.
- Las tareas de la biblioteca se copian **una vez, como tarea normal**: no se reparten «una por página» como en el paso 2 de un servicio; si hace falta, cambias las horas antes de añadir. Sin horas, una tarea nueva cuenta 1 h.
- En «Por estado», «Añadir tarea» solo está en «Por hacer» (una tarea nueva empieza siempre por hacer) y se elige su servicio.

### Fase 5 · Tareas como ClickUp (0.12.0)

- **Ficha de la tarea** con una rejilla de datos arriba, como la cabecera de una tarea en ClickUp: estado (con el desplegable de los estados del proyecto, si tiene), fechas (inicio → día de trabajo o entrega), prioridad, tipo y servicio, duración estimada, cronómetro, tiempo restante, cuándo está en el plan y semáforo.
- **Subtareas reales**: cada tarea puede tener subtareas, que son tareas de verdad (con sus horas, su cronómetro, su estado y su sitio en el plan). Se ven debajo de su madre en la lista del proyecto, con «↳ madre» en el Kanban y en las demás listas, y con barra de progreso en la ficha.
- **Varios checklists por tarea**, cada uno con su título (por ejemplo «Entregables» o «Antes de entregar»), su barra de progreso, elementos que se marcan, editan, ordenan y borran, y «Nuevo checklist». Los puntos de checklist que ya había se han agrupado en un checklist por tarea («Checklist», o «Llamadas» en la tarea de llamadas).
- **Comentarios** en cada tarea y en el proyecto (pestaña nueva **Comentarios**, entre Archivos y Notas). En la pestaña del proyecto salen también los de sus tareas, con el nombre de la tarea.
- **Fecha de inicio de la tarea** («No empezar antes del»): el reparto no la coloca antes de ese día (ni antes del inicio del proyecto). Las notas de la tarea pasan a llamarse **Descripción**.

**Decisiones de la fase 5 (revísalas):**
- Las horas de una tarea con subtareas son **la suma de sus subtareas**: al crear la primera subtarea, las horas propias de la madre pasan a 0 (la app avisa de cuántas tenía). En el plan se reparten las subtareas, no la madre.
- **Un solo nivel**: una subtarea no puede tener subtareas. Una subtarea va siempre en el servicio de su madre; si cambias el servicio de la madre, cambian las de sus subtareas.
- Lo que antes se llamaba «subtareas» (los puntos que se marcan) ahora son **elementos de checklist**. Por dentro las direcciones siguen siendo `/subtareas/…`.
- La «fecha» de una tarea sigue siendo el día en que se hace; el límite es la entrega del proyecto.
- Al borrar una tarea madre se borran sus subtareas, sus checklists y sus comentarios.

### Fase 6 · Configuración del proyecto (0.13.0)

- **Estados propios de cada proyecto** (Configuración → Estados de las tareas): dentro de los tres bloques de siempre (Por hacer, En curso, Hecha) puedes crear los estados que quieras con su nombre y su color, ordenarlos, editarlos y borrarlos. El Tablero del proyecto pasa a tener una columna por estado, y en las tarjetas y en la ficha de la tarea sale un desplegable para cambiarlo. «Lista por estado» usa los mismos estados.
- **Facturación y costes** del proyecto (Configuración, y una fila en el Resumen): ingreso (lo vendido: importes de los servicios, sin IVA), coste (horas reales × coste por hora), gastos apuntados y **rentabilidad** con su margen, y una tabla por servicio. El **coste por hora** se pone en Ajustes («Facturación de los proyectos») y se puede cambiar en cada proyecto. Los **gastos** (imprenta, alquiler…) se apuntan con concepto, importe, fecha y, si quieres, el servicio al que van.
- Tarjeta **Tipos de tarea y miembros**: los tipos de tarea siguen siendo los mismos para todos los proyectos (se cambian en Tipos de tarea).

**Decisiones de la fase 6 (revísalas):**
- El bloque es lo que entiende el reparto: «En curso» arranca el cronómetro y «Hecha» cierra la tarea. Cambiar entre dos estados del mismo bloque no toca el cronómetro.
- El primer estado propio que creas en un bloque recoge las tareas que ya estaban en ese bloque. Un bloque sin estados propios usa el de serie.
- El **coste por hora de serie es 0 €**: hasta que lo pongas en Ajustes, el coste sale a 0 y la rentabilidad es ingreso menos gastos (la app lo avisa en el Resumen).
- **Miembros del proyecto** y la carga de trabajo de cada persona quedan para la **fase 9 (Personal)**.
- Al parar una tarea (o al poner el proyecto en pausa o finalizar la jornada) vuelve a «Por hacer» y a su primer estado propio de ese bloque.

### Fase 7 · Pausas (0.14.0)

- **Pausar un servicio o el proyecto entero** (Resumen → Pausas), con motivo (revisión del cliente, aprobación, material del cliente, presupuesto u otro) y una nota. Al pausar, lo pausado **sale del reparto** y las demás tareas ocupan su hueco; si había una tarea en curso de lo pausado, se para su cronómetro.
- **Reanudar**: lo que vuelve se coloca en el plan **según su urgencia**. Si con eso el proyecto ya no llega a su entrega, la app **mueve la fecha de entrega** al día en que el plan lo termina y lo dice en el aviso. Una **entrega fija** no se mueve nunca: la app avisa de que no llega.
- **Entrega fija**: interruptor nuevo en los datos del proyecto.
- **Revisión de cliente** cuenta como pausa del proyecto entero: sale del reparto y el semáforo se para, **salvo con entrega fija**, en la que el semáforo sigue contando.
- **Hoy** tiene una sección **En pausa** con cada proyecto o servicio parado: cliente, motivo, desde cuándo, horas paradas, nota y botón **Reanudar** (o «Cambiar estado» si está en Revisión de cliente).
- La insignia **En pausa** sale en las listas de proyectos, en el Kanban, en las tarjetas y filas de tareas y en la ficha de la tarea (con un aviso que lleva a las pausas del proyecto). Las tareas pausadas no se pueden empezar.
- **Historial**: las pausas terminadas quedan en «Pausas anteriores», con sus fechas y días.

**Decisiones de la fase 7 (revísalas):**
- No se pausa una tarea suelta: el botón «Pausar» de una tarea en curso solo para el cronómetro (como hasta ahora).
- «Esperando pago» no cambia el reparto (como acordamos).
- Para quitar la pausa de «Revisión de cliente» hay que cambiar el estado del proyecto; al salir de ese estado se recoloca igual que al reanudar y queda en el historial.
- «Reprogramar por urgencia» lo hace el reparto de siempre (prioridad y fechas); la app no adelanta lo reanudado por delante de algo más urgente.
- La fecha nueva de entrega es el último día en que el plan coloca trabajo de ese proyecto. Solo se mueve hacia más tarde, nunca hacia antes.

### Fase 8 · Formularios (0.15.0)

- **Biblioteca de formularios** (menú Configuración → Formularios): los formularios que ya tienes hechos en Adobe (briefings, cuestionarios…) o en cualquier otra herramienta con enlace. Cada uno lleva nombre, enlace, una descripción y, si quieres, el tipo de proyecto en el que se sugiere. Se pueden editar, ordenar, abrir, copiar su enlace y quitar.
- **Pestaña Formularios en cada proyecto** (entre Archivos y Comentarios, con «recibidos/total» en el título):
  - **Añadir formulario al proyecto**: se marcan los de la biblioteca que tocan a ese proyecto (los de su tipo, los de los tipos de sus servicios y los que valen para cualquier proyecto), o se añade uno suelto, solo para ese proyecto, con su nombre y enlace.
  - **Copiar enlace**, **Abrir** y, si el cliente tiene correo en su ficha, **Enviar por correo** (abre tu programa de correo con el asunto, un texto breve y el enlace).
  - Estado **Por enviar → Enviado → Recibido**, con la fecha y los días que lleva enviado sin respuesta.
  - **Guardar respuesta**: subes el PDF (u otro archivo) que te llega; se guarda en **Archivos, carpeta «Formularios»**, como Briefing, y el formulario pasa a Recibido.

**Decisiones de la fase 8 (revísalas):**
- **Todavía no he visto tus formularios de Adobe.** Lo he hecho para que valga con cualquier formulario que tenga enlace. Cuando me los enseñes, ajusto lo que haga falta.
- **Las respuestas no entran solas en el planner**: hay que descargarlas de Adobe y subirlas. Conectar con Adobe necesitaría su API y una cuenta de desarrollador; no lo he intentado.
- «Enviar por correo» no envía nada desde la app: abre tu programa de correo. Por eso «Marcar enviado» es un botón aparte.
- Si cambias el enlace de un formulario en la biblioteca, los proyectos que aún no lo han enviado pasan a usar el nuevo; los ya enviados conservan el que se mandó.
- Quitar un formulario de la biblioteca no lo quita de los proyectos que lo tienen. Quitarlo de un proyecto no borra su respuesta de Archivos.
- Solo se aceptan enlaces http y https; si pegas uno sin «https://», la app se lo pone.

## Requisitos del hosting

- PHP 8.1 o superior con PDO MySQL, `fileinfo`, `mbstring` e `iconv` (lo normal en cualquier hosting).
- MySQL 5.7+ o MariaDB 10.3+.
- Apache con `mod_rewrite` (o equivalente; ver Nginx abajo).
- HTTPS válido (Let's Encrypt suele venir incluido).
- Espacio para los archivos que se suban (logos, documentos de clientes, PDF e imágenes de propuestas).
- Para los PDF: extensiones `dom`, `gd` y `mbstring` (Dompdf ya va incluido en `vendor/`; no hace falta Composer).

## Instalar en el hosting

1. Crea en el panel del hosting una base de datos MySQL y un usuario con todos los permisos sobre ella.
2. Crea el subdominio (por ejemplo `planner.tudominio.com`) y activa HTTPS.
3. Sube el contenido del repositorio por FTP o con git.
4. **Recomendado:** apunta la carpeta raíz del subdominio a `public/`. Si el panel no lo permite, apunta a la carpeta del proyecto: el `.htaccess` de la raíz redirige todo a `public/` y nada más queda accesible.
5. Copia `config.example.php` como `config.php` y rellena los datos de la base de datos. Deja `'https' => true` y `'depuracion' => false`.
6. Comprueba que `storage/` tiene permisos de escritura para PHP.
7. Abre el subdominio en el navegador: aparece **Instalar**. Elige usuario y contraseña. Esa página deja de funcionar en cuanto existe la usuaria.

Para actualizar a una versión nueva: sube los archivos (sin pisar `config.php` ni `storage/`) y entra en **Ajustes > Mantenimiento > Actualizar la base de datos** si aparece el aviso. Con SSH también vale `php bin/migrar.php`. Haz antes una copia de la base de datos.

### Nginx

Si el hosting usa Nginx sin `.htaccess`, la raíz debe ser `public/` y hace falta:

```
location / { try_files $uri /index.php?$query_string; }
```

## Probar en local

```bash
cp config.example.php config.php   # datos de una base de datos local, 'https' => false
```

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

Pruebas de la lógica (usan otra base de datos, que se vacía):

```bash
PLANNER_CONFIG=$PWD/config.test.php php tests/pruebas.php
```

## Pruebas en GitHub (Actions)

Cada vez que se sube algo a GitHub se lanza el flujo **Pruebas** (`.github/workflows/main.yml`). También se puede lanzar a mano: pestaña **Actions** → **Pruebas** → **Run workflow**.

- **Pruebas (PHP 8.1, 8.3 y 8.5)**: revisa la sintaxis y pasa las pruebas automáticas contra una base de datos MariaDB vacía.
- **Prueba de humo**: instala la app desde cero, entra, abre las páginas principales, crea un cliente, una plantilla, un presupuesto y una propuesta, y descarga sus PDF. Falla si alguna página da error o si PHP apunta algún error.
- **Paquete para instalar**: si todo lo anterior pasa, deja un zip con la app (sin pruebas) listo para subir al hosting o instalar en el ordenador.

Los resultados se descargan desde la ejecución, abajo, en **Artifacts**: `pdf-de-prueba` (los PDF para revisarlos) y `planner-<versión>` (el zip para instalar). GitHub los guarda 14 y 30 días. La prueba de humo también se puede lanzar en local con la app arrancada y una base de datos vacía:

```bash
BASE=http://127.0.0.1:8080 SALIDA=./pdf-de-prueba bash tests/humo.sh
```

## Estructura

```
app/            lógica: arranque, base de datos, sesión, rutas, controladores y vistas
database/       migraciones (se aplican en orden y una sola vez) y datos iniciales
  datos/servicios.json   plantillas de servicios sacadas del Checklist
public/         única carpeta visible desde el navegador
storage/        archivos subidos, sesiones y registro de errores (no se sube al repositorio)
tests/          pruebas
```

## Decisiones tomadas en esta fase (revísalas)

- **Rediseño de logotipo suma 33,5 h**, no 34,5 como dice el brief. En el Checklist la tarea «Presentación de propuestas» figura como «,5 h». Si eran 1,5 h, se cambia en Servicios.
- **Fecha fija** tiene paso de 15 min. El brief no deja claro si es de 15 o de 5.
- Las tareas «Sesión de fotos» y «Grabación» son del tipo Fecha fija; el resto, Trabajo. Se cambia en cada tarea.
- Valores por defecto de vídeo: 60 s de vídeo final y 240 min de evento. Son de referencia para la calculadora; al crear el proyecto se pedirá el dato real.
- Las horas que dependen de un dato se redondean hacia arriba al paso del tipo de tarea (15 min en Trabajo).
- Logos en PNG, JPG o WebP. SVG no se admite: puede llevar código y no es seguro servirlo.
- En la app el IBAN se ve abreviado (`ES91 •••• 1332`). Para cambiarlo se escribe entero de nuevo.

### Fase 2 (propuestas mías, sin confirmar)

- Estados de proyecto añadidos al brief: **Por empezar** (estado inicial) y **En curso**.
- Estados de tarea: Por hacer, En curso y Hecha. Etiquetas de las maquetas: Prioritario (azul), Urgente (naranja), Importante (malva) y Fecha fija (borde negro). Al pasar a la 0.7.0, Urgente sigue Urgente, Alta pasa a Importante, y Normal y Baja quedan sin etiqueta.
- Una tarea hecha se puede **reabrir**. Solo puede haber una tarea en curso: al empezar otra, la anterior vuelve a «por hacer».
- Llamadas de **10 min o menos** → subtarea de «Llamadas»; más largas → tarea propia. El límite es mío.
- Las recurrentes se crean con **14 días** de antelación. Las que no se hacen quedan como atrasadas; no se borran solas.
- Festivos por defecto: los nacionales de fecha fija. **Viernes Santo y los festivos locales no están** porque cambian cada año: se añaden en Ajustes. Cambiar los festivos no mueve las ocurrencias ya creadas.
- Las recurrentes semanales caen siempre ese día de la semana, aunque sea festivo.
- Los estados de documento son texto libre con sugerencias.
- Horas que no son múltiplo de 15 min se muestran como «2 h 5 min».

### Fase 3 (propuestas mías, sin confirmar)

- **Google Calendar se lee con la «Dirección secreta en formato iCal»**, no con OAuth: es solo lectura, no caduca y no hay que registrar la app en Google. Se relee cada 15 min al usar la app. Si la cuenta es de Google Workspace, puede que la persona administradora tenga que permitirlo. Los eventos de todo el día y los marcados como «Disponible» no ocupan tiempo. **No lo he podido probar contra Google de verdad** (el entorno de pruebas no tiene acceso a Google); sí con eventos de prueba y con el lector de iCal en las pruebas automáticas.
- **Margen diario del 15 %** del tiempo libre, al final de cada jornada. Se cambia en Ajustes.
- El semáforo de un proyecto compara su trabajo pendiente con el tiempo libre hasta la entrega **sin restar el trabajo de otros proyectos**; el plan del día sí los tiene en cuenta.
- Kanban: las tareas hechas solo de los últimos 7 días y los proyectos terminados de los últimos 30.
- El proyecto Propio no sale en el Gantt.
- Al mover una tarea de día se le quita la hora fija. Una tarea que se repite no se puede mover a un día que ya tiene su propia repetición.
- Si una tarea se mueve a un día lleno, queda con esa fecha y lo que no cabe pasa a los días siguientes.
- Una tarea con «Fecha fija» necesita fecha y no se puede arrastrar en Calendario ni Gantt: se cambia desde su ficha.
- Hoy: «Ayer» es el último día con tiempo apuntado; «Movido» cuenta las tareas atrasadas que pasan a hoy y las que no caben hoy. «Nota para Claude» y «Avisos retenidos» de la maqueta no están: la app no se conecta con Claude ni envía avisos.

### Fases 5 y 6 (propuestas mías, sin confirmar)

- Los PDF se hacen con **Dompdf**, que va dentro del repositorio (`vendor/`), porque muchos hostings no tienen Composer. Dompdf no entiende todo el CSS moderno: el diseño de los PDF es sencillo a propósito.
- **Tipografías**: Helvetica, Times, DejaVu Sans y DejaVu Serif, más las que subas en **TTF** (no OTF ni WOFF). El logo en **SVG no** se puede usar en los PDF: súbelo en PNG.
- El número del presupuesto se asigna al crearlo: si borras un borrador, ese número queda sin usar.
- Solo se edita en **borrador**. Para cambiar uno enviado, se vuelve a borrador.
- El importe de cada servicio que pasa al proyecto es el que queda **después de los descuentos**, repartidos en proporción.
- En las propuestas, el importe que pasa al proyecto es la suma de las filas de precios de **«pago único» y «1.er año»** enlazadas a cada servicio (las mensuales no).
- Un texto o una lista muy largos no se parten solos en dos páginas (salvo las condiciones): la app avisa de que no cabe y hay que recortarlo o repartirlo a mano.
- Las condiciones se reparten en páginas según el tamaño del hueco «Cláusulas»; es un cálculo aproximado, y si aun así no caben, la app avisa.
- La app no envía los documentos, no factura ni firma.
- Los textos, las columnas y las tarjetas de servicios no llevan fondo. En el diseñador solo las formas tienen relleno; si un texto tenía relleno de antes, deja de salir.
- Los títulos de cada columna (servicios, tabla de columnas y nombres de fase de la línea de tiempo) tienen su propio color, tamaño y negrita en el diseñador: al elegir el hueco aparece «Título de cada columna». Por defecto van en negrita y del color del texto del hueco.
- Si una página de la propuesta no lleva título (o se deja vacío cualquier otro dato), no sale y lo que está justo debajo sube a ocupar su sitio y se estira hasta donde acababa. Solo se mueven textos y huecos que empiezan como mucho 40 pt por debajo; el pie, el número de página, las formas y las imágenes se quedan donde están. Precios y Línea de tiempo ya no ponen un título por defecto.
- El PDF de la propuesta mide 960 × 540 pt (33,87 × 19,05 cm, 16:9), igual que el lienzo del diseñador. El interlineado del PDF se corrige según la tipografía para que las líneas queden a la misma distancia que en el editor (tamaño × interlineado): Dompdf, por su cuenta, las separa más con fuentes altas como Montserrat.
- Las condiciones se reparten midiendo con Dompdf lo que ocupa cada cláusula en su hueco (tipografía, tamaño, interlineado y ancho de columna): se llena la columna izquierda, luego la derecha y, si no caben, siguen en otra página «(continuación)». Antes se repartían por un cálculo aproximado de caracteres que dejaba mucho hueco libre.
- Migración 017 (versión 0.15.1): borra de una vez los proyectos y las tareas de prueba (también las que se repiten, como las diarias), con su tiempo, pausas, checklists y comentarios. Deja el proyecto interno «Malpe (tareas propias)» vacío y no toca clientes, presupuestos, propuestas, servicios ni sus tareas. En una instalación nueva no hace nada.

## Fases

1. ✅ Base: acceso, perfil, ajustes, tipos de tarea, Servicios y plantillas.
2. ✅ Clientes, proyectos y tareas (incluidas las recurrentes de Propio).
3. ✅ Tiempos y vistas: cronómetro, Hoy, Kanban, Calendario con Google Calendar, reparto de huecos, semáforo y Gantt.
4. Más adelante: Avisos y PWA.
5. ✅ Presupuestos (y plantillas de documento).
6. ✅ Propuestas (con diseño de páginas en la plantilla).
7. Más adelante: pagos, gastos y resumen económico.
