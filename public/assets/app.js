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
