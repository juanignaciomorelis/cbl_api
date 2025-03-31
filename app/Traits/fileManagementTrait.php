<?php
namespace App\Traits;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Http;

/*
 * Trait para manipular archivos
 */

trait fileManagementTrait{
    
    /*
     * En ambientes de desarrollo o testing el logo del usuario se debe subir en el entorno productivo (publico)
     * Se recomienda agregar estos valores para testing:
     * $url = env('APP_ENV', 'local') ? 'https://app.contabilium.com' : Request::root();
     */
    public function getUserLogo($idUserLogo, $type = null){

        if($type == 'pdf') {
            $url = Request::root();
        } else {
            $url = env('APP_ENV', 'local') ? 'https://app.contabilium.com' : Request::root();
        }

        $logoUrl = $url . '/files/usuarios/' . $idUserLogo;
        return $this->SanitizeUrlApi($logoUrl);
    }
    
    /*
     * Ex
     * fileType: 'image', //Tipo de imagen
     * params: jpg, png, gif o * //Extencion de la imagen
     * file: //ruta del archivo (path o url)
     */
    public function fileToBase64($fileType, $params, $file) {
        return 'data:' . $fileType . '/' . $params . ';base64,' . base64_encode(file_get_contents($file));
        $imageBase64 = "data:image/png;base64," . base64_encode(file_get_contents($imagePath));
    }
    
    public function getFileBudgetTemplatePersonalized($last, $templateNombre){

        $fileUrl = $last ? Request::root() . '/fe/Template' . $templateNombre . 'Final.pdf'
                         : Request::root() . '/fe/Template' . $templateNombre . '.pdf';

        $fileUrl = $this->SanitizeUrlApi($fileUrl);
        
        //Crea un archivo temporal para almacenar el PDF ////
        $response = Http::get($fileUrl);
        
        $pdfContent = $response->body();

        $tempFile = tempnam(sys_get_temp_dir(), 'pdf_');
        
        file_put_contents($tempFile, $pdfContent);
        /////////////////////////////////////////////////////
        
        return $tempFile;

    }
    
    private function SanitizeUrlApi($url){
        //Sanitiza la URL
        return str_replace("-api", "", $url);
    }

}
