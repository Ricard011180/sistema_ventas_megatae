<?php
/**
 * VinculacionApi: consulta en la API de distribuidores si una línea (DN) está vinculada.
 *   GET {url}/enrolamiento/{dn}  con la API key y el consumerName en headers.
 * La configuración (URL, credenciales y cómo leer la respuesta) está en app/config.php:
 * define('VINCULACION_API', [...]) (config.php NO se sube al repositorio; ver config.example.php).
 *
 * consultar() nunca lanza excepciones: devuelve
 *   ['estado' => 'VINCULADO' | 'NO VINCULADO' | 'ERROR', 'detalle' => string, 'http' => int, 'respuesta' => string]
 * Con ERROR (sin conexión, credenciales, respuesta no reconocida) el trámite NO se modifica.
 */
class VinculacionApi
{
    const VINCULADO    = 'VINCULADO';
    const NO_VINCULADO = 'NO VINCULADO';
    const ERROR        = 'ERROR';

    private $cfg;

    public function __construct()
    {
        $this->cfg = (defined('VINCULACION_API') && is_array(VINCULACION_API)) ? VINCULACION_API : [];
    }

    /** ¿Está configurada (URL y API key)? */
    public function configurada()
    {
        return !empty($this->cfg['url']) && !empty($this->cfg['api_key']);
    }

    public function consultar($dn)
    {
        $dn = preg_replace('/\D/', '', (string) $dn);
        if (strlen($dn) !== 10) {
            return $this->res(self::ERROR, 'La línea debe tener 10 dígitos.');
        }
        if (!$this->configurada()) {
            return $this->res(self::ERROR, 'Falta configurar la API de vinculación en app/config.php (VINCULACION_API: URL y API key).');
        }
        if (!function_exists('curl_init')) {
            return $this->res(self::ERROR, 'La extensión curl de PHP no está habilitada.');
        }

        $url = str_replace('{dn}', rawurlencode($dn), $this->cfg['url']);
        $headers = ['Accept: application/json'];
        $headers[] = ($this->cfg['header_api_key'] ?? 'x-api-key') . ': ' . $this->cfg['api_key'];
        if (!empty($this->cfg['consumer_name'])) {
            $headers[] = ($this->cfg['header_consumer'] ?? 'consumerName') . ': ' . $this->cfg['consumer_name'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => (int) ($this->cfg['timeout'] ?? 15),
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $cuerpo = curl_exec($ch);
        $http   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);

        if ($cuerpo === false) {
            return $this->res(self::ERROR, 'No se pudo conectar con la API: ' . $err);
        }
        $cuerpo = (string) $cuerpo;
        $corto = mb_substr($cuerpo, 0, 1500, 'UTF-8');

        if (in_array($http, array_map('intval', (array) ($this->cfg['http_no_vinculado'] ?? [])), true)) {
            return $this->res(self::NO_VINCULADO, 'La API respondió ' . $http . ' (línea no encontrada / no vinculada).', $http, $corto);
        }
        if ($http === 401 || $http === 403) {
            return $this->res(self::ERROR, 'La API rechazó las credenciales (HTTP ' . $http . '). Revisa API key y consumerName.', $http, $corto);
        }
        if ($http < 200 || $http >= 300) {
            return $this->res(self::ERROR, 'La API respondió HTTP ' . $http . '.', $http, $corto);
        }

        $json = json_decode($cuerpo, true);
        if (!is_array($json)) {
            return $this->res(self::ERROR, 'La respuesta de la API no es JSON.', $http, $corto);
        }

        $valor = $this->leerValor($json);
        if ($valor === null) {
            return $this->res(self::ERROR, 'No reconocí en la respuesta si la línea está vinculada. Indica el campo en app/config.php (VINCULACION_API, \'campo\').', $http, $corto);
        }
        $vinc = $this->esVinculado($valor);
        if ($vinc === null) {
            return $this->res(self::ERROR, 'Valor no reconocido en la respuesta: ' . $this->texto($valor) . '. Agrégalo en \'valores_vinculado\' o \'valores_no_vinculado\'.', $http, $corto);
        }
        return $this->res($vinc ? self::VINCULADO : self::NO_VINCULADO, 'Respuesta de la API: ' . $this->texto($valor) . '.', $http, $corto);
    }

    /** Valor que indica la vinculación: por la ruta configurada ('data.enrolado') o detectado. */
    private function leerValor(array $json)
    {
        $campo = trim((string) ($this->cfg['campo'] ?? ''));
        if ($campo !== '') {
            $v = $json;
            foreach (explode('.', $campo) as $k) {
                if (!is_array($v) || !array_key_exists($k, $v)) {
                    return null;
                }
                $v = $v[$k];
            }
            return is_scalar($v) || $v === null ? ($v === null ? '' : $v) : null;
        }
        // Detección: primera llave con "vincul" / "enrol" / "linked" cuyo valor sea reconocible
        $encontrado = null;
        $buscar = function ($nodo) use (&$buscar, &$encontrado) {
            foreach ($nodo as $k => $v) {
                if ($encontrado !== null) return;
                if (is_array($v)) { $buscar($v); continue; }
                if (is_string($k) && preg_match('/(vincul|enrol|linked)/i', $k) && $this->esVinculado($v) !== null) {
                    $encontrado = $v;
                }
            }
        };
        $buscar($json);
        return $encontrado;
    }

    /** true / false / null (no reconocido). */
    private function esVinculado($v)
    {
        if (is_bool($v)) return $v;
        $t = $this->norm($v);
        $si = array_map([$this, 'norm'], (array) ($this->cfg['valores_vinculado'] ?? []));
        $no = array_map([$this, 'norm'], (array) ($this->cfg['valores_no_vinculado'] ?? []));
        if (in_array($t, $no, true)) return false;   // primero "NO VINCULADO" (contiene "VINCULADO")
        if (in_array($t, $si, true)) return true;
        return null;
    }

    private function norm($v)
    {
        $t = mb_strtolower(trim((string) (is_bool($v) ? ($v ? 'true' : 'false') : $v)), 'UTF-8');
        return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', '_' => ' ']);
    }

    private function texto($v)
    {
        return is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
    }

    private function res($estado, $detalle, $http = 0, $respuesta = '')
    {
        return ['estado' => $estado, 'detalle' => $detalle, 'http' => $http, 'respuesta' => $respuesta];
    }
}
