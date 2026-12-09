/**
 * Búsqueda en tiempo real reutilizable.
 *
 * Uso en una vista:
 *   <form method="GET" action="..." data-busqueda-vivo="idResultados,idContador">
 *     <input type="text" name="q">                ← busca al dejar de escribir (300 ms)
 *     <select name="estado">                       ← busca al cambiar
 *     <a href="..." data-vivo-limpiar>×</a>        ← (opcional) limpia y busca; se oculta si el campo está vacío
 *   </form>
 *
 * Pide la misma página al servidor sin recargar y reemplaza el contenido de los
 * elementos cuyos id se indican en data-busqueda-vivo (tabla, paginación, contador...).
 * Los formularios con id y atributo data-vivo-sync copian su "action" y sus campos
 * ocultos de la respuesta (así conservan la búsqueda al guardar/eliminar).
 * Si la sesión venció (la respuesta no trae los elementos), navega normal.
 */
(function () {
    'use strict';

    function iniciar(form) {
        var ids = form.getAttribute('data-busqueda-vivo').split(',')
            .map(function (s) { return s.trim(); }).filter(Boolean);
        if (!ids.length) return;

        var temporizador = null, secuencia = 0;
        var base = (form.getAttribute('action') || location.pathname).split('?')[0];
        var textos = form.querySelectorAll('input[type=text], input[type=search]');
        var limpiar = form.querySelector('[data-vivo-limpiar]');

        function actualizarLimpiar() {
            if (!limpiar) return;
            var hayTexto = Array.prototype.some.call(textos, function (i) { return i.value.trim() !== ''; });
            limpiar.classList.toggle('hidden', !hayTexto);
        }

        function buscar() {
            var n = ++secuencia;
            var destino = base + '?' + new URLSearchParams(new FormData(form)).toString();
            var cajas = ids.map(function (id) { return document.getElementById(id); });
            cajas.forEach(function (c) { if (c) { c.style.transition = 'opacity .15s'; c.style.opacity = '0.55'; } });

            fetch(destino, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    if (n !== secuencia) return;                 // llegó una respuesta más vieja
                    var doc = new DOMParser().parseFromString(html, 'text/html');

                    for (var k = 0; k < ids.length; k++) {
                        if (cajas[k] && !doc.getElementById(ids[k])) { location.href = destino; return; }
                    }
                    ids.forEach(function (id, k) {
                        var nuevo = doc.getElementById(id);
                        if (cajas[k] && nuevo) cajas[k].innerHTML = nuevo.innerHTML;
                    });

                    // Formularios fuera de la tabla que deben recordar la búsqueda
                    document.querySelectorAll('form[id][data-vivo-sync]').forEach(function (f) {
                        var nf = doc.getElementById(f.id);
                        if (!nf) return;
                        if (nf.hasAttribute('action')) f.setAttribute('action', nf.getAttribute('action'));
                        nf.querySelectorAll('input[type=hidden][name]').forEach(function (h) {
                            var actual = f.querySelector('input[type=hidden][name="' + h.name + '"]');
                            if (actual && !actual.id) actual.value = h.value;
                        });
                    });

                    history.replaceState(null, '', destino);
                    cajas.forEach(function (c) { if (c) c.style.opacity = ''; });
                })
                .catch(function () {
                    if (n === secuencia) cajas.forEach(function (c) { if (c) c.style.opacity = ''; });
                });
        }

        function programar(ms) {
            clearTimeout(temporizador);
            temporizador = setTimeout(buscar, ms);
        }

        form.addEventListener('input', function (e) {
            var t = e.target;
            if (t.matches('input[type=text], input[type=search]')) { actualizarLimpiar(); programar(300); }
        });
        form.addEventListener('change', function (e) {
            if (e.target.matches('select, input[type=date], input[type=checkbox], input[type=radio]')) programar(0);
        });
        form.addEventListener('submit', function (e) {   // Enter: busca sin recargar
            e.preventDefault();
            programar(0);
        });
        form.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && e.target.matches('input[type=text], input[type=search]') && e.target.value !== '') {
                e.target.value = '';
                actualizarLimpiar();
                programar(0);
            }
        });
        if (limpiar) {
            limpiar.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();                       // que no se active el overlay de carga
                Array.prototype.forEach.call(textos, function (i) { i.value = ''; });
                actualizarLimpiar();
                programar(0);
                if (textos[0]) textos[0].focus();
            });
        }
        actualizarLimpiar();
    }

    function arrancar() {
        document.querySelectorAll('form[data-busqueda-vivo]').forEach(iniciar);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', arrancar);
    else arrancar();
})();
