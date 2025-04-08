<?php
namespace App\Traits;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Http;

/*
 * Trait para traer archivos que se encuentran en el dominio .NET
 */

trait fileManagementTrait{
    
    public function getUserLogo($userLogo){
        //En un entorno local si no existe una instancia de .net iniciada con los files este logica no funcionara
        $logoUrl = Request::root() . '/files/usuarios/' . $userLogo;
        return $this->SanitizeUrlApi($logoUrl);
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
