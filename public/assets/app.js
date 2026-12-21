// Planner · comportamiento mínimo. Todo funciona sin JavaScript salvo la hoja «Más».
(function () {
  'use strict';

  // Confirmación antes de acciones que borran o no se deshacen.
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    var texto = form.getAttribute('data-confirmar');
    if (texto && !window.confirm(texto)) {
      ev.preventDefault();
    }
  });

  // Mensajes breves: desaparecen solos.
  function programarSalida(m, ms) {
    setTimeout(function () {
      m.classList.add('saliendo');
      setTimeout(function () { m.remove(); }, 400);
    }, ms);
  }
  document.querySelectorAll('.mensaje').forEach(function (m) {
    programarSalida(m, m.classList.contains('mensaje--error') ? 8000 : 3500);
  });

  function mensaje(texto) {
    var cont = document.querySelector('.mensajes');
    if (!cont) return;
    var m = document.createElement('div');
    m.className = 'mensaje';
    m.setAttribute('role', 'status');
    m.textContent = texto;
    cont.appendChild(m);
    programarSalida(m, 3500);
  }

  // Hoja «Más» y botones que aún no tienen función.
  var ultimoFoco = null;
  document.addEventListener('click', function (ev) {
    var abrir = ev.target.closest('[data-abrir]');
    if (abrir) {
      var hoja = document.getElementById(abrir.getAttribute('data-abrir'));
      if (hoja) {
        ultimoFoco = abrir;
        hoja.hidden = false;
        var primero = hoja.querySelector('a, button');
        if (primero) primero.focus();
      }
      return;
    }
    var cerrar = ev.target.closest('[data-cerrar]');
    if (cerrar) {
      cerrar.closest('.hoja').hidden = true;
      if (ultimoFoco) ultimoFoco.focus();
      return;
    }
    var pronto = ev.target.closest('[data-proximamente]');
    if (pronto) {
      mensaje(pronto.getAttribute('data-proximamente'));
      return;
    }
    var vaciar = ev.target.closest('[data-vaciar]');
    if (vaciar) {
      vaciar.parentElement.querySelectorAll('input').forEach(function (i) { i.value = ''; });
      vaciar.parentElement.classList.add('vaciado');
      mensaje('Tramo vaciado. Pulsa «Guardar horario» para quitarlo.');
    }
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      document.querySelectorAll('.hoja:not([hidden])').forEach(function (h) { h.hidden = true; });
      if (ultimoFoco) ultimoFoco.focus();
    }
  });

  // Formulario de tarea de plantilla: muestra los campos del dato solo en modo «Según un dato».
  function actualizarModo(form) {
    var marcado = form.querySelector('[data-modo]:checked');
    var conDato = marcado && marcado.value === 'dato';
    var bloque = form.querySelector('[data-bloque-dato]');
    if (bloque) bloque.hidden = !conDato;
    var etiqueta = form.querySelector('[data-etiqueta-fijo]');
    if (etiqueta) {
      etiqueta.textContent = etiqueta.getAttribute(conDato ? 'data-etiqueta-dato' : 'data-etiqueta-fijo');
    }
  }
  document.querySelectorAll('[data-tarea-form]').forEach(actualizarModo);
  document.addEventListener('change', function (ev) {
    if (ev.target.matches('[data-modo]')) {
      actualizarModo(ev.target.closest('form'));
    }
  });
})();

(function () {
  'use strict';

  // Recurrencias: muestra solo los campos de la regla elegida.
  function actualizarRegla(form) {
    var marcada = form.querySelector('[data-regla]:checked');
    var regla = marcada ? marcada.value : '';
    form.querySelectorAll('[data-solo-regla]').forEach(function (b) {
      b.hidden = b.getAttribute('data-solo-regla').split(' ').indexOf(regla) === -1;
    });
  }
  document.querySelectorAll('form').forEach(function (f) {
    if (f.querySelector('[data-regla]')) actualizarRegla(f);
  });
  document.addEventListener('change', function (ev) {
    if (ev.target.matches('[data-regla]')) actualizarRegla(ev.target.closest('form'));
  });

  // Confeti sencillo al terminar una tarea o un proyecto (solo si está activado en Ajustes).
  if (document.body.getAttribute('data-celebrar') === '1' &&
      !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var lienzo = document.createElement('canvas');
    lienzo.className = 'confeti';
    lienzo.setAttribute('aria-hidden', 'true');
    document.body.appendChild(lienzo);
    var ctx = lienzo.getContext('2d');
    var w = lienzo.width = window.innerWidth;
    var h = lienzo.height = window.innerHeight;
    var colores = ['#1F6F5C', '#E0A526', '#D9534F', '#6C8EBF', '#B07CC6'];
    var piezas = [];
    for (var i = 0; i < 120; i++) {
      piezas.push({
        x: w / 2, y: h / 3,
        vx: (Math.random() - 0.5) * 12, vy: Math.random() * -12 - 2,
        r: Math.random() * 6 + 3, c: colores[i % colores.length],
        g: Math.random() * Math.PI
      });
    }
    var inicio = null;
    var paso = function (t) {
      if (!inicio) inicio = t;
      ctx.clearRect(0, 0, w, h);
      piezas.forEach(function (p) {
        p.vy += 0.35; p.x += p.vx; p.y += p.vy; p.g += 0.2;
        ctx.fillStyle = p.c;
        ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.g);
        ctx.fillRect(-p.r / 2, -p.r / 4, p.r, p.r / 2);
        ctx.restore();
      });
      if (t - inicio < 2500) requestAnimationFrame(paso); else lienzo.remove();
    };
    requestAnimationFrame(paso);
  }
})();

// ---------- Fase 3: cronómetro, flechas, arrastrar en Calendario y Gantt ----------
(function () {
  'use strict';

  function csrf() {
    var m = document.querySelector('meta[name="csrf"]');
    return m ? m.getAttribute('content') : '';
  }
  function base() {
    // La app puede vivir en una subcarpeta: se toma de la hoja de estilos.
    var l = document.querySelector('link[rel="stylesheet"]');
    var h = l ? l.getAttribute('href') : '';
    var i = h.indexOf('/assets/');
    return i > 0 ? h.slice(0, i) : '';
  }
  function avisar(texto, error) {
    var cont = document.querySelector('.mensajes');
    if (!cont) { window.alert(texto); return; }
    var m = document.createElement('div');
    m.className = 'mensaje' + (error ? ' mensaje--error' : '');
    m.setAttribute('role', 'status');
    m.textContent = texto;
    cont.appendChild(m);
    setTimeout(function () { m.remove(); }, error ? 8000 : 3500);
  }
  // Envía un formulario por POST pidiendo la respuesta en JSON.
  function enviar(ruta, datos) {
    var cuerpo = new URLSearchParams();
    cuerpo.append('_csrf', csrf());
    Object.keys(datos).forEach(function (k) { cuerpo.append(k, datos[k]); });
    return fetch(base() + ruta, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-CSRF': csrf() },
      body: cuerpo
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, mensaje: 'Respuesta inesperada del servidor (' + r.status + ').' }; });
    });
  }
  // Mueve una tarea a un día; si no cabe, pide confirmación y vuelve a intentarlo forzando.
  function moverTarea(id, fecha, alTerminar) {
    enviar('/tareas/' + id + '/dia', { fecha: fecha }).then(function (r) {
      if (r.confirmar) {
        if (window.confirm(r.mensaje || 'No hay tiempo suficiente ese día. ¿Moverla igualmente?')) {
          return enviar('/tareas/' + id + '/dia', { fecha: fecha, forzar: 1 });
        }
        return { cancelada: true };
      }
      return r;
    }).then(function (r) {
      if (r.cancelada) { alTerminar(false); return; }
      if (!r.ok) { avisar(r.mensaje || 'No se ha podido mover la tarea.', true); alTerminar(false); return; }
      alTerminar(true);
    }).catch(function () {
      avisar('Sin conexión: no se ha podido mover la tarea.', true);
      alTerminar(false);
    });
  }

  // Cronómetro: el servidor da los segundos al cargar; aquí solo se suma el tiempo que pasa.
  var relojes = document.querySelectorAll('[data-cronometro]');
  if (relojes.length) {
    var arranque = Date.now();
    var pintar = function () {
      var extra = Math.floor((Date.now() - arranque) / 1000);
      relojes.forEach(function (r) {
        var s = parseInt(r.getAttribute('data-cronometro'), 10) + extra;
        var h = Math.floor(s / 3600);
        var m = Math.floor((s % 3600) / 60);
        r.textContent = h + ':' + (m < 10 ? '0' : '') + m;
      });
    };
    pintar();
    setInterval(pintar, 15000);
  }

  // Selects que envían su formulario al cambiar.
  document.addEventListener('change', function (ev) {
    if (ev.target.matches('[data-enviar-al-cambiar]')) ev.target.form.submit();
  });

  // Contenedores anchos: flechas ‹ › en vez de barra de desplazamiento horizontal.
  document.querySelectorAll('[data-desliza]').forEach(function (caja) {
    var pista = document.createElement('div');
    pista.className = 'desliza__pista';
    while (caja.firstChild) pista.appendChild(caja.firstChild);
    caja.appendChild(pista);
    var izq = document.createElement('button');
    var der = document.createElement('button');
    izq.type = der.type = 'button';
    izq.className = 'desliza__flecha desliza__flecha--izq';
    der.className = 'desliza__flecha desliza__flecha--der';
    izq.textContent = '‹';
    der.textContent = '›';
    izq.setAttribute('aria-label', 'Ver lo anterior');
    der.setAttribute('aria-label', 'Ver lo siguiente');
    caja.appendChild(izq);
    caja.appendChild(der);
    var revisar = function () {
      var max = pista.scrollWidth - pista.clientWidth;
      izq.hidden = pista.scrollLeft <= 2;
      der.hidden = pista.scrollLeft >= max - 2;
    };
    var paso = function () { return Math.max(200, pista.clientWidth * 0.8); };
    izq.addEventListener('click', function () { pista.scrollLeft -= paso(); });
    der.addEventListener('click', function () { pista.scrollLeft += paso(); });
    pista.addEventListener('scroll', revisar, { passive: true });
    window.addEventListener('resize', revisar);
    // Al desplegar filas (Gantt) cambia el tamaño.
    caja.addEventListener('toggle', revisar, true);
    revisar();
  });

  // Calendario: arrastrar una tarea a otro día (solo días de hoy en adelante).
  var cal = document.querySelector('[data-calendario]');
  if (cal) {
    var arrastrada = null;
    cal.addEventListener('dragstart', function (ev) {
      var item = ev.target.closest('[data-tarea]');
      if (!item) return;
      arrastrada = item;
      item.classList.add('arrastrando');
      ev.dataTransfer.effectAllowed = 'move';
      ev.dataTransfer.setData('text/plain', item.getAttribute('data-tarea'));
    });
    cal.addEventListener('dragend', function () {
      if (arrastrada) arrastrada.classList.remove('arrastrando');
      cal.querySelectorAll('.cal-dia--soltar').forEach(function (d) { d.classList.remove('cal-dia--soltar'); });
    });
    cal.addEventListener('dragover', function (ev) {
      var dia = ev.target.closest('.cal-dia--destino');
      if (!dia || !arrastrada) return;
      ev.preventDefault();
      ev.dataTransfer.dropEffect = 'move';
      cal.querySelectorAll('.cal-dia--soltar').forEach(function (d) { if (d !== dia) d.classList.remove('cal-dia--soltar'); });
      dia.classList.add('cal-dia--soltar');
    });
    cal.addEventListener('drop', function (ev) {
      var dia = ev.target.closest('.cal-dia--destino');
      if (!dia || !arrastrada) return;
      ev.preventDefault();
      var origen = arrastrada.closest('.cal-dia');
      if (origen === dia) return;
      var id = arrastrada.getAttribute('data-tarea');
      dia.querySelector('.cal-dia__lista').appendChild(arrastrada);
      moverTarea(id, dia.getAttribute('data-fecha'), function (hecho) {
        if (!hecho && origen) origen.querySelector('.cal-dia__lista').appendChild(arrastrada);
        if (hecho) window.location.reload();
      });
    });
  }

  // Gantt: arrastrar los extremos de un proyecto (inicio y entrega) o la barra de una tarea.
  var gantt = document.querySelector('.gantt');
  if (gantt) {
    var desde = new Date(gantt.getAttribute('data-desde') + 'T12:00:00');
    var fechaDeColumna = function (n) {
      var d = new Date(desde.getTime());
      d.setDate(d.getDate() + n - 1);
      var m = d.getMonth() + 1, dd = d.getDate();
      return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (dd < 10 ? '0' : '') + dd;
    };
    var claseNum = function (el, pref) {
      var m = el.className.match(new RegExp('(?:^| )' + pref + '-(\\d+)'));
      return m ? parseInt(m[1], 10) : 0;
    };
    var ponerClase = function (el, pref, n) {
      el.className = el.className.replace(new RegExp('(^| )' + pref + '-\\d+'), '$1' + pref + '-' + n);
    };
    var dias = parseInt(gantt.getAttribute('data-dias'), 10);
    var estado = null;

    gantt.addEventListener('pointerdown', function (ev) {
      if (ev.button !== 0) return;
      var asa = ev.target.closest('[data-asa]');
      var barra = asa ? asa.closest('.gantt-barra') : ev.target.closest('.gantt-barra--movible');
      if (!barra) return;
      var dia = gantt.querySelector('.gantt-fila--cabeza .gantt-dia');
      estado = {
        barra: barra, asa: asa ? asa.getAttribute('data-asa') : null,
        x: ev.clientX, ancho: dia ? dia.getBoundingClientRect().width : 24,
        gs: claseNum(barra, 'gs'), ge: claseNum(barra, 'ge'), movido: 0
      };
      ev.preventDefault();
      barra.setPointerCapture(ev.pointerId);
      document.body.classList.add('gantt-arrastrando');
    });
    gantt.addEventListener('pointermove', function (ev) {
      if (!estado) return;
      var d = Math.round((ev.clientX - estado.x) / estado.ancho);
      var gs = estado.gs, ge = estado.ge;
      if (estado.asa === 'fecha_inicio') gs = Math.min(Math.max(1, gs + d), ge - 1);
      else if (estado.asa === 'fecha_entrega') ge = Math.max(Math.min(dias + 1, ge + d), gs + 1);
      else { d = Math.min(Math.max(d, 1 - gs), dias + 1 - ge); gs += d; ge += d; }
      estado.movido = d;
      ponerClase(estado.barra, 'gs', gs);
      ponerClase(estado.barra, 'ge', ge);
      estado.barra.classList.toggle('movida', d !== 0);
    });
    var soltar = function () {
      if (!estado) return;
      var e = estado;
      estado = null;
      document.body.classList.remove('gantt-arrastrando');
      if (!e.movido) { e.barra.classList.remove('movida'); return; }
      var deshacer = function () {
        ponerClase(e.barra, 'gs', e.gs);
        ponerClase(e.barra, 'ge', e.ge);
        e.barra.classList.remove('movida');
      };
      if (e.asa) {
        var datos = {};
        datos[e.asa] = e.asa === 'fecha_inicio' ? fechaDeColumna(claseNum(e.barra, 'gs')) : fechaDeColumna(claseNum(e.barra, 'ge') - 1);
        enviar('/proyectos/' + e.barra.getAttribute('data-proyecto') + '/fechas', datos).then(function (r) {
          if (!r.ok) { avisar(r.mensaje || 'No se han podido cambiar las fechas.', true); deshacer(); return; }
          window.location.reload();
        }).catch(function () { avisar('Sin conexión: no se han guardado las fechas.', true); deshacer(); });
      } else {
        moverTarea(e.barra.getAttribute('data-tarea'), fechaDeColumna(claseNum(e.barra, 'gs')), function (hecho) {
          if (hecho) window.location.reload(); else deshacer();
        });
      }
    };
    gantt.addEventListener('pointerup', soltar);
    gantt.addEventListener('pointercancel', function () { if (estado) { estado.movido = 0; } soltar(); });
    // Un clic en un asa no debe abrir o cerrar la fila del proyecto.
    gantt.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-asa], .gantt-barra--movible')) ev.preventDefault();
    });
  }
})();

// Presupuestos: calculadora de cada línea, importe en vivo y campos de la forma de pago.
(function () {
  'use strict';
  var form = document.querySelector('[data-presupuesto]');
  if (!form) return;

  function numero(v) {
    v = String(v || '').replace(/[\s€%]/g, '');
    if (v === '') return null;
    if (v.indexOf(',') !== -1) v = v.replace(/\./g, '').replace(',', '.');
    else if (/^-?\d{1,3}(\.\d{3})+$/.test(v)) v = v.replace(/\./g, '');
    var n = Number(v);
    return isNaN(n) ? null : n;
  }
  function euros(n) {
    var entero = Math.abs(n - Math.round(n)) < 0.005;
    return n.toLocaleString('es-ES', { minimumFractionDigits: entero ? 0 : 2, maximumFractionDigits: entero ? 0 : 2, useGrouping: 'always' }) + ' €';
  }
  function valor(linea, sel) {
    var el = linea.querySelector(sel);
    return el ? numero(el.value) : null;
  }

  function actualizarLinea(linea) {
    var calc = linea.querySelector('[data-calculadora]');
    var conCalc = calc && calc.checked;
    linea.querySelectorAll('[data-solo-calc]').forEach(function (e) { e.hidden = !conCalc; });
    linea.querySelectorAll('[data-solo-manual]').forEach(function (e) { e.hidden = conCalc; });
    var precio;
    if (conCalc) {
      var personas = valor(linea, '[data-personas]');
      precio = Math.round((personas === null ? 1 : personas) * (valor(linea, '[data-horas]') || 0) * (valor(linea, '[data-precio-hora]') || 0) * 100) / 100;
    } else {
      precio = valor(linea, '[data-precio]') || 0;
    }
    var cantidad = valor(linea, '[data-cantidad]');
    var importe = Math.round(precio * (cantidad === null ? 1 : cantidad) * 100) / 100;
    var salida = linea.querySelector('[data-importe]');
    if (salida) salida.textContent = euros(importe);
  }

  function actualizarPlan() {
    var plan = form.querySelector('[data-plan-pago]:checked');
    var tipo = plan ? plan.value : 'dos_pagos';
    form.querySelectorAll('[data-solo-plan]').forEach(function (e) { e.hidden = e.getAttribute('data-solo-plan') !== tipo; });
    var nCampo = form.querySelector('[data-plan-n]');
    var n = nCampo ? Math.max(2, Math.min(12, parseInt(nCampo.value, 10) || 2)) : 2;
    var modo = form.querySelector('[data-plan-modo]');
    var iguales = modo && modo.value === 'iguales';
    form.querySelectorAll('[data-pago]').forEach(function (fila) {
      fila.hidden = parseInt(fila.getAttribute('data-pago'), 10) >= n;
      fila.querySelectorAll('[data-solo-valor]').forEach(function (e) { e.hidden = iguales; });
    });
  }

  form.querySelectorAll('[data-linea]').forEach(actualizarLinea);
  actualizarPlan();
  form.addEventListener('input', function (ev) {
    var linea = ev.target.closest('[data-linea]');
    if (linea) actualizarLinea(linea);
    if (ev.target.matches('[data-plan-n]')) actualizarPlan();
  });
  form.addEventListener('change', function (ev) {
    var linea = ev.target.closest('[data-linea]');
    if (linea) actualizarLinea(linea);
    if (ev.target.matches('[data-plan-pago], [data-plan-modo], [data-plan-n]')) actualizarPlan();
  });

  // Confirmación de botones concretos (por ejemplo, eliminar un servicio) dentro del formulario grande.
  form.addEventListener('submit', function (ev) {
    var boton = ev.submitter;
    var texto = boton && boton.getAttribute('data-confirmar-boton');
    if (texto && !window.confirm(texto)) ev.preventDefault();
  });
})();

// ---------- Filas ampliables (precios, servicios, fases) y editor de texto ----------
(function () {
  'use strict';

  function revisarLimite(caja) {
    var max = parseInt(caja.getAttribute('data-max'), 10) || 999;
    var n = caja.querySelectorAll('[data-filas-lista] > li').length;
    var boton = caja.querySelector('[data-anadir-fila]');
    var aviso = caja.querySelector('[data-filas-limite]');
    if (boton) { boton.disabled = n >= max; }
    if (aviso) { aviso.hidden = n < max; }
  }

  document.addEventListener('click', function (ev) {
    var anadir = ev.target.closest('[data-anadir-fila]');
    if (anadir) {
      var caja = anadir.closest('[data-filas]');
      var plantilla = caja.querySelector('[data-fila-plantilla]');
      var lista = caja.querySelector('[data-filas-lista]');
      var i = parseInt(caja.getAttribute('data-siguiente'), 10) || 0;
      caja.setAttribute('data-siguiente', String(i + 1));
      var tmp = document.createElement('div');
      tmp.innerHTML = plantilla.innerHTML.split('__N__').join(String(i));
      var fila = tmp.firstElementChild;
      lista.appendChild(fila);
      revisarLimite(caja);
      var primero = fila.querySelector('input:not([type=hidden]), select, textarea');
      if (primero) { primero.focus(); }
      return;
    }
    var quitar = ev.target.closest('[data-quitar-fila]');
    if (quitar) {
      var cajaQ = quitar.closest('[data-filas]');
      quitar.closest('li').remove();
      if (cajaQ) { revisarLimite(cajaQ); }
    }
  });
  document.querySelectorAll('[data-filas]').forEach(revisarLimite);
})();

// Editor de texto con formato: negrita, cursiva, subrayado y listas.
(function () {
  'use strict';
  var BOTONES = [
    ['bold', 'N', 'Negrita (Ctrl+B)', 'font-weight:700'],
    ['italic', 'C', 'Cursiva (Ctrl+I)', 'font-style:italic'],
    ['underline', 'S', 'Subrayado (Ctrl+U)', 'text-decoration:underline'],
    ['insertUnorderedList', '• Lista', 'Lista con puntos', ''],
    ['insertOrderedList', '1. Lista', 'Lista numerada', ''],
    ['removeFormat', 'Quitar formato', 'Quitar negrita, cursiva y subrayado de lo seleccionado', '']
  ];

  document.querySelectorAll('[data-editor-rico]').forEach(function (caja) {
    var area = caja.querySelector('textarea');
    var oculto = caja.querySelector('[data-editor-html]');
    var etiqueta = caja.querySelector('label');
    var bloqueado = !!caja.closest('fieldset[disabled]');

    var barra = document.createElement('div');
    barra.className = 'editor-rico__barra';
    barra.setAttribute('role', 'toolbar');
    barra.setAttribute('aria-label', 'Formato del texto');
    var editor = document.createElement('div');
    editor.className = 'editor-rico__area';
    editor.setAttribute('role', 'textbox');
    editor.setAttribute('aria-multiline', 'true');
    editor.setAttribute('aria-labelledby', etiqueta.id);
    editor.contentEditable = bloqueado ? 'false' : 'true';
    editor.innerHTML = oculto.value;
    editor.style.minHeight = (parseInt(area.getAttribute('rows'), 10) || 6) * 1.6 + 'em';

    BOTONES.forEach(function (b) {
      var boton = document.createElement('button');
      boton.type = 'button';
      boton.className = 'editor-rico__boton';
      boton.textContent = b[1];
      boton.title = b[2];
      boton.setAttribute('aria-label', b[2]);
      if (b[3]) { boton.style.cssText = b[3]; }
      boton.disabled = bloqueado;
      // mousedown: que el editor no pierda la selección al pulsar el botón.
      boton.addEventListener('mousedown', function (ev) { ev.preventDefault(); });
      boton.addEventListener('click', function () {
        editor.focus();
        document.execCommand(b[0], false, null);
        sincronizar();
      });
      barra.appendChild(boton);
    });

    function sincronizar() {
      oculto.value = editor.innerHTML;
    }
    editor.addEventListener('focus', function () {
      try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* navegadores antiguos */ }
    });
    editor.addEventListener('input', sincronizar);
    // Pegar siempre sin formato: lo que viene de Word o de una web trae estilos que no sirven.
    editor.addEventListener('paste', function (ev) {
      ev.preventDefault();
      var texto = (ev.clipboardData || window.clipboardData).getData('text/plain');
      document.execCommand('insertText', false, texto);
    });
    etiqueta.addEventListener('click', function (ev) { ev.preventDefault(); editor.focus(); });

    area.hidden = true;
    area.removeAttribute('name');
    oculto.name = oculto.getAttribute('data-nombre');
    caja.insertBefore(barra, area);
    caja.insertBefore(editor, area);
  });
})();

// Página «Tabla de columnas» de las propuestas: el número de filas elegido muestra u oculta las filas.
(function () {
  document.querySelectorAll('[data-filas-tabla]').forEach(function (sel) {
    var form = sel.closest('form');
    function aplicar() {
      var n = parseInt(sel.value, 10) || 1;
      form.querySelectorAll('[data-tabla-fila]').forEach(function (f) {
        f.hidden = parseInt(f.getAttribute('data-tabla-fila'), 10) >= n;
      });
    }
    sel.addEventListener('change', aplicar);
    aplicar();
  });
})();

// Plan de mejoras · fase 1: menú agrupado, tablas (orden, búsqueda, filtros, páginas) y panel lateral.
// Sin JavaScript todo sigue funcionando: el menú sale abierto, la tabla muestra todas las filas
// y cada fila lleva a su ficha.
(function () {
  'use strict';

  /* ---------- Menú: recuerda qué grupos están plegados ---------- */
  function guardar(clave, valor) { try { localStorage.setItem(clave, valor); } catch (e) { /* modo privado */ } }
  function leer(clave) { try { return localStorage.getItem(clave); } catch (e) { return null; } }
  document.querySelectorAll('[data-grupo-menu]').forEach(function (d) {
    var clave = 'planner.menu.' + d.getAttribute('data-grupo-menu');
    var guardado = leer(clave);
    if (!d.hasAttribute('data-forzar') && guardado !== null) d.open = guardado === '1';
    d.addEventListener('toggle', function () { guardar(clave, d.open ? '1' : '0'); });
  });

  /* ---------- Tablas ---------- */
  function normalizar(t) {
    return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
  }
  function valorCelda(td, tipo) {
    var v = td.hasAttribute('data-valor') ? td.getAttribute('data-valor') : td.textContent;
    if (tipo === 'numero') {
      var n = parseFloat(String(v).replace(/\./g, '').replace(',', '.').replace(/[^\d.\-]/g, ''));
      return isNaN(n) ? -Infinity : n;
    }
    return normalizar(v);
  }

  document.querySelectorAll('[data-tabla]').forEach(function (caja) {
    var tabla = caja.querySelector('table');
    if (!tabla || !tabla.tBodies[0]) return;
    var cuerpo = tabla.tBodies[0];
    var filas = Array.prototype.slice.call(cuerpo.rows);
    var buscar = caja.querySelector('[data-tabla-buscar]');
    var filtros = caja.querySelectorAll('[data-tabla-filtro]');
    var vacio = caja.querySelector('[data-tabla-vacio]');
    var pie = caja.querySelector('[data-tabla-pie]');
    var porPagina = pie ? parseInt(pie.getAttribute('data-por-pagina'), 10) || 50 : 0;
    var pagina = 0;
    var textos = filas.map(function (f) { return normalizar(f.textContent); });

    // Cabeceras ordenables: botón dentro del th (accesible con teclado).
    tabla.querySelectorAll('th[data-orden]').forEach(function (th) {
      var col = th.cellIndex;
      var boton = document.createElement('button');
      boton.type = 'button';
      boton.className = 'th__boton';
      while (th.firstChild) boton.appendChild(th.firstChild);
      var flecha = document.createElement('span');
      flecha.className = 'th__flecha';
      flecha.setAttribute('aria-hidden', 'true');
      boton.appendChild(flecha);
      th.appendChild(boton);
      boton.addEventListener('click', function () {
        var asc = th.getAttribute('aria-sort') !== 'ascending';
        tabla.querySelectorAll('th[aria-sort]').forEach(function (o) {
          o.removeAttribute('aria-sort');
          o.querySelector('.th__flecha').textContent = '';
        });
        th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
        flecha.textContent = asc ? '▲' : '▼';
        var tipo = th.getAttribute('data-orden');
        filas.sort(function (a, b) {
          var x = valorCelda(a.cells[col], tipo), y = valorCelda(b.cells[col], tipo);
          var r = x < y ? -1 : x > y ? 1 : 0;
          return asc ? r : -r;
        });
        filas.forEach(function (f) { cuerpo.appendChild(f); });
        textos = filas.map(function (f) { return normalizar(f.textContent); });
        pagina = 0;
        pintar();
      });
    });

    function visibles() {
      var q = buscar ? normalizar(buscar.value) : '';
      var palabras = q ? q.split(' ') : [];
      return filas.filter(function (f, i) {
        for (var k = 0; k < filtros.length; k++) {
          var v = filtros[k].value;
          // Un dato con varios valores (etiquetas) los lleva separados por «|».
          if (v !== '' && (f.getAttribute('data-f-' + filtros[k].getAttribute('data-tabla-filtro')) || '').split('|').indexOf(v) < 0) return false;
        }
        for (var j = 0; j < palabras.length; j++) {
          if (textos[i].indexOf(palabras[j]) === -1) return false;
        }
        return true;
      });
    }

    function pintar() {
      var lista = visibles();
      var total = lista.length;
      var paginas = porPagina ? Math.max(1, Math.ceil(total / porPagina)) : 1;
      if (pagina >= paginas) pagina = paginas - 1;
      var desde = porPagina ? pagina * porPagina : 0;
      var hasta = porPagina ? desde + porPagina : total;
      filas.forEach(function (f) { f.hidden = true; });
      lista.forEach(function (f, i) { f.hidden = i < desde || i >= hasta; });
      if (vacio) vacio.hidden = total > 0;
      tabla.hidden = total === 0;
      if (!pie) return;
      if (total <= 25 && filas.length <= 25) { pie.hidden = true; return; }
      pie.hidden = false;
      pie.innerHTML = '';
      var etq = document.createElement('label');
      etq.textContent = 'Filas por página ';
      var sel = document.createElement('select');
      [25, 50, 100].forEach(function (n) {
        var o = document.createElement('option');
        o.value = n; o.textContent = n; if (n === porPagina) o.selected = true;
        sel.appendChild(o);
      });
      sel.addEventListener('change', function () { porPagina = parseInt(sel.value, 10); pagina = 0; pintar(); });
      etq.appendChild(sel);
      pie.appendChild(etq);
      var hueco = document.createElement('span');
      hueco.className = 'tabla__hueco';
      pie.appendChild(hueco);
      var cuenta = document.createElement('span');
      cuenta.textContent = total ? (desde + 1) + '–' + Math.min(hasta, total) + ' de ' + total : '0 de 0';
      pie.appendChild(cuenta);
      [['‹', 'Página anterior', -1], ['›', 'Página siguiente', 1]].forEach(function (b) {
        var boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'boton-icono boton-icono--mini';
        boton.textContent = b[0];
        boton.setAttribute('aria-label', b[1]);
        boton.disabled = b[2] < 0 ? pagina === 0 : pagina >= paginas - 1;
        boton.addEventListener('click', function () { pagina += b[2]; pintar(); });
        pie.appendChild(boton);
      });
    }

    if (buscar) {
      buscar.addEventListener('input', function () { pagina = 0; pintar(); });
      // Si se vuelve atrás, el navegador puede dejar escrito el texto: se aplica.
      if (buscar.value) pintar();
    }
    filtros.forEach(function (s) { s.addEventListener('change', function () { pagina = 0; pintar(); }); });
    pintar();
  });

  /* ---------- Panel lateral ---------- */
  var panel = document.getElementById('panel-lateral');
  if (!panel) return;
  var caja = panel.querySelector('.panel__caja');
  var contenido = panel.querySelector('.panel__contenido');
  var anterior = null;
  var filaAbierta = null;
  var peticion = 0;

  function cerrar() {
    if (panel.hidden) return;
    panel.hidden = true;
    document.body.style.overflow = '';
    if (filaAbierta) filaAbierta.classList.remove('seleccionada');
    filaAbierta = null;
    if (anterior && anterior.focus) anterior.focus();
  }

  function abrir(url, fila) {
    anterior = document.activeElement;
    if (filaAbierta) filaAbierta.classList.remove('seleccionada');
    filaAbierta = fila || null;
    if (filaAbierta) filaAbierta.classList.add('seleccionada');
    contenido.innerHTML = '<p class="panel__cargando">Cargando…</p>';
    panel.hidden = false;
    document.body.style.overflow = 'hidden';
    caja.focus();
    var mia = ++peticion;
    fetch(url, { headers: { 'X-Planner-Panel': '1' }, credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) throw new Error(r.status);
        return r.text();
      })
      .then(function (html) {
        if (mia !== peticion) return;
        contenido.innerHTML = html;
        var titulo = contenido.querySelector('.panel__titulo');
        caja.setAttribute('aria-label', titulo ? titulo.textContent.trim() : 'Vista rápida');
      })
      .catch(function () {
        if (mia !== peticion) return;
        contenido.innerHTML = '<p class="error">No se ha podido cargar. Abre la ficha desde la lista.</p>';
      });
  }

  // Clic en una fila: abre el panel. Con Ctrl/Cmd o la rueda, el enlace se abre como siempre.
  document.addEventListener('click', function (ev) {
    if (ev.target.closest('[data-panel-cerrar]')) { cerrar(); return; }
    var fila = ev.target.closest('tr[data-panel]');
    if (!fila || ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    var objetivo = ev.target.closest('a, button, input, select, textarea, label, form');
    if (objetivo && !objetivo.classList.contains('tabla__principal')) return; // teléfono, correo, botones…
    ev.preventDefault();
    abrir(fila.getAttribute('data-panel'), fila);
  });

  document.addEventListener('keydown', function (ev) {
    if (panel.hidden) return;
    if (ev.key === 'Escape') { ev.preventDefault(); cerrar(); return; }
    if (ev.key === 'Tab') {
      // Foco atrapado dentro del panel mientras está abierto.
      var focos = caja.querySelectorAll('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])');
      if (!focos.length) return;
      var primero = focos[0], ultimo = focos[focos.length - 1];
      if (ev.shiftKey && (document.activeElement === primero || document.activeElement === caja)) { ev.preventDefault(); ultimo.focus(); }
      else if (!ev.shiftKey && document.activeElement === ultimo) { ev.preventDefault(); primero.focus(); }
    }
  });
})();

// Plan de mejoras · fase 2: pestañas de la ficha del contacto. Sin JavaScript se ve todo seguido.
(function () {
  var nav = document.querySelector('[data-pestanas]');
  if (!nav) return;
  var partes = Array.prototype.slice.call(document.querySelectorAll('[data-pestana]'));
  var enlaces = Array.prototype.slice.call(nav.querySelectorAll('[data-pestana-enlace]'));
  if (!partes.length) return;
  document.documentElement.classList.add('con-pestanas');

  function mostrar(clave, destino) {
    partes.forEach(function (p) { p.hidden = p.getAttribute('data-pestana') !== clave; });
    enlaces.forEach(function (a) {
      var activa = a.getAttribute('data-pestana-enlace') === clave;
      a.classList.toggle('ficha__pestana--activa', activa);
      if (activa) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
    if (destino && destino.getAttribute('data-pestana') === null) destino.scrollIntoView({ block: 'start' });
  }

  // La pestaña que contiene lo que pide la dirección (#notas, #nota-12, #contactos, #documentos...).
  function desdeHash() {
    var id = decodeURIComponent(location.hash.slice(1));
    var el = id ? document.getElementById(id) : null;
    var parte = el ? el.closest('[data-pestana]') : null;
    mostrar(parte ? parte.getAttribute('data-pestana') : partes[0].getAttribute('data-pestana'), el);
  }

  enlaces.forEach(function (a) {
    a.addEventListener('click', function (ev) {
      ev.preventDefault();
      var clave = a.getAttribute('data-pestana-enlace');
      history.replaceState(null, '', '#' + clave);
      mostrar(clave, null);
    });
  });
  // Enlaces dentro de la página a otra pestaña («Editar datos» → #datos).
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('a[href^="#"]');
    if (!a || a.hasAttribute('data-pestana-enlace') || a.getAttribute('href').length < 2) return;
    var el = document.getElementById(a.getAttribute('href').slice(1));
    if (!el || !el.closest('[data-pestana]')) return;
    ev.preventDefault();
    history.replaceState(null, '', a.getAttribute('href'));
    desdeHash();
  });
  window.addEventListener('hashchange', desdeHash);
  desdeHash();
})();
