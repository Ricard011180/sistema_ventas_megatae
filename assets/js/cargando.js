/**
 * Indicador de carga de página.
 * Muestra un overlay con spinner cuando se navega (enlaces, paginación,
 * pestañas) o se envía un formulario, y una barra superior al abrir la página.
 * No interfiere con descargas (enlaces "exportar"/download), target=_blank,
 * ni con formularios cancelados por un confirm().
 */
(function () {
    'use strict';

    var estilos = document.createElement('style');
    estilos.textContent =
        '#cargaOverlay{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;' +
        'background:rgba(255,255,255,.65);backdrop-filter:blur(1px)}' +
        '#cargaOverlay.activo{display:flex}' +
        '#cargaOverlay .rueda{width:44px;height:44px;border-radius:50%;border:4px solid #c7d2fe;border-top-color:#4f46e5;animation:cargaGiro .8s linear infinite}' +
        '#cargaBarra{position:fixed;top:0;left:0;height:3px;width:0;background:#4f46e5;z-index:10000;transition:width .4s ease,opacity .3s ease}' +
        '@keyframes cargaGiro{to{transform:rotate(360deg)}}';
    document.head.appendChild(estilos);

    var overlay = document.createElement('div');
    overlay.id = 'cargaOverlay';
    overlay.setAttribute('role', 'status');
    overlay.setAttribute('aria-label', 'Cargando');
    overlay.innerHTML = '<div class="rueda"></div>';

    var barra = document.createElement('div');
    barra.id = 'cargaBarra';

    function montar() {
        document.body.appendChild(overlay);
        document.body.appendChild(barra);
    }
    if (document.body) montar(); else document.addEventListener('DOMContentLoaded', montar);

    var temporizador = null;

    function mostrar() {
        overlay.classList.add('activo');
        clearTimeout(temporizador);
        temporizador = setTimeout(ocultar, 20000); // seguro: nunca se queda trabado
    }
    function ocultar() {
        clearTimeout(temporizador);
        overlay.classList.remove('activo');
    }
    window.cargandoMostrar = mostrar;
    window.cargandoOcultar = ocultar;

    // Barra de progreso al abrir la página
    barra.style.width = '70%';
    window.addEventListener('load', function () {
        barra.style.width = '100%';
        setTimeout(function () { barra.style.opacity = '0'; }, 250);
    });
    // Al volver con el botón "atrás" (bfcache) no debe quedar el overlay
    window.addEventListener('pageshow', ocultar);

    function esNavegacion(a) {
        if (!a || !a.href) return false;
        if (a.hasAttribute('download') || (a.target && a.target !== '_self')) return false;
        var h = a.getAttribute('href') || '';
        if (h.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(h)) return false;
        if (/exportar|descargar|comprobante|ine\//i.test(h)) return false; // descargas / imágenes
        if (a.hasAttribute('data-cargar')) return true;
        try {
            var u = new URL(a.href, location.href);
            return u.origin === location.origin;
        } catch (e) { return false; }
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest ? e.target.closest('a') : null;
        if (esNavegacion(a)) mostrar();
    });

    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (f.target && f.target !== '_self') return;
        // Si un confirm() o una validación lo cancelan, defaultPrevented queda en true
        setTimeout(function () {
            if (!e.defaultPrevented && !(f.hasAttribute('data-sin-carga'))) mostrar();
        }, 0);
    });

    /* =========================================================
       CONFIRMACIONES EN MODAL
       Cualquier <form> o <button> con data-confirmar="mensaje" pide
       confirmación en un modal en lugar del confirm() del navegador.
    ========================================================= */
    var modalConf = null, accionConf = null;

    function crearModalConf() {
        modalConf = document.createElement('div');
        modalConf.id = 'modalConfirmar';
        modalConf.className = 'hidden fixed inset-0 items-center justify-center bg-black/50 px-4';
        modalConf.style.zIndex = '10001';
        modalConf.setAttribute('role', 'dialog');
        modalConf.setAttribute('aria-modal', 'true');
        modalConf.innerHTML =
            '<div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">' +
            '<div class="flex items-start gap-3">' +
            '<div id="confIcono" class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center bg-indigo-100 text-indigo-600">' +
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true">' +
            '<path d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" stroke-linecap="round" stroke-linejoin="round"/></svg></div>' +
            '<div><h3 class="text-base font-bold text-slate-800">Confirmar acción</h3>' +
            '<p id="confTexto" class="text-sm text-slate-600 mt-1 break-words"></p></div></div>' +
            '<div class="flex justify-end gap-3 mt-6">' +
            '<button type="button" id="confCancelar" class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">Cancelar</button>' +
            '<button type="button" id="confAceptar" class="text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">Aceptar</button>' +
            '</div></div>';
        document.body.appendChild(modalConf);
        modalConf.addEventListener('click', function (e) { if (e.target === modalConf) cerrarConf(); });
        document.getElementById('confCancelar').addEventListener('click', cerrarConf);
        document.getElementById('confAceptar').addEventListener('click', function () {
            var fn = accionConf; cerrarConf(); if (fn) fn();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modalConf.classList.contains('flex')) cerrarConf();
        });
    }
    function cerrarConf() {
        accionConf = null;
        modalConf.classList.add('hidden'); modalConf.classList.remove('flex');
    }
    function pedirConfirmacion(msg, alAceptar) {
        if (!modalConf) crearModalConf();
        var peligro = /elimin|rechaz|borrar/i.test(msg);
        document.getElementById('confTexto').textContent = msg;
        var ok = document.getElementById('confAceptar');
        ok.textContent = /elimin/i.test(msg) ? 'Eliminar' : 'Aceptar';
        ok.className = 'text-white font-medium rounded-lg px-5 py-2.5 text-sm transition ' +
            (peligro ? 'bg-red-600 hover:bg-red-700' : 'bg-indigo-600 hover:bg-indigo-700');
        document.getElementById('confIcono').className = 'shrink-0 w-10 h-10 rounded-full flex items-center justify-center ' +
            (peligro ? 'bg-red-100 text-red-600' : 'bg-indigo-100 text-indigo-600');
        accionConf = alAceptar;
        modalConf.classList.remove('hidden'); modalConf.classList.add('flex');
        document.getElementById('confCancelar').focus();
    }

    // Disponible para scripts de las vistas: window.pedirConfirmacion('¿Seguro?', function () { ... })
    window.pedirConfirmacion = pedirConfirmacion;

    // Formularios con data-confirmar (capture: corre antes que el loader)
    document.addEventListener('submit', function (e) {
        var f = e.target;
        var msg = f.getAttribute && f.getAttribute('data-confirmar');
        var btn = e.submitter && e.submitter.getAttribute('data-confirmar') ? e.submitter : null;
        if (btn) { msg = btn.getAttribute('data-confirmar'); }
        if (!msg || f.__confirmado) { f.__confirmado = false; return; }
        e.preventDefault();
        e.stopImmediatePropagation();
        var enviador = e.submitter || null;
        pedirConfirmacion(msg, function () {
            f.__confirmado = true;
            if (f.requestSubmit) { enviador ? f.requestSubmit(enviador) : f.requestSubmit(); }
            else { f.submit(); }
            f.__confirmado = false;
        });
    }, true);
})();
