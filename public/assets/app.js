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
