<?php
/**
 * CloudinaryUploader
 * Cliente mínimo por REST (cURL) para PHP 7.4, sin SDK ni Composer.
 *
 * Las INE se suben con type=authenticated: NO tienen URL pública. Solo se
 * pueden ver con una URL firmada, que genera el servidor y que nunca se
 * entrega al navegador (el controlador descarga la imagen y la sirve solo
 * a los roles autorizados).
 */
class CloudinaryUploader
{
    private $cloud;
    private $apiKey;
    private $apiSecret;
    private $carpeta;

    public function __construct()
    {
        // Credenciales en app/config.php: define('CLOUDINARY', [...])
        if (!defined('CLOUDINARY') || !is_array(CLOUDINARY)) {
            throw new RuntimeException('Falta la configuración de Cloudinary (CLOUDINARY) en app/config.php');
        }
        $cfg = CLOUDINARY;

        foreach (['cloud_name', 'api_key', 'api_secret'] as $k) {
            if (empty($cfg[$k]) || strpos($cfg[$k], 'TU_') === 0) {
                throw new RuntimeException('Configura tus credenciales de Cloudinary en app/config.php');
            }
        }

        $this->cloud     = $cfg['cloud_name'];
        $this->apiKey    = $cfg['api_key'];
        $this->apiSecret = $cfg['api_secret'];
        $this->carpeta   = $cfg['carpeta'] ?? 'ine_pospago';
    }

    /**
     * Sube una imagen como privada.
     * @return array ['public_id' => ..., 'version' => ..., 'formato' => ...]
     */
    public function subirImagenPrivada($rutaArchivo, $carpeta = null)
    {
        $params = [
            'folder'    => $carpeta ?: $this->carpeta,
            'timestamp' => time(),
            'type'      => 'authenticated',
        ];
        $params['signature'] = $this->firmar($params);
        $params['api_key']   = $this->apiKey;
        $params['file']      = new CURLFile($rutaArchivo);

        $resp = $this->post('image/upload', $params);

        if (empty($resp['public_id']) || !isset($resp['version'])) {
            throw new RuntimeException('Cloudinary no devolvió los datos esperados.');
        }

        return [
            'public_id' => $resp['public_id'],
            'version'   => (string) $resp['version'],
            'formato'   => $resp['format'] ?? 'jpg',
        ];
    }

    /** Elimina una imagen (p. ej. si falla el guardado en BD). */
    public function eliminar($publicId)
    {
        $params = [
            'public_id' => $publicId,
            'timestamp' => time(),
            'type'      => 'authenticated',
        ];
        $params['signature'] = $this->firmar($params);
        $params['api_key']   = $this->apiKey;

        try {
            $this->post('image/destroy', $params);
            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    /** URL firmada para una imagen type=authenticated (solo uso en servidor). */
    public function urlFirmada($publicId, $version, $formato, $transformacion = 'c_limit,w_1400,q_auto')
    {
        $aFirmar = $transformacion . '/v' . $version . '/' . $publicId . '.' . $formato;
        $firma   = substr(
            strtr(base64_encode(sha1($aFirmar . $this->apiSecret, true)), '+/', '-_'),
            0,
            8
        );

        return 'https://res.cloudinary.com/' . $this->cloud
            . '/image/authenticated/s--' . $firma . '--/' . $aFirmar;
    }

    /** Descarga una URL desde el servidor. @return array ['cuerpo' => ..., 'tipo' => ...] */
    public function descargar($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $cuerpo = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tipo   = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $err    = curl_error($ch);
        curl_close($ch);

        if ($cuerpo === false || $codigo !== 200) {
            throw new RuntimeException('No se pudo obtener la imagen (' . ($err ?: 'HTTP ' . $codigo) . ').');
        }
        return ['cuerpo' => $cuerpo, 'tipo' => $tipo];
    }

    // ---------------------------------------------------------

    /** SHA-1 hex de "k=v&k=v" (orden alfabético) + api_secret. */
    private function firmar(array $params)
    {
        ksort($params);
        $pares = [];
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null) {
                continue;
            }
            $pares[] = $k . '=' . $v;
        }
        return sha1(implode('&', $pares) . $this->apiSecret);
    }

    private function post($endpoint, array $params)
    {
        $url = 'https://api.cloudinary.com/v1_1/' . $this->cloud . '/' . $endpoint;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $params,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Error de conexión con Cloudinary: ' . $err);
        }

        $json = json_decode($raw, true);
        if (!is_array($json)) {
            throw new RuntimeException('Respuesta inválida de Cloudinary.');
        }
        if (isset($json['error']['message'])) {
            throw new RuntimeException('Cloudinary: ' . $json['error']['message']);
        }
        return $json;
    }
}
