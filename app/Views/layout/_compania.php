<?php
/**
 * Etiqueta de la compañía de un trámite Pospago (columna compania_original).
 * Uso en las vistas: <?= badgeCompania($fila['compania_original'] ?? null) ?>
 */
if (!function_exists('badgeCompania')) {
    function badgeCompania($compania)
    {
        $c = strtoupper(trim((string) $compania));
        $estilos = [
            'MOVISTAR' => 'bg-sky-100 text-sky-700',
            'BAIT'     => 'bg-orange-100 text-orange-700',
        ];
        if (!isset($estilos[$c])) {
            return '<span class="text-slate-400">—</span>';
        }
        return '<span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold tracking-wide ' . $estilos[$c] . '">'
             . $c . '</span>';
    }
}
