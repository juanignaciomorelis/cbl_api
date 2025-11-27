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
        // URL remota
        if (filter_var($file, FILTER_VALIDATE_URL)) {
            // 1) cURL si está disponible (no depende de allow_url_fopen)
            if (function_exists('curl_version')) {
                $ch = curl_init($file);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => 15,
                    CURLOPT_FAILONERROR => true,
                ]);
                // Para entornos de desarrollo con cert autofirmado:
                if (env('CURL_INSECURE', false)) {
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                }
                $data = curl_exec($ch);
                $err  = curl_error($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($data === false || $code >= 400) {
                    error_log("fileToBase64: curl error HTTP {$code} - {$err} - URL: {$file}");
                    // intentar fallback a file_get_contents si está permitido
                    if (ini_get('allow_url_fopen')) {
                        $data = @file_get_contents($file);
                        if ($data === false) return null;
                    } else {
                        return null;
                    }
                }

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_buffer($finfo, $data) ?: ($fileType . '/' . $params);
                finfo_close($finfo);

                return 'data:' . $mime . ';base64,' . base64_encode($data);
            }

            // 2) Guzzle si está instalado
            if (class_exists('\GuzzleHttp\Client')) {
                try {
                    $client = new \GuzzleHttp\Client(['verify' => !env('CURL_INSECURE', false)]);
                    $resp = $client->get($file);
                    if ($resp->getStatusCode() >= 400) {
                        error_log("fileToBase64: guzzle HTTP {$resp->getStatusCode()} - URL: {$file}");
                        return null;
                    }
                    $data = $resp->getBody()->getContents();
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_buffer($finfo, $data) ?: ($fileType . '/' . $params);
                    finfo_close($finfo);
                    return 'data:' . $mime . ';base64,' . base64_encode($data);
                } catch (\Throwable $e) {
                    error_log("fileToBase64: guzzle error - " . $e->getMessage());
                    return null;
                }
            }

            // 3) file_get_contents si allow_url_fopen = On
            if (ini_get('allow_url_fopen')) {
                $data = @file_get_contents($file);
                if ($data === false) return null;
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_buffer($finfo, $data) ?: ($fileType . '/' . $params);
                finfo_close($finfo);
                return 'data:' . $mime . ';base64,' . base64_encode($data);
            }

            // Ninguna opción disponible
            error_log("fileToBase64: no curl, no guzzle y allow_url_fopen deshabilitado - URL: {$file}");
            return null;
        }

        // Ruta local
        if (is_readable($file)) {
            $data = @file_get_contents($file);
            if ($data === false) return null;
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_buffer($finfo, $data) ?: ($fileType . '/' . $params);
            finfo_close($finfo);
            return 'data:' . $mime . ';base64,' . base64_encode($data);
        }

        // Intentar ruta montada en host
        $hostPath = env('HOST_IMAGES_PATH');
        if ($hostPath) {
            $candidate = rtrim($hostPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($file, DIRECTORY_SEPARATOR);
            if (is_readable($candidate)) {
                $data = @file_get_contents($candidate);
                if ($data !== false) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_buffer($finfo, $data) ?: ($fileType . '/' . $params);
                    finfo_close($finfo);
                    return 'data:' . $mime . ';base64,' . base64_encode($data);
                }
            }
        }

        return null;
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
