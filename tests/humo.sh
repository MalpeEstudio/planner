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
         /presupuestos /presupuestos/nuevo /propuestas /propuestas/nueva /plantillas /perfil /ajustes /tipos-tarea /servicios; do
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
