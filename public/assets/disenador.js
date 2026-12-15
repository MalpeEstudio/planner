// Planner · editor de diseño de páginas de propuesta (solo en Plantillas → Diseño de páginas).
// El lienzo mide 960 × 540 pt, como el PDF. Se guarda todo el diseño de una vez con el formulario.
(function () {
  'use strict';

  var raiz = document.querySelector('[data-disenador]');
  var fuenteDatos = document.getElementById('datos-disenador');
  if (!raiz || !fuenteDatos) return;

  var D = JSON.parse(fuenteDatos.textContent);
  var ANCHO = D.lienzo[0];
  var ALTO = D.lienzo[1];
  var diseno = JSON.parse(JSON.stringify(D.diseno));
  var sel = -1;
  var cambios = false;

  var lienzo = raiz.querySelector('[data-lienzo]');
  var panel = raiz.querySelector('[data-panel]');
  var capas = raiz.querySelector('[data-capas]');
  var selHueco = raiz.querySelector('[data-nuevo-hueco]');
  var form = document.querySelector('[data-form-diseno]');
  var huecosImagen = D.huecosImagen || [];

  function esHuecoImagen(el) {
    return el.clase === 'hueco' && huecosImagen.indexOf(el.campo) !== -1;
  }
  var avisoCambios = document.querySelector('[data-sin-guardar]');

  /* ---------- Utilidades ---------- */

  function crear(etiqueta, clase, texto) {
    var n = document.createElement(etiqueta);
    if (clase) n.className = clase;
    if (texto !== undefined) n.textContent = texto;
    return n;
  }

  function escala() {
    return lienzo.clientWidth / ANCHO;
  }

  function color(valor) {
    if (!valor) return '';
    return D.colores[valor] || valor;
  }

  function familia(clave) {
    var real = clave === 'titulos' || clave === 'texto' ? D.fuentesPlantilla[clave] : clave;
    return "'pl-" + real + "', Helvetica, Arial, sans-serif";
  }

  function redondear(v) {
    return Math.round(v * 10) / 10;
  }

  function marcarCambios() {
    cambios = true;
    if (avisoCambios) avisoCambios.hidden = false;
  }

  function nombreElemento(el) {
    if (el.clase === 'hueco') return D.huecos[el.campo] || el.campo;
    if (el.clase === 'texto') return 'Texto: ' + (el.texto.split('\n')[0].slice(0, 30) || '(vacío)');
    if (el.clase === 'imagen') {
      var im = imagenPorId(el.imagen);
      return 'Imagen: ' + (im ? im.nombre : '?');
    }
    return D.clases[el.clase];
  }

  function imagenPorId(id) {
    for (var i = 0; i < D.imagenes.length; i++) {
      if (D.imagenes[i].id === Number(id)) return D.imagenes[i];
    }
    return null;
  }

  function hayHueco(campo) {
    return diseno.elementos.some(function (e) { return e.clase === 'hueco' && e.campo === campo; });
  }

  /* ---------- Dibujo del lienzo ---------- */

  function aplicarCaja(n, el, s) {
    n.style.left = (el.x / ANCHO * 100) + '%';
    n.style.top = (el.y / ALTO * 100) + '%';
    n.style.width = (el.w / ANCHO * 100) + '%';
    n.style.height = (el.h / ALTO * 100) + '%';
    n.style.backgroundColor = el.clase === 'forma' && el.relleno ? color(el.relleno) : '';
    n.style.borderRadius = el.radio > 0 ? Math.min(el.radio, Math.min(el.w, el.h) / 2) * s + 'px' : '';
    n.style.border = el.borde > 0 ? (el.borde * s) + 'px solid ' + color(el.borde_color) : '';
    n.style.opacity = el.opacidad < 100 ? String(el.opacidad / 100) : '';
  }

  function aplicarTexto(n, el, s) {
    n.style.fontFamily = familia(el.fuente);
    n.style.fontSize = (el.tam * s) + 'px';
    n.style.lineHeight = String(el.interlineado);
    n.style.color = color(el.color);
    n.style.fontWeight = el.negrita ? '700' : '400';
    n.style.fontStyle = el.cursiva ? 'italic' : 'normal';
    n.style.textTransform = el.mayus ? 'uppercase' : 'none';
    n.style.textAlign = el.alinear;
    n.style.letterSpacing = el.espaciado ? (el.espaciado * s) + 'px' : '';
    n.style.justifyContent = el.vertical === 'middle' ? 'center' : (el.vertical === 'bottom' ? 'flex-end' : 'flex-start');
  }

  function contenido(n, el) {
    if (el.clase === 'forma') return;
    if (el.clase === 'imagen' || el.clase === 'logo') {
      var url = '';
      if (el.clase === 'imagen') {
        var im = imagenPorId(el.imagen);
        url = im ? im.url : '';
      } else {
        url = D.logos[el.version || D.logoPlantilla] || '';
      }
      if (!url) {
        n.appendChild(crear('span', 'lz-vacio', el.clase === 'logo' ? 'Logo (no subido o «Sin logo»)' : 'Imagen'));
        return;
      }
      var img = crear('img');
      img.src = url;
      img.alt = '';
      img.draggable = false;
      img.style.objectFit = el.ajuste === 'cubrir' && el.clase === 'imagen' ? 'cover' : 'contain';
      var h = el.alinear === 'left' ? 'left' : (el.alinear === 'right' ? 'right' : 'center');
      var v = el.vertical === 'top' ? 'top' : (el.vertical === 'bottom' ? 'bottom' : 'center');
      img.style.objectPosition = h + ' ' + v;
      n.appendChild(img);
      return;
    }
    var texto;
    if (el.clase === 'texto') {
      texto = el.texto;
    } else if (D.complejos.indexOf(el.campo) !== -1 || esHuecoImagen(el)) {
      var caja = crear('span', 'lz-complejo' + (esHuecoImagen(el) ? ' lz-complejo--imagen' : ''), D.huecos[el.campo]);
      n.appendChild(caja);
      return;
    } else {
      texto = D.muestras[el.campo] || '';
      if (texto === '') {
        n.appendChild(crear('span', 'lz-vacio', D.huecos[el.campo]));
        return;
      }
      texto = (el.prefijo || '') + texto;
    }
    n.appendChild(crear('div', 'lz-texto', texto));
  }

  function dibujar() {
    var s = escala();
    lienzo.textContent = '';
    lienzo.style.backgroundColor = color(diseno.fondo.color) || '#FFFFFF';
    var fondo = '';
    if (diseno.fondo.imagen === 'general') {
      fondo = D.fondoGeneral;
    } else if (diseno.fondo.imagen) {
      var im = imagenPorId(diseno.fondo.imagen);
      fondo = im ? im.url : '';
    }
    lienzo.style.backgroundImage = fondo ? 'url("' + fondo + '")' : '';
    diseno.elementos.forEach(function (el, i) {
      var n = crear('div', 'lz-el lz-el--' + el.clase + (i === sel ? ' lz-el--sel' : ''));
      n.setAttribute('data-i', String(i));
      aplicarCaja(n, el, s);
      if (el.clase === 'hueco' || el.clase === 'texto') aplicarTexto(n, el, s);
      contenido(n, el);
      if (el.clase === 'hueco') n.appendChild(crear('span', 'lz-etiqueta', D.huecos[el.campo]));
      if (i === sel) {
        var asa = crear('span', 'lz-asa');
        asa.setAttribute('data-asa', '1');
        n.appendChild(asa);
      }
      lienzo.appendChild(n);
    });
    dibujarCapas();
  }

  function dibujarCapas() {
    capas.textContent = '';
    for (var i = diseno.elementos.length - 1; i >= 0; i--) {
      var li = crear('li');
      var b = crear('button', 'capa' + (i === sel ? ' capa--sel' : ''), nombreElemento(diseno.elementos[i]));
      b.type = 'button';
      b.setAttribute('data-capa', String(i));
      if (i === sel) b.setAttribute('aria-current', 'true');
      li.appendChild(b);
      capas.appendChild(li);
    }
    if (!diseno.elementos.length) capas.appendChild(crear('li', 'vacio', 'La página no tiene elementos.'));
  }

  function rellenarSelectorHuecos() {
    selHueco.textContent = '';
    Object.keys(D.huecos).forEach(function (campo) {
      var o = crear('option', '', D.huecos[campo]);
      o.value = campo;
      if ((D.huecosTipo.indexOf(campo) !== -1 || huecosImagen.indexOf(campo) !== -1) && hayHueco(campo)) {
        o.disabled = true;
        o.textContent += ' (ya está)';
      }
      selHueco.appendChild(o);
    });
    var libre = selHueco.querySelector('option:not([disabled])');
    if (libre) libre.selected = true;
  }

  /* ---------- Panel de propiedades ---------- */

  function campo(etiqueta, control, ancho) {
    var c = crear('div', 'campo' + (ancho ? ' campo--' + ancho : ''));
    var id = 'dz-' + Math.random().toString(36).slice(2, 8);
    var l = crear('label', '', etiqueta);
    l.htmlFor = id;
    control.id = id;
    c.appendChild(l);
    c.appendChild(control);
    return c;
  }

  function numero(valor, paso, alCambiar, min, max) {
    var i = crear('input');
    i.type = 'number';
    i.step = String(paso);
    if (min !== undefined) i.min = String(min);
    if (max !== undefined) i.max = String(max);
    i.value = String(valor);
    i.addEventListener('input', function () {
      if (i.value === '' || isNaN(Number(i.value))) return;
      alCambiar(Number(i.value));
    });
    return i;
  }

  function lista(opciones, valor, alCambiar) {
    var s = crear('select');
    Object.keys(opciones).forEach(function (k) {
      var o = crear('option', '', opciones[k]);
      o.value = k;
      if (String(k) === String(valor)) o.selected = true;
      s.appendChild(o);
    });
    s.addEventListener('change', function () { alCambiar(s.value); });
    return s;
  }

  function casilla(etiqueta, valor, alCambiar) {
    var l = crear('label', 'casilla-linea');
    var i = crear('input');
    i.type = 'checkbox';
    i.checked = !!valor;
    i.addEventListener('change', function () { alCambiar(i.checked); });
    l.appendChild(i);
    l.appendChild(document.createTextNode(' ' + etiqueta));
    return l;
  }

  // Color: uno de la plantilla o uno propio. permitirNinguno añade «Sin color».
  function selectorColor(etiqueta, valor, permitirNinguno, alCambiar, textoNinguno) {
    var c = crear('div', 'campo campo--color');
    var id = 'dz-' + Math.random().toString(36).slice(2, 8);
    var l = crear('label', '', etiqueta);
    l.htmlFor = id;
    var fila = crear('div', 'color-fila');
    var s = crear('select');
    s.id = id;
    var opciones = {};
    if (permitirNinguno) opciones[''] = textoNinguno || 'Sin color';
    Object.keys(D.nombresColores).forEach(function (k) { opciones[k] = D.nombresColores[k] + ' (plantilla)'; });
    opciones.otro = 'Otro…';
    var esPropio = valor && !D.colores[valor];
    Object.keys(opciones).forEach(function (k) {
      var o = crear('option', '', opciones[k]);
      o.value = k;
      if ((esPropio && k === 'otro') || (!esPropio && k === (valor || ''))) o.selected = true;
      s.appendChild(o);
    });
    var muestra = crear('input');
    muestra.type = 'color';
    muestra.setAttribute('aria-label', etiqueta + ': color propio');
    muestra.value = (color(valor) || '#000000').toLowerCase();
    muestra.hidden = !esPropio;
    s.addEventListener('change', function () {
      if (s.value === 'otro') {
        muestra.hidden = false;
        alCambiar(muestra.value.toUpperCase());
      } else {
        muestra.hidden = true;
        alCambiar(s.value);
      }
    });
    muestra.addEventListener('input', function () { alCambiar(muestra.value.toUpperCase()); });
    fila.appendChild(s);
    fila.appendChild(muestra);
    c.appendChild(l);
    c.appendChild(fila);
    return c;
  }

  function grupo(titulo) {
    var f = crear('fieldset', 'panel-grupo');
    f.appendChild(crear('legend', '', titulo));
    return f;
  }

  function cambiar(clave, valor) {
    if (sel < 0) return;
    diseno.elementos[sel][clave] = valor;
    marcarCambios();
    dibujar();
  }

  function panelFondo() {
    panel.appendChild(crear('h2', '', 'Fondo de la página'));
    panel.appendChild(selectorColor('Color', diseno.fondo.color, false, function (v) {
      diseno.fondo.color = v;
      marcarCambios();
      dibujar();
    }));
    var opciones = { '': 'Sin imagen' };
    if (D.fondoGeneral) opciones.general = 'Imagen de fondo general de la plantilla';
    D.imagenes.forEach(function (im) { opciones[String(im.id)] = im.nombre; });
    panel.appendChild(campo('Imagen de fondo', lista(opciones, diseno.fondo.imagen, function (v) {
      diseno.fondo.imagen = v;
      marcarCambios();
      dibujar();
    })));
    var ayuda = crear('p', 'ayuda', 'La imagen ocupa toda la página y se recorta si no es 16:9. Las imágenes se suben más abajo, en «Imágenes de la plantilla».');
    panel.appendChild(ayuda);

    panel.appendChild(crear('h2', '', 'Contenido de esta página'));
    var ul = crear('ul', 'lista-huecos');
    D.huecosTipo.forEach(function (campo) {
      var esta = hayHueco(campo);
      var li = crear('li', esta ? 'esta' : 'falta', (esta ? '✓ ' : '✗ ') + D.huecos[campo] + (esta ? '' : ' (falta: no saldrá en el PDF)'));
      ul.appendChild(li);
    });
    panel.appendChild(ul);
    panel.appendChild(crear('p', 'ayuda', 'Pulsa un elemento del lienzo para cambiarlo.'));
  }

  function panelElemento() {
    var el = diseno.elementos[sel];
    panel.appendChild(crear('h2', '', nombreElemento(el)));
    if (esHuecoImagen(el)) {
      panel.appendChild(crear('p', 'ayuda', 'Aquí va una imagen que subes en cada propuesta, en la página de este tipo: la ' + el.campo.slice(6) + '.ª que subas. Si la página no tiene esa imagen, no sale nada.'));
    } else if (el.clase === 'hueco') {
      var ayudaHueco = D.complejos.indexOf(el.campo) !== -1
        ? 'Aquí va el contenido de cada propuesta. El tamaño de letra es la base: títulos y notas se ajustan a partir de él.'
        : 'Aquí va el contenido de cada propuesta. En el lienzo se ve un texto de ejemplo.';
      panel.appendChild(crear('p', 'ayuda', ayudaHueco));
    }

    var pos = grupo('Posición y tamaño (pt)');
    var rej = crear('div', 'rejilla-panel');
    rej.appendChild(campo('X', numero(el.x, 1, function (v) { cambiar('x', v); }), 'corto'));
    rej.appendChild(campo('Y', numero(el.y, 1, function (v) { cambiar('y', v); }), 'corto'));
    rej.appendChild(campo('Ancho', numero(el.w, 1, function (v) { cambiar('w', Math.max(2, v)); }, 2), 'corto'));
    rej.appendChild(campo('Alto', numero(el.h, 1, function (v) { cambiar('h', Math.max(2, v)); }, 2), 'corto'));
    pos.appendChild(rej);
    panel.appendChild(pos);

    if (el.clase === 'texto' || (el.clase === 'hueco' && !esHuecoImagen(el))) {
      var t = grupo('Texto');
      if (el.clase === 'texto') {
        var area = crear('textarea');
        area.rows = 3;
        area.value = el.texto;
        area.addEventListener('input', function () { cambiar('texto', area.value); });
        t.appendChild(campo('Texto', area));
      } else if (D.complejos.indexOf(el.campo) === -1) {
        var pre = crear('input');
        pre.type = 'text';
        pre.maxLength = 60;
        pre.value = el.prefijo || '';
        pre.placeholder = 'Por ejemplo: «Para »';
        pre.addEventListener('input', function () { cambiar('prefijo', pre.value); });
        t.appendChild(campo('Texto delante', pre));
      }
      t.appendChild(campo('Tipografía', lista(D.fuentes, el.fuente, function (v) { cambiar('fuente', v); })));
      var r2 = crear('div', 'rejilla-panel');
      r2.appendChild(campo('Tamaño (pt)', numero(el.tam, 0.5, function (v) { cambiar('tam', v); }, 4, 200), 'corto'));
      r2.appendChild(campo('Interlineado', numero(el.interlineado, 0.05, function (v) { cambiar('interlineado', v); }, 0.8, 3), 'corto'));
      r2.appendChild(campo('Espacio entre letras', numero(el.espaciado, 0.1, function (v) { cambiar('espaciado', v); }, -5, 30), 'corto'));
      t.appendChild(r2);
      t.appendChild(selectorColor('Color del texto', el.color, false, function (v) { cambiar('color', v); }));
      var marcas = crear('div', 'casillas-panel');
      marcas.appendChild(casilla('Negrita', el.negrita, function (v) { cambiar('negrita', v); }));
      marcas.appendChild(casilla('Cursiva', el.cursiva, function (v) { cambiar('cursiva', v); }));
      marcas.appendChild(casilla('Mayúsculas', el.mayus, function (v) { cambiar('mayus', v); }));
      t.appendChild(marcas);
      if (['servicios', 'columnas', 'fases'].indexOf(el.campo) !== -1) {
        var tits = crear('fieldset', 'subgrupo-panel');
        tits.appendChild(crear('legend', '', el.campo === 'fases' ? 'Nombre de cada fase' : 'Título de cada columna'));
        tits.appendChild(selectorColor('Color', el.tit_color || '', true, function (v) { cambiar('tit_color', v); }, 'Igual que el texto'));
        var rt = crear('div', 'rejilla-panel');
        rt.appendChild(campo('Tamaño (pt, 0 = automático)', numero(el.tit_tam || 0, 0.5, function (v) { cambiar('tit_tam', Math.max(0, v)); }, 0, 200), 'corto'));
        tits.appendChild(rt);
        tits.appendChild(casilla('Negrita', el.tit_negrita !== false, function (v) { cambiar('tit_negrita', v); }));
        t.appendChild(tits);
      }
      var r3 = crear('div', 'rejilla-panel');
      r3.appendChild(campo('Alineación', lista(D.alineaciones, el.alinear, function (v) { cambiar('alinear', v); })));
      r3.appendChild(campo('Vertical', lista(D.verticales, el.vertical, function (v) { cambiar('vertical', v); })));
      t.appendChild(r3);
      panel.appendChild(t);
    }

    if (el.clase === 'imagen' || el.clase === 'logo' || esHuecoImagen(el)) {
      var g = grupo(el.clase === 'logo' ? 'Logo' : 'Imagen');
      if (esHuecoImagen(el)) {
        g.appendChild(campo('Ajuste', lista(D.ajustes, el.ajuste, function (v) { cambiar('ajuste', v); })));
      } else if (el.clase === 'imagen') {
        var ops = {};
        D.imagenes.forEach(function (im) { ops[String(im.id)] = im.nombre; });
        g.appendChild(campo('Imagen', lista(ops, el.imagen, function (v) { cambiar('imagen', Number(v)); })));
        g.appendChild(campo('Ajuste', lista(D.ajustes, el.ajuste, function (v) { cambiar('ajuste', v); })));
      } else {
        g.appendChild(campo('Versión', lista({ 0: 'La elegida en la plantilla', 1: 'Versión 1', 2: 'Versión 2' }, el.version, function (v) { cambiar('version', Number(v)); })));
      }
      var r4 = crear('div', 'rejilla-panel');
      r4.appendChild(campo('Horizontal', lista(D.alineaciones, el.alinear, function (v) { cambiar('alinear', v); })));
      r4.appendChild(campo('Vertical', lista(D.verticales, el.vertical, function (v) { cambiar('vertical', v); })));
      g.appendChild(r4);
      panel.appendChild(g);
    }

    var caja = grupo(el.clase === 'forma' ? 'Forma' : 'Caja');
    // Solo las formas tienen relleno: los textos y los recuadros van sin fondo.
    if (el.clase === 'forma') {
      caja.appendChild(selectorColor('Relleno', el.relleno, true, function (v) { cambiar('relleno', v); }));
    }
    var r5 = crear('div', 'rejilla-panel');
    r5.appendChild(campo('Esquinas (pt)', numero(el.radio, 1, function (v) { cambiar('radio', Math.max(0, v)); }, 0, 600), 'corto'));
    r5.appendChild(campo('Borde (pt)', numero(el.borde, 0.5, function (v) { cambiar('borde', Math.max(0, v)); }, 0, 40), 'corto'));
    r5.appendChild(campo('Opacidad (%)', numero(el.opacidad, 5, function (v) { cambiar('opacidad', Math.max(0, Math.min(100, v))); }, 0, 100), 'corto'));
    caja.appendChild(r5);
    if (el.borde > 0) caja.appendChild(selectorColor('Color del borde', el.borde_color, false, function (v) { cambiar('borde_color', v); }));
    if (el.clase === 'forma') caja.appendChild(crear('p', 'ayuda', 'Para un círculo, pon el mismo ancho y alto y unas esquinas grandes (por ejemplo, 999).'));
    panel.appendChild(caja);

    var acc = crear('div', 'acciones acciones--panel');
    [['frente', 'Al frente'], ['atras', 'Atrás'], ['duplicar', 'Duplicar'], ['borrar', 'Borrar']].forEach(function (a) {
      var b = crear('button', 'boton boton--mini ' + (a[0] === 'borrar' ? 'boton--peligro' : 'boton--borde'), a[1]);
      b.type = 'button';
      b.setAttribute('data-accion', a[0]);
      acc.appendChild(b);
    });
    var listo = crear('button', 'boton boton--mini boton--texto', 'Ver el fondo');
    listo.type = 'button';
    listo.setAttribute('data-accion', 'soltar');
    acc.appendChild(listo);
    panel.appendChild(acc);
  }

  function dibujarPanel() {
    panel.textContent = '';
    if (sel < 0 || !diseno.elementos[sel]) {
      sel = -1;
      panelFondo();
    } else {
      panelElemento();
    }
  }

  // Durante un arrastre solo se actualizan los números del panel.
  function refrescarPosicion() {
    var el = diseno.elementos[sel];
    var nums = panel.querySelectorAll('.rejilla-panel input[type=number]');
    if (nums.length >= 4) {
      nums[0].value = el.x;
      nums[1].value = el.y;
      nums[2].value = el.w;
      nums[3].value = el.h;
    }
  }

  function elegir(i) {
    sel = i;
    dibujar();
    dibujarPanel();
  }

  /* ---------- Añadir, ordenar, borrar ---------- */

  function nuevo(clase) {
    if (clase === 'imagen-hueco') {
      var libre = huecosImagen.filter(function (c) { return !hayHueco(c); })[0];
      if (!libre) {
        window.alert('Esta página ya tiene sitio para las 4 imágenes de la propuesta.');
        return;
      }
      selHueco.value = libre;
      clase = 'hueco';
    } else if (clase === 'imagen' && !D.imagenes.length) {
      var zona = document.getElementById('imagenes');
      zona.scrollIntoView({ behavior: 'smooth', block: 'start' });
      var archivo = zona.querySelector('input[type=file]');
      if (archivo) archivo.focus();
      window.alert('Primero sube la imagen aquí abajo, en «Imágenes de la plantilla». Los cambios del diseño se guardan al subirla.');
      return;
    }
    if (diseno.elementos.length >= D.maxElementos) {
      window.alert('Una página puede tener como mucho ' + D.maxElementos + ' elementos.');
      return;
    }
    var el = {
      clase: clase, campo: '', texto: '', prefijo: '', x: 64, y: 64, w: 300, h: 60,
      fuente: 'texto', tam: 13, color: 'texto', negrita: false, cursiva: false, mayus: false,
      alinear: 'left', vertical: 'top', interlineado: 1.35, espaciado: 0,
      relleno: '', radio: 0, borde: 0, borde_color: 'principal', opacidad: 100,
      imagen: 0, ajuste: 'contener', version: 0,
      tit_color: '', tit_negrita: true, tit_tam: 0
    };
    if (clase === 'hueco') {
      el.campo = selHueco.value;
      if (!el.campo) return;
      if (D.complejos.indexOf(el.campo) !== -1) {
        el.y = 128; el.w = 832; el.h = 344;
      }
      if (huecosImagen.indexOf(el.campo) !== -1) {
        el.x = 520; el.y = 128; el.w = 376; el.h = 250; el.ajuste = 'cubrir';
      }
      if (el.campo === 'titulo') {
        el.fuente = 'titulos'; el.tam = 26; el.negrita = true; el.color = 'principal'; el.w = 832; el.h = 62; el.interlineado = 1.15;
      }
    } else if (clase === 'texto') {
      el.texto = 'Texto fijo';
      el.h = 40;
    } else if (clase === 'forma') {
      el.relleno = 'principal';
      el.w = 200; el.h = 120;
    } else if (clase === 'imagen') {
      if (!D.imagenes.length) return;
      el.imagen = D.imagenes[0].id;
      el.w = 320; el.h = 200;
    } else if (clase === 'logo') {
      el.w = 200; el.h = 60;
    }
    diseno.elementos.push(el);
    marcarCambios();
    rellenarSelectorHuecos();
    elegir(diseno.elementos.length - 1);
  }

  function accion(a) {
    if (sel < 0) return;
    var els = diseno.elementos;
    if (a === 'frente' && sel < els.length - 1) {
      els.push(els.splice(sel, 1)[0]);
      sel = els.length - 1;
    } else if (a === 'atras' && sel > 0) {
      els.unshift(els.splice(sel, 1)[0]);
      sel = 0;
    } else if (a === 'duplicar') {
      if (els.length >= D.maxElementos) return;
      var copia = JSON.parse(JSON.stringify(els[sel]));
      if (copia.clase === 'hueco' && (D.huecosTipo.indexOf(copia.campo) !== -1 || huecosImagen.indexOf(copia.campo) !== -1)) {
        window.alert('Este hueco solo puede estar una vez en la página.');
        return;
      }
      copia.x += 12;
      copia.y += 12;
      els.push(copia);
      sel = els.length - 1;
    } else if (a === 'borrar') {
      els.splice(sel, 1);
      sel = -1;
    } else if (a === 'soltar') {
      sel = -1;
    } else {
      return;
    }
    marcarCambios();
    rellenarSelectorHuecos();
    dibujar();
    dibujarPanel();
  }

  /* ---------- Arrastrar y cambiar tamaño ---------- */

  var arrastre = null;

  lienzo.addEventListener('pointerdown', function (ev) {
    var n = ev.target.closest('.lz-el');
    if (!n) {
      if (sel !== -1) elegir(-1);
      return;
    }
    var i = Number(n.getAttribute('data-i'));
    var el = diseno.elementos[i];
    var redimensionar = !!ev.target.closest('[data-asa]');
    if (i !== sel) elegir(i);
    ev.preventDefault();
    lienzo.focus({ preventScroll: true });
    arrastre = {
      id: ev.pointerId, x0: ev.clientX, y0: ev.clientY,
      ex: el.x, ey: el.y, ew: el.w, eh: el.h, redimensionar: redimensionar, movido: false
    };
    lienzo.setPointerCapture(ev.pointerId);
  });

  lienzo.addEventListener('pointermove', function (ev) {
    if (!arrastre || ev.pointerId !== arrastre.id || sel < 0) return;
    var s = escala();
    var dx = (ev.clientX - arrastre.x0) / s;
    var dy = (ev.clientY - arrastre.y0) / s;
    if (!arrastre.movido && Math.abs(dx) < 2 && Math.abs(dy) < 2) return;
    arrastre.movido = true;
    var el = diseno.elementos[sel];
    if (arrastre.redimensionar) {
      var w = Math.max(4, arrastre.ew + dx);
      var h = Math.max(4, arrastre.eh + dy);
      if (ev.shiftKey && arrastre.ew > 0) {
        var prop = arrastre.eh / arrastre.ew;
        h = w * prop;
      }
      el.w = Math.round(w);
      el.h = Math.round(h);
    } else {
      var x = arrastre.ex + dx;
      var y = arrastre.ey + dy;
      // Imán suave a los bordes y al centro del lienzo.
      var iman = 6;
      [[0, 0], [ANCHO - el.w, 0], [(ANCHO - el.w) / 2, 0]].forEach(function (c) { if (Math.abs(x - c[0]) < iman) x = c[0]; });
      [[0], [ALTO - el.h], [(ALTO - el.h) / 2]].forEach(function (c) { if (Math.abs(y - c[0]) < iman) y = c[0]; });
      el.x = redondear(Math.round(x));
      el.y = redondear(Math.round(y));
    }
    var n = lienzo.querySelector('.lz-el[data-i="' + sel + '"]');
    if (n) aplicarCaja(n, el, s);
    refrescarPosicion();
  });

  function soltar(ev) {
    if (!arrastre || ev.pointerId !== arrastre.id) return;
    var movido = arrastre.movido;
    arrastre = null;
    if (movido) {
      marcarCambios();
      dibujar();
    }
  }
  lienzo.addEventListener('pointerup', soltar);
  lienzo.addEventListener('pointercancel', soltar);

  /* ---------- Teclado ---------- */

  document.addEventListener('keydown', function (ev) {
    if (sel < 0) return;
    var t = ev.target;
    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT')) return;
    if (!raiz.contains(t) && t !== document.body) return;
    var el = diseno.elementos[sel];
    var paso = ev.shiftKey ? 10 : 1;
    var hecho = true;
    switch (ev.key) {
      case 'ArrowLeft': el.x = redondear(el.x - paso); break;
      case 'ArrowRight': el.x = redondear(el.x + paso); break;
      case 'ArrowUp': el.y = redondear(el.y - paso); break;
      case 'ArrowDown': el.y = redondear(el.y + paso); break;
      case 'Delete':
      case 'Backspace': accion('borrar'); return void ev.preventDefault();
      case 'Escape': elegir(-1); return;
      default: hecho = false;
    }
    if (hecho) {
      ev.preventDefault();
      marcarCambios();
      dibujar();
      refrescarPosicion();
    }
  });

  /* ---------- Botones y guardado ---------- */

  raiz.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-anadir]');
    if (b) return void nuevo(b.getAttribute('data-anadir'));
    var a = ev.target.closest('[data-accion]');
    if (a) return void accion(a.getAttribute('data-accion'));
    var c = ev.target.closest('[data-capa]');
    if (c) return void elegir(Number(c.getAttribute('data-capa')));
  });

  // Guardar, crear otro diseño y subir una imagen llevan el diseño tal como está en el lienzo.
  document.querySelectorAll('[data-form-diseno], [data-form-variante], [data-form-imagen]').forEach(function (f) {
    f.addEventListener('submit', function () {
      f.querySelector('[data-campo-diseno]').value = JSON.stringify(diseno);
      var marca = f.querySelector('[data-campo-cambios]');
      if (marca) marca.value = cambios ? '1' : '';
      cambios = false;
    });
  });

  window.addEventListener('beforeunload', function (ev) {
    if (cambios) {
      ev.preventDefault();
      ev.returnValue = '';
    }
  });

  if (window.ResizeObserver) {
    new ResizeObserver(function () { dibujar(); }).observe(lienzo);
  } else {
    window.addEventListener('resize', dibujar);
  }

  rellenarSelectorHuecos();
  dibujar();
  dibujarPanel();
}());
