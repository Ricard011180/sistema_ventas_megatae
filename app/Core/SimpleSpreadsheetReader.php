<?php
/**
 * Lector mínimo de .xlsx (y .csv) sin Composer. Solo lee valores de la primera hoja.
 * Devuelve un arreglo de filas; cada fila es un arreglo indexado desde 0 (columna A = 0).
 * Lanza RuntimeException con mensaje apto para mostrar al usuario.
 */
class SimpleSpreadsheetReader
{
    const MAX_FILAS = 5000;
    const MAX_XML   = 20971520; // 20 MB descomprimidos por parte, protección contra zip bombs

    public static function leer($ruta, $nombreOriginal)
    {
        $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            return self::leerCsv($ruta);
        }
        if ($ext === 'xlsx') {
            return self::leerXlsx($ruta);
        }
        throw new RuntimeException('Sube un archivo .xlsx (Excel) o .csv.');
    }

    // ---------------------------------------------------------
    private static function leerCsv($ruta)
    {
        $txt = file_get_contents($ruta);
        if ($txt === false || $txt === '') {
            throw new RuntimeException('El archivo está vacío.');
        }
        if (substr($txt, 0, 3) === "\xEF\xBB\xBF") {
            $txt = substr($txt, 3);
        }
        if (!mb_check_encoding($txt, 'UTF-8')) {
            $txt = mb_convert_encoding($txt, 'UTF-8', 'ISO-8859-1');
        }
        $primera = strtok($txt, "\n");
        $delim = (substr_count($primera, ';') > substr_count($primera, ',')) ? ';' : ',';

        $filas = [];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $txt);
        rewind($fh);
        while (($f = fgetcsv($fh, 0, $delim)) !== false) {
            if ($f === [null]) {
                continue;
            }
            $filas[] = array_map('trim', $f);
            if (count($filas) > self::MAX_FILAS) {
                fclose($fh);
                throw new RuntimeException('El archivo tiene más de ' . self::MAX_FILAS . ' filas.');
            }
        }
        fclose($fh);
        return $filas;
    }

    // ---------------------------------------------------------
    private static function leerXlsx($ruta)
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('El servidor no tiene habilitada la extensión ZIP para leer Excel. Sube el archivo como .csv.');
        }
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo. ¿Es un .xlsx válido?');
        }

        try {
            $hoja = self::rutaPrimeraHoja($zip);
            $xmlHoja = self::leerParte($zip, $hoja);
            if ($xmlHoja === null) {
                throw new RuntimeException('El archivo de Excel no tiene hojas con datos.');
            }
            $compartidas = self::cargarCompartidas($zip);
        } finally {
            $zip->close();
        }

        $sx = self::xml($xmlHoja);
        $filas = [];
        if (!isset($sx->sheetData->row)) {
            return $filas;
        }

        foreach ($sx->sheetData->row as $row) {
            $fila = [];
            $max = -1;
            foreach ($row->c as $c) {
                $idx = self::indiceColumna((string) $c['r']);
                $tipo = (string) $c['t'];
                if ($tipo === 's') {
                    $val = $compartidas[(int) $c->v] ?? '';
                } elseif ($tipo === 'inlineStr') {
                    $val = '';
                    foreach ($c->is->xpath('.//*[local-name()="t"]') ?: [] as $t) {
                        $val .= (string) $t;
                    }
                } else {
                    $val = (string) $c->v;
                    // Números largos en notación científica (ej. 5.512345678E9)
                    if ($tipo !== 'str' && $tipo !== 'b' && preg_match('/^-?\d+(\.\d+)?[eE][+\-]?\d+$/', $val)) {
                        $val = sprintf('%.0f', (float) $val);
                    }
                }
                $fila[$idx] = trim($val);
                $max = max($max, $idx);
            }
            if ($max < 0) {
                continue;
            }
            $completa = [];
            for ($i = 0; $i <= $max; $i++) {
                $completa[$i] = $fila[$i] ?? '';
            }
            if (implode('', $completa) === '') {
                continue;
            }
            $filas[] = $completa;
            if (count($filas) > self::MAX_FILAS) {
                throw new RuntimeException('El archivo tiene más de ' . self::MAX_FILAS . ' filas.');
            }
        }
        return $filas;
    }

    private static function rutaPrimeraHoja(ZipArchive $zip)
    {
        $wb = self::leerParte($zip, 'xl/workbook.xml');
        $rels = self::leerParte($zip, 'xl/_rels/workbook.xml.rels');
        if ($wb !== null && $rels !== null) {
            $w = self::xml($wb);
            $r = self::xml($rels);
            $w->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $hojas = $w->xpath('//m:sheets/m:sheet');
            if ($hojas) {
                $attrs = $hojas[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = (string) $attrs['id'];
                foreach ($r->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $dest = (string) $rel['Target'];
                        return ltrim($dest[0] === '/' ? $dest : 'xl/' . $dest, '/');
                    }
                }
            }
        }
        return 'xl/worksheets/sheet1.xml';
    }

    private static function cargarCompartidas(ZipArchive $zip)
    {
        $xml = self::leerParte($zip, 'xl/sharedStrings.xml');
        if ($xml === null) {
            return [];
        }
        $sx = self::xml($xml);
        $out = [];
        foreach ($sx->si as $si) {
            $txt = '';
            foreach ($si->xpath('.//*[local-name()="t"]') ?: [] as $t) {
                $txt .= (string) $t;
            }
            $out[] = $txt;
        }
        return $out;
    }

    private static function leerParte(ZipArchive $zip, $nombre)
    {
        $st = $zip->statName($nombre);
        if ($st === false) {
            return null;
        }
        if ($st['size'] > self::MAX_XML) {
            throw new RuntimeException('El archivo es demasiado grande para procesarse.');
        }
        $c = $zip->getFromName($nombre);
        return $c === false ? null : $c;
    }

    private static function xml($contenido)
    {
        // Sin DTD/entidades: evita ataques XXE / billion laughs
        if (stripos($contenido, '<!DOCTYPE') !== false || stripos($contenido, '<!ENTITY') !== false) {
            throw new RuntimeException('El archivo contiene XML no permitido.');
        }
        $sx = simplexml_load_string($contenido, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            throw new RuntimeException('El archivo de Excel está dañado o no se pudo leer.');
        }
        return $sx;
    }

    /** "C12" -> 2 */
    private static function indiceColumna($ref)
    {
        if (!preg_match('/^([A-Za-z]+)/', $ref, $m)) {
            return 0;
        }
        $n = 0;
        foreach (str_split(strtoupper($m[1])) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }
}
