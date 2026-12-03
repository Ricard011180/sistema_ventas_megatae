
(function () {
  'use strict';

  /* =========================================================
     1) SESIÓN POR INACTIVIDAD
  ========================================================= */
  var cfg = window.APP_SESION;

  if (cfg) {
    var PING_CADA_MS = cfg.pingCadaMs || 30000; // máximo 1 renovación cada 30 s
    var CLAVE_TAB = 'sv_sesion_deadline';

    var deadline = Date.now() + cfg.restante * 1000;
    var ultimoPing = Date.now();   // cargar la página ya cuenta como actividad
    var expirando = false;

    function guardarEnPestanas() {
      try { localStorage.setItem(CLAVE_TAB, String(deadline)); } catch (e) {}
    }

    function segundosRestantes() {
      return Math.ceil((deadline - Date.now()) / 1000);
    }

    function expirar() {
      if (expirando) return;
      expirando = true;
      window.location.href = cfg.urlExpirada;
    }

    // Pregunta al servidor. tocar=true -> renueva el tiempo (hubo actividad).
    function ping(tocar) {
      var url = cfg.urlKeepalive + (tocar ? '&tocar=1' : '');
      return fetch(url, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) {
          if (r.status === 401) { expirar(); return null; }
          return r.json();
        })
        .then(function (j) {
          if (!j || !j.activa) return;
          deadline = Date.now() + j.restante * 1000;
          if (tocar) ultimoPing = Date.now();
          guardarEnPestanas();
        })
        .catch(function () { /* sin red: seguimos con el contador local */ });
    }

    // ---- Reloj: cada segundo ----
    setInterval(function () {
      if (expirando || segundosRestantes() > 0) return;

      // ¿otra pestaña renovó la sesión mientras tanto?
      try {
        var otra = parseInt(localStorage.getItem(CLAVE_TAB) || '0', 10);
        if (otra > Date.now()) { deadline = otra; return; }
      } catch (e) {}
      expirar();
    }, 1000);

    // ---- Actividad del usuario: renueva (máx. 1 vez cada 30 s) ----
    function alActividad() {
      if (expirando) return;
      if (Date.now() - ultimoPing > PING_CADA_MS) {
        ultimoPing = Date.now();   // evita ráfagas mientras responde el servidor
        ping(true);
      }
    }
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (ev) {
      document.addEventListener(ev, alActividad, { passive: true });
    });

    // ---- Otras pestañas ----
    window.addEventListener('storage', function (e) {
      if (e.key !== CLAVE_TAB || !e.newValue) return;
      var d = parseInt(e.newValue, 10);
      if (d > deadline) deadline = d;
    });

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && !expirando) ping(false);
    });

    guardarEnPestanas();
  }

  /* =========================================================
     2) BLOQUEO DE DOBLE ENVÍO (formularios POST)
  ========================================================= */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.tagName !== 'FORM') return;
    if ((form.method || '').toLowerCase() !== 'post') return;
    if (form.hasAttribute('data-no-lock')) return;

    // Si algún validador (onsubmit / confirm) canceló el envío, no bloqueamos.
    if (e.defaultPrevented) return;

    // Se deshabilita justo después de que el navegador toma los datos del formulario.
    setTimeout(function () {
      var botones = form.querySelectorAll('button[type="submit"], input[type="submit"]');
      Array.prototype.forEach.call(botones, function (b) {
        if (b.disabled) return;
        b.disabled = true;
        b.classList.add('opacity-60', 'cursor-not-allowed');
        b.setAttribute('data-bloqueado', '1');
      });
    }, 0);
  });

  // Al volver con "Atrás" (página en caché) los botones deben quedar libres
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    Array.prototype.forEach.call(document.querySelectorAll('[data-bloqueado]'), function (b) {
      b.disabled = false;
      b.classList.remove('opacity-60', 'cursor-not-allowed');
      b.removeAttribute('data-bloqueado');
    });
  });
})();
