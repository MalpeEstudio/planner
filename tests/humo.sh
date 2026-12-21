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
