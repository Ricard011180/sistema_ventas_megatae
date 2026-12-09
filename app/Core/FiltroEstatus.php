<?php
/**
 * FiltroEstatus: 1er filtro de validación de pago (Gestión de estatus), según la compañía del trámite.
 *   MOVISTAR: se gestiona por línea (numero_asignado); pasa con estatus actual ACTIVO y estatus pago CORRIENTE.
 *   BAIT:     se gestiona por ICC; pasa solo con estatus actual ACTIVO (no usa estatus pago).
 * Es la única definición de la regla: la usan la Gestión de estatus y las gestiones siguientes
 * (vinculación, SNS, llamadas).
 */
class FiltroEstatus
{
    /** Condición SQL sobre solicitudes_pospago: el trámite pasa el filtro de estatus. */
    const SQL = "(estatus_actual = 'ACTIVO' AND (compania_original = 'BAIT' OR estatus_pago = 'CORRIENTE'))";

    /** Lo mismo que SQL, en PHP. */
    public static function pasa($compania, $estatusActual, $estatusPago)
    {
        if ((string) $estatusActual !== 'ACTIVO') {
            return false;
        }
        return strtoupper((string) $compania) === 'BAIT' || (string) $estatusPago === 'CORRIENTE';
    }

    /** Texto de la regla para mostrar en pantalla. */
    public static function regla($compania)
    {
        return strtoupper((string) $compania) === 'BAIT'
            ? 'estatus actual ACTIVO'
            : 'estatus actual ACTIVO y estatus pago CORRIENTE';
    }
}
