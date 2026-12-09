<?php
/**
 * Envío de trámites Pospago REALIZADOS a la tabla control_sim.
 *
 * 'base'    => nombre REAL de la base en el servidor.
 * 'tabla'   => tabla destino.
 * 'usuario' / 'clave' => dejar en null para usar el mismo usuario/contraseña del sistema.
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
        'compania'      => 'compania_original',   // MOVISTAR o BAIT, la elegida en la solicitud
    ],

    'fijos' => [
        'producto'    => 'POSPAGO',
        'responsable' => 'TIENDAS',
    ],
];
