<?php

class SimpleXlsxWriter
{
    // Índices de estilo (deben coincidir con el orden definido en stylesXml())
    const ESTILO_NORMAL          = 0;  // texto normal, sin borde
    const ESTILO_ENCABEZADO      = 1;  // blanco, negritas, fondo azul, centrado
    const ESTILO_CELDA           = 2;  // texto normal, con borde
    const ESTILO_AZUL            = 3;  // negritas azul, con borde (compañía/producto/vendedor)
    const ESTILO_NUMERO          = 4;  // número (2 decimales), alineado a la derecha, con borde
    const ESTILO_NUMERO_VERDE    = 5;  // número verde negritas, alineado a la derecha (utilidad/comisión)
    const ESTILO_NEGRITA         = 6;  // texto negritas negro, con borde (ICC)
    const ESTILO_TOTAL           = 7;  // texto negritas, fondo gris (fila de totales)
    const ESTILO_TOTAL_NUMERO    = 8;  // número negritas, fondo gris, alineado a la derecha
    const ESTILO_TOTAL_VERDE     = 9;  // número verde negritas, fondo gris, alineado a la derecha
    const ESTILO_ENTERO          = 10; // entero (sin decimales), alineado a la derecha, con borde
    const ESTILO_TOTAL_ENTERO    = 11; // entero negritas, fondo gris, alineado a la derecha

    private $hojas = [];

    // Agrega una hoja. $filas es un arreglo de filas (cada una un arreglo de celdas).
    public function agregarHoja($nombre, array $filas)
    {
        $this->hojas[] = ['nombre' => $nombre, 'filas' => $filas];
    }

    // Genera el .xlsx, manda los headers de descarga y termina la ejecución.
    public function descargar($nombreArchivo)
    {
        if (!class_exists('ZipArchive')) {
            // Si el hosting no tiene la extensión Zip activada, avisamos claro
            // en vez de generar un archivo corrupto.
            header('Content-Type: text/plain; charset=UTF-8');
            echo "No se pudo generar el Excel: la extensión ZipArchive de PHP no está disponible en este servidor.\n";
            echo "Pide a tu hosting/soporte que active la extensión \"zip\" de PHP (en cPanel: PHP Extensions > zip).";
            exit;
        }

        $rutaTemporal = tempnam(sys_get_temp_dir(), 'xlsx_');

        $zip = new ZipArchive();
        $zip->open($rutaTemporal, ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('docProps/core.xml', $this->coreXml());
        $zip->addFromString('docProps/app.xml', $this->appXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        foreach ($this->hojas as $indice => $hoja) {
            $numero = $indice + 1;
            $zip->addFromString("xl/worksheets/sheet{$numero}.xml", $this->hojaXml($hoja['filas']));
        }

        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Cache-Control: max-age=0');
        header('Content-Length: ' . filesize($rutaTemporal));

        readfile($rutaTemporal);
        unlink($rutaTemporal);
        exit;
    }

    private function contentTypesXml()
    {
        $overridesHojas = '';
        foreach ($this->hojas as $indice => $hoja) {
            $numero = $indice + 1;
            $overridesHojas .= '<Override PartName="/xl/worksheets/sheet' . $numero . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overridesHojas
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private function relsXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function coreXml()
    {
        $fecha = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:creator>Sistema de Ventas</dc:creator>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $fecha . '</dcterms:created>'
            . '</cp:coreProperties>';
    }

    private function appXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>PHP</Application>'
            . '</Properties>';
    }

    private function workbookXml()
    {
        $sheetsXml = '';
        foreach ($this->hojas as $indice => $hoja) {
            $numero = $indice + 1;
            $sheetsXml .= '<sheet name="' . $this->escaparXml($hoja['nombre']) . '" sheetId="' . $numero . '" r:id="rId' . $numero . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml()
    {
        $relsSheets = '';
        $siguienteId = 1;
        foreach ($this->hojas as $indice => $hoja) {
            $numero = $indice + 1;
            $relsSheets .= '<Relationship Id="rId' . $numero . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $numero . '.xml"/>';
            $siguienteId = $numero + 1;
        }
        $relsSheets .= '<Relationship Id="rId' . $siguienteId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $relsSheets
            . '</Relationships>';
    }

    // Catálogo fijo de fuentes/rellenos/bordes/formatos y las 12 combinaciones
    // (cellXfs) usadas por las constantes ESTILO_*.
    private function stylesXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'                            // 0 normal
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 1 blanco negritas (encabezado)
            . '<font><b/><sz val="11"/><color rgb="FF1F4E79"/><name val="Calibri"/></font>' // 2 azul negritas
            . '<font><b/><sz val="11"/><color rgb="FF1E7B34"/><name val="Calibri"/></font>' // 3 verde negritas
            . '<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>' // 4 negro negritas
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F4E79"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD9D9D9"/></left><right style="thin"><color rgb="FFD9D9D9"/></right><top style="thin"><color rgb="FFD9D9D9"/></top><bottom style="thin"><color rgb="FFD9D9D9"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                                                              // 0 normal
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 1 encabezado
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'                                                                              // 2 celda
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'                                                                // 3 azul
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 4 numero
            . '<xf numFmtId="164" fontId="3" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 5 numero verde
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'                                                                // 6 negrita
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'                                                  // 7 total
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 8 total numero
            . '<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 9 total verde
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 10 entero
            . '<xf numFmtId="165" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' // 11 total entero
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function hojaXml($filas)
    {
        $maxColumnas = 0;
        foreach ($filas as $fila) {
            $maxColumnas = max($maxColumnas, count($fila));
        }

        $colsXml = $maxColumnas > 0
            ? '<cols><col min="1" max="' . $maxColumnas . '" width="20" customWidth="1"/></cols>'
            : '';

        $filasXml = '';
        foreach ($filas as $numeroFila => $fila) {
            $r = $numeroFila + 1;
            $celdasXml = '';

            foreach ($fila as $indiceColumna => $celda) {
                $columna = $this->letraColumna($indiceColumna + 1);
                $ref = $columna . $r;
                $estilo = $celda['estilo'] ?? self::ESTILO_NORMAL;

                if (($celda['tipo'] ?? 'texto') === 'numero') {
                    $valor = $celda['valor'];
                    if ($valor === null || $valor === '') {
                        $celdasXml .= '<c r="' . $ref . '" s="' . $estilo . '"/>';
                    } else {
                        $celdasXml .= '<c r="' . $ref . '" s="' . $estilo . '"><v>' . $this->escaparXml((string) $valor) . '</v></c>';
                    }
                } else {
                    $texto = $this->escaparXml((string) ($celda['valor'] ?? ''));
                    $celdasXml .= '<c r="' . $ref . '" s="' . $estilo . '" t="inlineStr"><is><t xml:space="preserve">' . $texto . '</t></is></c>';
                }
            }

            $filasXml .= '<row r="' . $r . '">' . $celdasXml . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $filasXml . '</sheetData>'
            . '</worksheet>';
    }

    // Convierte un número de columna (1, 2, 3...) a letra de Excel (A, B, C... AA, AB...)
    private function letraColumna($numero)
    {
        $letra = '';
        while ($numero > 0) {
            $resto = ($numero - 1) % 26;
            $letra = chr(65 + $resto) . $letra;
            $numero = intdiv($numero - 1, 26);
        }
        return $letra;
    }

    private function escaparXml($texto)
    {
        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}