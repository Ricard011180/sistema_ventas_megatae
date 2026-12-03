<?php
/**
 * Envío de trámites Pospago REALIZADOS a la tabla control_sim (otra base de datos).
 *
 * 'base'    => nombre REAL de la base en el servidor (el que usa tu hosting, no el alias).
 * 'tabla'   => tabla destino.
 * 'usuario' / 'clave' => dejar en null para usar el mismo usuario/contraseña del sistema
 *              (sirve cuando ese usuario tiene permiso en las dos bases).
 * 'columnas' => columna_destino => campo de solicitudes_pospago.
 * 'fijos'    => columna_destino => valor fijo.
 * 'activo'   => false para pausar el envío sin quitar el código.
 */
return [
    'activo'  => true,
    'base'    => 'control_sim_desarollo',
    'tabla'   => 'chip_propuesta',
    'usuario' => null,
    'clave'   => null,

    'columnas' => [
        'icc'           => 'icc',
        'dn'            => 'numero_asignado',
        'pdv'           => 'nombre_completo',
        'vendedor'      => 'asesor_nombre',
        'monto_recarga' => 'plan_precio',
        'folio_recarga' => 'numero_orden',
        'fecha_recarga' => 'fecha_creacion',
        'fecha_plan'    => 'fecha_creacion',
        'fecha_entrega' => 'fecha_creacion',
        'nombre_plan'   => 'plan_nombre',
        'monto_plan'    => 'plan_precio',
    ],

    'fijos' => [
        'producto'    => 'POSPAGO',
        'responsable' => 'TIENDAS',
        'compania'    => 'MOVISTAR',
    ],
];
