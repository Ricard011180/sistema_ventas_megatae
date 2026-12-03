<?php
/**
 * OfertaController
 * Panel "Ofertas": el ENCARGADO (o ADMIN) sube imágenes/ofertas
 * comerciales que luego se muestran en el panel del VENDEDOR.
 * Accesible para ADMIN y ENCARGADO.
 */
class OfertaController extends Controller
{
    private $ofertaModel;
    private $carpetaUploads;

    const EXTENSIONES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    const TAMANO_MAXIMO_BYTES = 5 * 1024 * 1024; // 5 MB

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'ENCARGADO']);
        $this->ofertaModel = $this->model('Oferta');
        // app/Controllers -> app -> raíz del proyecto -> public/uploads/ofertas
        $this->carpetaUploads = dirname(__DIR__, 2) . '/uploads/ofertas/';
    }

    // GET /oferta/index -> tabla + modal de subida | POST -> sube la imagen
    public function index()
    {
        $data = [
            'vistaActual' => 'ofertas',
            'ofertas'     => $this->ofertaModel->getAll(),
            'titulo'      => '',
            'error'       => '',
            'exito'       => '',
            'abrirModal'  => false,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = array_merge($data, $this->subir());
        }

        $this->view('oferta/index', $data);
    }

    // POST /oferta/toggle -> activa/desactiva una oferta
    public function toggle()
    {
        $id = $_POST['oferta_id'] ?? '';
        if ($id !== '') {
            $this->ofertaModel->toggleActivo($id);
        }
        $this->redirect('oferta/index');
    }

    // POST /oferta/eliminar -> borra la oferta (registro + archivo)
    public function eliminar()
    {
        $id = $_POST['oferta_id'] ?? '';

        if ($id !== '') {
            $oferta = $this->ofertaModel->getById($id);
            if ($oferta) {
                $rutaArchivo = $this->carpetaUploads . $oferta['imagen'];
                if (file_exists($rutaArchivo)) {
                    unlink($rutaArchivo);
                }
                $this->ofertaModel->delete($id);
            }
        }

        $this->redirect('oferta/index');
    }

    // Valida y guarda la imagen subida
    private function subir()
    {
        $titulo = trim($_POST['titulo'] ?? '');
        $archivo = $_FILES['imagen'] ?? null;

        $resultado = [
            'titulo'     => $titulo,
            'error'      => '',
            'exito'      => '',
            'abrirModal' => false,
        ];

        if (empty($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
            $resultado['error'] = 'Debes seleccionar una imagen válida.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        if ($archivo['size'] > self::TAMANO_MAXIMO_BYTES) {
            $resultado['error'] = 'La imagen no debe pesar más de 5 MB.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            $resultado['error'] = 'Formato no permitido. Usa JPG, PNG, GIF o WEBP.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        // Verificación real de que el archivo es una imagen (no solo la extensión)
        if (@getimagesize($archivo['tmp_name']) === false) {
            $resultado['error'] = 'El archivo no parece ser una imagen válida.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        if (!is_dir($this->carpetaUploads)) {
            mkdir($this->carpetaUploads, 0775, true);
        }

        $nombreArchivo = uniqid('oferta_', true) . '.' . $extension;
        $rutaDestino = $this->carpetaUploads . $nombreArchivo;

        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            $resultado['error'] = 'No se pudo guardar la imagen en el servidor.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $ok = $this->ofertaModel->create([
            'titulo'     => $titulo !== '' ? $titulo : null,
            'imagen'     => $nombreArchivo,
            'creado_por' => $_SESSION['nombre'],
        ]);

        if (!$ok) {
            $resultado['error'] = 'Ocurrió un error al guardar la oferta.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $resultado['exito'] = 'Oferta subida correctamente.';
        $resultado['titulo'] = '';
        $resultado['ofertas'] = $this->ofertaModel->getAll();

        return $resultado;
    }
}
