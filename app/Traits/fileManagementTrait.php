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
        // Use production URL directly for logos to avoid DNS resolution issues in Docker
        $baseUrl = 'https://app.contabilium.com';

        // Handle country-specific URLs if needed
        if ($country && $country !== 'com') {
            $baseUrl = str_replace('.com', config('countries.url.' . $country, '.com'), $baseUrl);
        }

        $logoUrl = $baseUrl . '/files/usuarios/' . $idUserLogo;
        logger()->info("Logo URL: " . $logoUrl);

        return $logoUrl;
    }

    /*
     * Ex
     * fileType: 'image', //Tipo de imagen
     * params: jpg, png, gif o * //Extencion de la imagen
     * file: //ruta del archivo (path o url)
     */
    public function fileToBase64($fileType, $params, $file) {
        logger()->info("fileToBase64 called with file: " . $file);

        // Check if it's a URL or a local file
        if (filter_var($file, FILTER_VALIDATE_URL)) {
            // It's a URL - use HTTP client to download
            try {
                logger()->info("Downloading image from URL: " . $file);
                $response = Http::timeout(30)->get($file);

                if ($response->successful()) {
                    $content = $response->body();
                    logger()->info("Image downloaded successfully. Size: " . strlen($content) . " bytes");
                    return 'data:' . $fileType . '/' . $params . ';base64,' . base64_encode($content);
                }

                logger()->error("Failed to download image. Status: " . $response->status());
                return 'data:' . $fileType . '/' . $params . ';base64,';
            } catch (\Exception $e) {
                logger()->error('Error downloading image from URL: ' . $file . ' - ' . $e->getMessage());
                return 'data:' . $fileType . '/' . $params . ';base64,';
            }
        }

        // It's a local file - use file_get_contents
        if (file_exists($file)) {
            logger()->info("Loading local file: " . $file);
            return 'data:' . $fileType . '/' . $params . ';base64,' . base64_encode(file_get_contents($file));
        }

        logger()->error("File not found: " . $file);
        return 'data:' . $fileType . '/' . $params . ';base64,';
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

    private function getUrl($type){
        if ($type) {
            $url = (env('APP_ENV') == 'local') ? Request::root() : config('app.prod_url');
            $url = str_replace('-api', '', $url);
        } else {
            $url = config('app.prod_url');
        }

        return $url;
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
