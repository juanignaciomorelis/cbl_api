<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/*
 * Trait para manipular archivos
 */

trait fileManagementTrait{

    //La version 8.1 de PHP no permite declarar constantes dentro de los traits

    public function getUserLogo($idUserLogo, $country, $type = null){

        $url = $this->getUrl($type);

        $logoUrl = $url . '/files/usuarios/' . $idUserLogo;

        return $this->SanitizeUrlApi($logoUrl, $country, $type);
    }

    /*
     * Ex
     * fileType: 'image', //Tipo de imagen
     * params: jpg, png, gif o * //Extencion de la imagen
     * file: //ruta del archivo (path o url)
     */
    /*public function fileToBase64($fileType, $params, $file) {
        return 'data:' . $fileType . '/' . $params . ';base64,' . base64_encode(file_get_contents($file));
        $imageBase64 = "data:image/png;base64," . base64_encode(file_get_contents($imagePath));
    }*/

    public function fileToBase64($fileType, $params, $file) {
        try {
            // Si es URL, usar Http de Laravel
            if (filter_var($file, FILTER_VALIDATE_URL)) {
                $response = \Illuminate\Support\Facades\Http::timeout(10)
                    ->withOptions([
                        'verify' => env('APP_ENV') !== 'local',
                        'stream' => false
                    ])
                    ->get($file);

                if (!$response->successful()) {
                    logger()->warning("No se pudo obtener el archivo: {$file}");
                    return '';
                }

                $content = $response->body();

                // Intentar detectar el tipo de imagen desde los headers
                $contentType = $response->header('Content-Type');
                if ($contentType && str_starts_with($contentType, 'image/')) {
                    $mimeType = $contentType;
                } else {
                    // Detectar desde el contenido
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = finfo_buffer($finfo, $content);
                    finfo_close($finfo);
                }
            } else {
                // Si es ruta local
                if (!file_exists($file)) {
                    logger()->warning("Archivo local no encontrado: {$file}");
                    return '';
                }
                $content = file_get_contents($file);
                $mimeType = mime_content_type($file);
            }

            if (empty($content)) {
                return '';
            }

            // Si no se detectó el tipo MIME, usar el parámetro por defecto
            if (empty($mimeType) || $mimeType === 'application/octet-stream') {
                $mimeType = $fileType . '/' . ($params === '*' ? 'png' : $params);
            }

            return 'data:' . $mimeType . ';base64,' . base64_encode($content);
        } catch (\Exception $e) {
            logger()->error("Error al convertir archivo a base64: " . $e->getMessage());
            return '';
        }
    }

    public function getFileBudgetTemplatePersonalized($last, $templateNombre, $country){

        $url = $this->getUrl('pdf');

        $fileUrl = $last ? $url . '/fe/TemplateFactura_' . $templateNombre . 'Final.pdf'
                         : $url . '/fe/TemplateFactura_' . $templateNombre . '.pdf';

        $fileUrl = $this->SanitizeUrlApi($fileUrl, $country, 'pdf');

        //Crea un archivo temporal para almacenar el PDF ////
        $response = Http::get($fileUrl);

        $pdfContent = $response->body();

        $tempFile = tempnam(sys_get_temp_dir(), 'pdf_');

        file_put_contents($tempFile, $pdfContent);
        /////////////////////////////////////////////////////

        return $tempFile;

    }

    public function sanitizeFileName($name)
    {
        $fileName = Str::upper($name); //todo a mayuscula

        $fileName = strtr($fileName, [
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U',
            'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U',
            'Ä' => 'A', 'Ë' => 'E', 'Ï' => 'I', 'Ö' => 'O', 'Ü' => 'U',
            'Ñ' => 'N', 'Ç' => 'C'
        ]); //Reemplazar tildes

        $fileName = preg_replace('/[^A-Z0-9 ]/', '', $fileName); //Elimina caracteres especiales

        $fileName = Str::replace(' ', '_', $fileName); //Reemplaza espacios por guion bajo

        $fileName = preg_replace('/_+/', '_', $fileName); //Elimina guiones bajos seguidos

        return $fileName;
    }

    private function getUrl($type): string
    {
        if (!$type) {
            return config('app.prod_url');
        }

        if (env('APP_ENV') === 'local') {
            $url = Request::root();
            if ($type == 'pdf') {
                $url = str_replace('-api', '', $url);
            }
            return $url;
        }

        return config('app.prod_url');
    }

    private function SanitizeUrlApi($url, $country, $type = null){
        //Sanitiza la URL
        $parsedUrl = parse_url($url);

        $filteredUrl = (env('APP_ENV') == 'local' && $type && $parsedUrl['scheme'] == 'https')
                     ? str_replace('https', 'http', $url)
                     : $url;

        $urlCountry = str_replace(".com", config('countries.url.' . $country), $filteredUrl);

        return strpos($urlCountry, '-api') ? str_replace('-api', '', $urlCountry) : $urlCountry;
    }

}
