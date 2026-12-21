#!/usr/bin/env bash
# Prueba de humo: con la app ya arrancada en $BASE y la base de datos vacía,
# instala, entra, recorre las páginas principales, crea un presupuesto y una
# propuesta y descarga sus PDF en $SALIDA.
# Uso: BASE=http://127.0.0.1:8080 SALIDA=./pdf-de-prueba bash tests/humo.sh
set -euo pipefail
BASE="${BASE:-http://127.0.0.1:8080}"
SALIDA="${SALIDA:-./pdf-de-prueba}"
USUARIO='estudio'
CLAVE='Planner-Prueba-2026'
mkdir -p "$SALIDA"
COOKIES="$(mktemp)"
trap 'rm -f "$COOKIES"' EXIT
fallos=0

falla() { echo "FALLO $*"; fallos=$((fallos + 1)); }
csrf() { curl -s -b "$COOKIES" -c "$COOKIES" "$BASE$1" | sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' | sed -n 1p; }
# POST que debe redirigir; devuelve la ruta a la que redirige.
enviar() {
  local ruta="$1"; shift
  local datos=(--data-urlencode "_csrf=$TOKEN")
  for d in "$@"; do datos+=(--data-urlencode "$d"); done
  curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$COOKIES" -c "$COOKIES" "${datos[@]}" "$BASE$ruta"
}
codigo() { curl -s -o /dev/null -w '%{http_code}' -b "$COOKIES" -c "$COOKIES" "$BASE$1"; }

echo "Instalar"
TOKEN="$(csrf /instalar)"
[ -n "$TOKEN" ] || { echo "FALLO no sale la página de instalar"; exit 1; }
r="$(enviar /instalar "usuario=$USUARIO" "clave=$CLAVE" "clave2=$CLAVE")"
echo "  $r"
case "$r" in *"/instalar") echo "FALLO la instalación no se ha completado"; exit 1;; esac

echo "Entrar"
if [ "$(codigo /)" != 200 ]; then
  TOKEN="$(csrf /entrar)"
  r="$(enviar /entrar "usuario=$USUARIO" "clave=$CLAVE")"
  echo "  $r"
else
  echo "  ya dentro tras instalar"
fi
[ "$(codigo /)" = 200 ] || { echo "FALLO no se ha podido entrar"; exit 1; }
TOKEN="$(csrf /)"

echo "Páginas"
for p in / /clientes /clientes/nuevo /proyectos /proyectos/nuevo /tareas/nueva /calendario /kanban /gantt \
         /presupuestos /presupuestos/nuevo /propuestas /propuestas/nueva /plantillas /perfil /ajustes /tipos-tarea /servicios \
         /clientes?ver=empresas /clientes?ver=personas /clientes/importar; do
  c="$(codigo "$p")"
  if [ "$c" = 200 ]; then echo "  ok  $p"; else falla "$p da $c"; fi
done

echo "Datos de ejemplo"
r="$(enviar /clientes 'nombre_comercial=Cliente de prueba' 'nif=B12345678')"; echo "  cliente: $r"
CLIENTE="$(echo "$r" | grep -o '/clientes/[0-9]*' | grep -o '[0-9]*$' || true)"
r="$(enviar /plantillas 'nombre=Plantilla de prueba')"; echo "  plantilla: $r"
PLANTILLA="$(echo "$r" | grep -o '/plantillas/[0-9]*' | grep -o '[0-9]*$' || true)"
[ -n "$CLIENTE" ] && [ -n "$PLANTILLA" ] || { falla "no se han creado el cliente o la plantilla"; exit 1; }
enviar "/plantillas/$PLANTILLA/condiciones" 'texto=El presupuesto incluye dos rondas de revisiones.' > /dev/null
SERVICIO="$(curl -s -b "$COOKIES" "$BASE/servicios" | grep -o '/servicios/[0-9][0-9]*' | sed -n 1p | grep -o '[0-9]*$' || true)"

r="$(enviar /presupuestos "cliente_id=$CLIENTE" "plantilla_id=$PLANTILLA" "servicio_id=$SERVICIO")"; echo "  presupuesto: $r"
PRES="$(echo "$r" | grep -o '/presupuestos/[0-9]*' | grep -o '[0-9]*$' || true)"
r="$(enviar /propuestas "cliente_id=$CLIENTE" "plantilla_id=$PLANTILLA" 'habituales=1')"; echo "  propuesta: $r"
PROP="$(echo "$r" | grep -o '/propuestas/[0-9]*' | grep -o '[0-9]*$' || true)"
[ -n "$PRES" ] && [ -n "$PROP" ] || { falla "no se han creado el presupuesto o la propuesta"; exit 1; }
for p in "/clientes/$CLIENTE" "/plantillas/$PLANTILLA" "/presupuestos/$PRES" "/propuestas/$PROP" "/plantillas/$PLANTILLA/diseno?tipo=portada" "/plantillas/$PLANTILLA/diseno?tipo=precios" "/fuentes.css" \
         "/clientes/$CLIENTE/panel" "/presupuestos/$PRES/panel" "/propuestas/$PROP/panel" "/servicios/$SERVICIO/panel" "/proyectos?filtro=todos"; do
  c="$(codigo "$p")"
  if [ "$c" = 200 ]; then echo "  ok  $p"; else falla "$p da $c"; fi
done

echo "Importar contactos"
printf 'Nombre;NIF/CIF;Email;Población;Tipo de contacto\nCliente de prueba;B12345678;a@b.es;Cáceres;Cliente\nImprenta de prueba;B06999888;;Badajoz;Proveedor\n' > "$SALIDA/contactos.csv"
TOKEN="$(csrf /clientes/importar)"
r="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$COOKIES" -c "$COOKIES" --form-string "_csrf=$TOKEN" -F "archivo=@$SALIDA/contactos.csv;type=text/csv" "$BASE/clientes/importar")"
ARCHIVO="$(echo "$r" | grep -o 'archivo=[a-f0-9]*' | cut -d= -f2 || true)"
[ -n "$ARCHIVO" ] && echo "  ok  subido" || falla "subir CSV: $r"
c="$(codigo "/clientes/importar?archivo=$ARCHIVO")"; [ "$c" = 200 ] && echo "  ok  columnas" || falla "columnas da $c"
COLS=(columna[0]=nombre_comercial columna[1]=nif columna[2]=correo columna[3]=poblacion columna[4]=tipo_contacto)
rev="$(curl -s -b "$COOKIES" -c "$COOKIES" --data-urlencode "_csrf=$TOKEN" --data-urlencode "archivo=$ARCHIVO" $(printf -- '--data-urlencode %s ' "${COLS[@]}") "$BASE/clientes/importar/revisar")"
case "$rev" in *'Ya existe'*) echo "  ok  duplicado detectado";; *) falla "no detecta el duplicado por NIF";; esac
r="$(enviar /clientes/importar/confirmar "archivo=$ARCHIVO" "${COLS[@]}" 'accion[2]=actualizar')"
case "$r" in 303*/clientes) echo "  ok  importado";; *) falla "importar: $r";; esac
lista="$(curl -s -b "$COOKIES" "$BASE/clientes")"
case "$lista" in *'Imprenta de prueba'*) echo "  ok  el proveedor sale en la lista";; *) falla "el contacto importado no sale";; esac

echo "Catálogo y presupuesto"
TOKEN="$(csrf /servicios)"
TIPO="$(curl -s -b "$COOKIES" "$BASE/servicios" | sed -n 's/.*id="ns-tipo" name="tipo_proyecto_id" required><option value="\([0-9]*\)".*/\1/p' | sed -n 1p)"
r="$(enviar /servicios 'nombre=Alquiler de estudio' "tipo_proyecto_id=$TIPO" 'codigo=alq' 'precio=80' 'unidad=h')"
ALQ="$(echo "$r" | grep -o '/servicios/[0-9]*' | grep -o '[0-9]*$' || true)"
[ -n "$ALQ" ] && echo "  ok  servicio solo venta" || falla "crear servicio: $r"
ficha="$(curl -s -b "$COOKIES" "$BASE/servicios/$ALQ")"
case "$ficha" in *'@ALQ'*'Solo venta'*) echo "  ok  código en mayúsculas y «Solo venta»";; *) falla "la ficha del servicio no muestra código o «Solo venta»";; esac
TOKEN="$(csrf "/presupuestos/$PRES")"
L1="$(curl -s -b "$COOKIES" "$BASE/presupuestos/$PRES" | sed -n 's/.*name="lineas\[\([0-9]*\)\]\[id\]".*/\1/p' | sed -n 1p)"
r="$(enviar "/presupuestos/$PRES" 'lineas_enviadas=1' "fecha=$(date +%Y-%m-%d)" "vencimiento=$(date -d '+15 days' +%Y-%m-%d)" 'plan_pago=dos_pagos' 'pago_inicial_pct=40' \
  "lineas[$L1][id]=$L1" "lineas[$L1][servicio_id]=$SERVICIO" "lineas[$L1][descripcion]=Logotipo" "lineas[$L1][precio]=600" "lineas[$L1][cantidad]=1" "lineas[$L1][descuento_pct]=10" \
  'lineas[n1][id]=0' 'lineas[n1][servicio_id]=' 'lineas[n1][descripcion]=Montaje del stand' 'lineas[n1][calculadora]=1' 'lineas[n1][personas]=2' 'lineas[n1][horas]=3' 'lineas[n1][precio_hora]=40' 'lineas[n1][cantidad]=1' \
  'lineas[n2][id]=0' "lineas[n2][servicio_id]=$ALQ" 'lineas[n2][descripcion]=Alquiler de estudio' 'lineas[n2][precio]=80' 'lineas[n2][cantidad]=4' 'lineas[n2][unidad]=h' \
  'lineas[n3][id]=0' 'lineas[n3][descripcion]=' \
  'texto_inicio=Gracias por contar con nosotros.' 'mostrar_inicio=1' 'observaciones=No incluye impresión.' 'mostrar_final=1' 'etiquetas=feria, stand' 'nota_interna=Llamar el lunes')"
case "$r" in 303*"/presupuestos/$PRES") echo "  ok  guardado";; *) falla "guardar presupuesto: $r";; esac
ficha="$(curl -s -b "$COOKIES" "$BASE/presupuestos/$PRES")"
case "$ficha" in *'1.100 €'*) echo "  ok  total con descuento por línea y calculadora";; *) falla "el total no es 1.100 €";; esac
n="$(printf '%s' "$ficha" | grep -o 'name="lineas\[[0-9]*\]\[id\]"' | wc -l)"; [ "$n" = 3 ] && echo "  ok  la línea vacía no se guarda" || falla "hay $n líneas en vez de 3"
case "$ficha" in *'Validez: <span data-validez>15</span>'*) echo "  ok  validez desde el vencimiento";; *) falla "la validez no sale del vencimiento";; esac
LIBRE="$(printf '%s' "$ficha" | sed -n 's/.*name="lineas\[\([0-9]*\)\]\[servicio_id\]" value="".*/\1/p' | sed -n 1p)"
lista="$(curl -s -b "$COOKIES" "$BASE/presupuestos")"
case "$lista" in *'data-f-etiqueta="feria|stand"'*) echo "  ok  etiquetas en la lista";; *) falla "las etiquetas no salen en la lista";; esac
TOKEN="$(csrf "/presupuestos/$PRES/aceptar")"
r="$(enviar "/presupuestos/$PRES/aceptar")"
case "$r" in 303*"/proyectos/nuevo?presupuesto=$PRES") echo "  ok  aceptado";; *) falla "aceptar: $r";; esac
c="$(codigo "/proyectos/nuevo?presupuesto=$PRES")"; [ "$c" = 200 ] && echo "  ok  paso 1 desde el presupuesto" || falla "paso 1 da $c"
TOKEN="$(csrf "/proyectos/nuevo?presupuesto=$PRES")"
paso2="$(curl -s -b "$COOKIES" -c "$COOKIES" --data-urlencode "_csrf=$TOKEN" --data-urlencode 'nombre=Feria' --data-urlencode "cliente_id=$CLIENTE" --data-urlencode "servicios[]=$SERVICIO" --data-urlencode "servicios[]=$ALQ" \
  --data-urlencode 'origen_tipo=presupuesto' --data-urlencode "origen_id=$PRES" "$BASE/proyectos/nuevo")"
case "$paso2" in *'Conceptos libres del presupuesto'*'Montaje del stand'*) echo "  ok  el paso 2 pregunta por la línea libre";; *) falla "el paso 2 no muestra la línea libre";; esac
r="$(enviar /proyectos 'paso=2' 'nombre=Feria' "cliente_id=$CLIENTE" "servicios[]=$SERVICIO" "servicios[]=$ALQ" 'origen_tipo=presupuesto' "origen_id=$PRES" \
  "libre[$LIBRE][crear]=1" "libre[$LIBRE][horas]=6" "libre[$LIBRE][tipo]=0")"
PROY="$(echo "$r" | grep -o '/proyectos/[0-9]*' | grep -o '[0-9]*$' || true)"
[ -n "$PROY" ] && echo "  ok  proyecto creado" || falla "crear proyecto: $r"
proy="$(curl -s -b "$COOKIES" "$BASE/proyectos/$PROY")"
case "$proy" in *'Montaje del stand'*) echo "  ok  la línea libre es una tarea";; *) falla "no se ha creado la tarea de la línea libre";; esac

echo "Proyectos (fase 4)"
nuevo="$(curl -s -b "$COOKIES" "$BASE/proyectos/nuevo")"
case "$nuevo" in *'Proyecto en blanco'*'tipo-tarjeta'*) echo "  ok  empieza eligiendo";; *) falla "no sale «Empieza eligiendo»";; esac
TIPO="$(printf '%s' "$nuevo" | grep -o '/proyectos/nuevo?tipo=[0-9]*' | sed -n 1p | grep -o '[0-9]*$')"
case "$(curl -s -b "$COOKIES" "$BASE/proyectos/nuevo?tipo=$TIPO")" in *'Paso 1 de 2'*'servicio-previa'*) echo "  ok  paso 1 con la ficha previa del tipo";; *) falla "el paso 1 del tipo no sale";; esac
TOKEN="$(csrf '/proyectos/nuevo?blanco=1')"
r="$(enviar /proyectos/blanco 'nombre=Mochilas' "tipo_proyecto_id=$TIPO")"
BLANCO="$(echo "$r" | grep -o '/proyectos/[0-9]*/biblioteca' | grep -o '[0-9][0-9]*' || true)"
[ -n "$BLANCO" ] && echo "  ok  proyecto en blanco creado" || falla "crear en blanco: $r"
bib="$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO/biblioteca")"
PT="$(printf '%s' "$bib" | sed -n 's/.*name="tareas\[\]" value="\([0-9]*\)".*/\1/p' | sed -n 1p)"
[ -n "$PT" ] && echo "  ok  biblioteca con tareas" || falla "la biblioteca está vacía"
r="$(enviar "/proyectos/$BLANCO/biblioteca" "tareas[]=$PT" "horas[$PT]=2" 'nuevas[0][nombre]=Diseño de la etiqueta' 'nuevas[0][horas]=3' 'nuevas[1][nombre]=')"
case "$r" in 303*"/proyectos/$BLANCO#lista") echo "  ok  tareas añadidas";; *) falla "añadir de la biblioteca: $r";; esac
ficha="$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO")"
n="$(printf '%s' "$ficha" | grep -o 'class="tarea-fila ' | wc -l)"; [ "$n" = 2 ] && echo "  ok  dos tareas en la lista" || falla "hay $n tareas en vez de 2"
case "$ficha" in *'Diseño de la etiqueta'*'data-pestana="tablero"'*'data-pestana="resumen"'*'data-pestana="archivos"'*'data-pestana="notas"'*'data-pestana="configuracion"'*) echo "  ok  ficha con pestañas";; *) falla "faltan pestañas o la tarea nueva";; esac
TOKEN="$(csrf "/proyectos/$BLANCO")"
printf 'Boceto\n' > "$SALIDA/boceto.txt"; printf 'Otro\n' > "$SALIDA/boceto2.txt"
r="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$COOKIES" -c "$COOKIES" --form-string "_csrf=$TOKEN" --form-string 'carpeta=Bocetos' \
  -F "archivo[]=@$SALIDA/boceto.txt" -F "archivo[]=@$SALIDA/boceto2.txt" "$BASE/proyectos/$BLANCO/archivos")"
case "$r" in 303*"/proyectos/$BLANCO#archivos") echo "  ok  archivos subidos";; *) falla "subir archivos: $r";; esac
r="$(enviar "/proyectos/$BLANCO/notas" 'texto=Tonos tierra')"
case "$r" in 303*"/proyectos/$BLANCO#notas") echo "  ok  nota sin cliente";; *) falla "nota del proyecto: $r";; esac
ficha="$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO")"
case "$ficha" in *'Archivos (2)'*'Notas (1)'*'Bocetos'*'Tonos tierra'*) echo "  ok  archivos en su carpeta y nota";; *) falla "no salen los archivos o la nota";; esac
DOC="$(printf '%s' "$ficha" | grep -o '/documentos/[0-9]*/descargar' | sed -n 1p)"
[ "$(codigo "$DOC")" = 200 ] && echo "  ok  descarga de un archivo sin cliente" || falla "no se descarga $DOC"
case "$(curl -s -b "$COOKIES" "$BASE/proyectos?vista=general")" in *'general__fila'*'Mochilas'*) echo "  ok  vista general";; *) falla "la vista general no sale";; esac
echo "Tareas como ClickUp (fase 5)"
TAREA="$(printf '%s' "$ficha" | grep -o '/tareas/[0-9]*"' | sed -n 1p | grep -o '[0-9][0-9]*')"
TOKEN="$(csrf "/tareas/$TAREA")"
r="$(enviar "/tareas/$TAREA/hijas" 'nombre=Boceto' 'horas=2')"
case "$r" in 303*"/tareas/$TAREA#subtareas") echo "  ok  subtarea creada";; *) falla "crear subtarea: $r";; esac
r="$(enviar "/tareas/$TAREA/checklists" 'titulo=Entregables')"
case "$r" in 303*"/tareas/$TAREA#checklists") echo "  ok  checklist creado";; *) falla "crear checklist: $r";; esac
CL="$(curl -s -b "$COOKIES" "$BASE/tareas/$TAREA" | grep -o 'name="checklist_id" value="[0-9]*"' | tail -1 | grep -o '[0-9][0-9]*')"
r="$(enviar "/tareas/$TAREA/subtareas" 'texto=Logo en vectores' "checklist_id=$CL")"
case "$r" in 303*"#checklists") echo "  ok  elemento del checklist";; *) falla "elemento del checklist: $r";; esac
r="$(enviar "/tareas/$TAREA/comentarios" 'texto=El cliente quiere verde')"
case "$r" in 303*"#comentarios") echo "  ok  comentario";; *) falla "comentario: $r";; esac
ft="$(curl -s -b "$COOKIES" "$BASE/tareas/$TAREA")"
case "$ft" in *'ficha-rejilla'*'Boceto'*'Entregables'*'Logo en vectores'*'El cliente quiere verde'*) echo "  ok  ficha de la tarea con subtareas, checklist y comentarios";; *) falla "a la ficha de la tarea le falta algo";; esac
case "$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO")" in *'Comentarios (1)'*'tarea-fila--hija'*) echo "  ok  la subtarea cuelga de su madre en la lista";; *) falla "la subtarea no sale anidada";; esac

echo "Configuración del proyecto (fase 6)"
TOKEN="$(csrf "/proyectos/$BLANCO")"
r="$(enviar "/proyectos/$BLANCO/estados" 'bloque=en_curso' 'nombre=Diseñando' 'color=2')"
case "$r" in 303*"#estados") echo "  ok  estado propio";; *) falla "estado propio: $r";; esac
r="$(enviar "/proyectos/$BLANCO/coste" 'coste_hora=25')"
case "$r" in 303*"#facturacion") echo "  ok  coste por hora";; *) falla "coste por hora: $r";; esac
r="$(enviar "/proyectos/$BLANCO/gastos" 'concepto=Imprenta' 'importe=120,50')"
case "$r" in 303*"#facturacion") echo "  ok  gasto";; *) falla "gasto: $r";; esac
fp="$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO")"
case "$fp" in *'Diseñando'*'Rentabilidad'*'Imprenta'*) echo "  ok  tablero con estado propio y facturación";; *) falla "no salen el estado o la facturación";; esac

echo "Pausas (fase 7)"
r="$(enviar "/proyectos/$BLANCO/pausa" 'ambito=proyecto' 'motivo=revision' 'nota=Esperando el visto bueno')"
case "$r" in 303*"#pausas") echo "  ok  proyecto en pausa";; *) falla "pausar: $r";; esac
case "$(curl -s -b "$COOKIES" "$BASE/")" in *'id="en-pausa"'*'Mochilas'*'Esperando el visto bueno'*) echo "  ok  sale en Hoy, en «En pausa»";; *) falla "no sale en Hoy";; esac
case "$(curl -s -b "$COOKIES" "$BASE/tareas/$TAREA")" in *'aviso-pausa'*) echo "  ok  aviso en la ficha de la tarea";; *) falla "la tarea no avisa de la pausa";; esac
r="$(enviar "/proyectos/$BLANCO/reanudar")"
case "$r" in 303*"#pausas") echo "  ok  reanudado";; *) falla "reanudar: $r";; esac
case "$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO")" in *'Pausas anteriores (1)'*) echo "  ok  historial de pausas";; *) falla "no sale el historial";; esac

echo "Formularios (fase 8)"
TOKEN="$(csrf /formularios)"
r="$(enviar /formularios 'nombre=Briefing de etiqueta' 'enlace=https://acrobat.adobe.com/id/urn:aaid:sc:EU:prueba' 'tipo_proyecto_id=' 'descripcion=Gustos y referencias')"
case "$r" in 303*/formularios) echo "  ok  formulario en la biblioteca";; *) falla "crear formulario: $r";; esac
case "$(curl -s -b "$COOKIES" "$BASE/formularios")" in *'Briefing de etiqueta'*'data-copiar="https://acrobat.adobe.com/id/urn:aaid:sc:EU:prueba"'*) echo "  ok  biblioteca con «Copiar enlace»";; *) falla "no sale en la biblioteca";; esac
FID="$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO" | grep -o 'name="formularios\[\]" value="[0-9]*' | sed -n 1p | grep -o '[0-9]*$')"
[ -n "$FID" ] && echo "  ok  se sugiere en el proyecto" || falla "no se sugiere en el proyecto"
TOKEN="$(csrf "/proyectos/$BLANCO")"
r="$(enviar "/proyectos/$BLANCO/formularios" "formularios[]=$FID")"
case "$r" in 303*"#formularios") echo "  ok  añadido al proyecto";; *) falla "añadir al proyecto: $r";; esac
PF="$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO" | grep -o '/proyecto-formularios/[0-9]*/estado' | sed -n 1p | grep -o '[0-9][0-9]*')"
r="$(enviar "/proyecto-formularios/$PF/estado" 'estado=enviado')"
case "$r" in 303*"#formularios") echo "  ok  marcado como enviado";; *) falla "marcar enviado: $r";; esac
printf '%%PDF-1.4\n%%%%EOF\n' > "$SALIDA/respuesta.pdf"
r="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -b "$COOKIES" -c "$COOKIES" --form-string "_csrf=$TOKEN" -F "archivo[]=@$SALIDA/respuesta.pdf;type=application/pdf" "$BASE/proyecto-formularios/$PF/respuesta")"
case "$r" in 303*"#formularios") echo "  ok  respuesta subida";; *) falla "subir respuesta: $r";; esac
case "$(curl -s -b "$COOKIES" "$BASE/proyectos/$BLANCO")" in *'Formularios (1/1)'*'Respuesta · Briefing de etiqueta'*) echo "  ok  recibido y respuesta en Archivos";; *) falla "la respuesta no sale";; esac

r="$(enviar "/proyectos/$BLANCO/borrar")"
case "$r" in 303*) echo "  ok  borrado";; *) falla "borrar: $r";; esac
[ "$(codigo "$DOC")" = 404 ] && echo "  ok  sus archivos se van con él" || falla "el archivo sigue tras borrar"

echo "PDF"
pdf() {
  local ruta="$1" archivo="$2"
  curl -s -b "$COOKIES" -o "$SALIDA/$archivo" "$BASE$ruta"
  if head -c 5 "$SALIDA/$archivo" | grep -q '%PDF-'; then echo "  ok  $archivo ($(wc -c < "$SALIDA/$archivo") bytes)"; else falla "$archivo no es un PDF"; fi
}
pdf "/presupuestos/$PRES/pdf" presupuesto.pdf
pdf "/propuestas/$PROP/pdf" propuesta.pdf
pdf "/plantillas/$PLANTILLA/ejemplo" ejemplo-presupuesto.pdf
pdf "/plantillas/$PLANTILLA/ejemplo?formato=16:9" ejemplo-propuesta.pdf

echo "Diseño de páginas"
TOKEN="$(csrf "/plantillas/$PLANTILLA/diseno?tipo=portada")"
r="$(enviar "/plantillas/$PLANTILLA/diseno" 'tipo=portada' 'diseno={"fondo":{"color":"secundario","imagen":""},"elementos":[{"clase":"forma","x":0,"y":0,"w":960,"h":80,"relleno":"principal"},{"clase":"hueco","campo":"titulo","x":64,"y":200,"w":800,"h":100,"tam":40,"negrita":true},{"clase":"texto","texto":"Propuesta","x":64,"y":20,"w":400,"h":40,"color":"fondo"}]}')"
case "$r" in 303*diseno*) echo "  ok  diseño guardado";; *) falla "guardar diseño: $r";; esac
pdf "/plantillas/$PLANTILLA/diseno/pdf?tipo=portada" diseno-portada.pdf
pdf "/propuestas/$PROP/pdf" propuesta-con-diseno.pdf

if [ "$fallos" -gt 0 ]; then echo; echo "$fallos fallos"; exit 1; fi
echo; echo "Todo bien"
