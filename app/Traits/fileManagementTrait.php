<?php
namespace App\Traits;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Http;

/*
 * Trait para manipular archivos
 */

trait fileManagementTrait{
    
    public function getUserLogo($idUserLogo){
        //En un entorno local si no existe una instancia de .net iniciada con los files este logica no funcionara
        $logoUrl = Request::root() . '/files/usuarios/' . $idUserLogo;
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
