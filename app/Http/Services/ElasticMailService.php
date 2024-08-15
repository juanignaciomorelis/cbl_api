<?php

namespace App\Http\Services;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ElasticMailService extends Service
{
    private $url = 'https://api.elasticemail.com/v2/email/send'; //TODO: AGREGAR EN CFG
    private $key = '24D4CA404F3CEBD7E776BBFD36862BCA7CF3F1F9E9DB7581D419645EFE57C36C08980BC73C866ED77071548CCE5FA1C9'; //TODO: AGREGAR EN CFG

    public function sendMail($headers, $file)
    {   
        try {
            //Instancia de UploadedFile con el binario del PDF
            $attachment = new UploadedFile(
                'php://memory',
                'archivo.pdf', //Nombre del archivo
                'application/pdf', //Tipo MIME del archivo
                strlen($file), //Tamano del archivo
                true //Mover el archivo temporalmente
            );

            //Header del correo
            $post = [
                'from' => 'maximiliano.villanueva@contabilium.com', //TODO: Sacar del Header/Config de usuario o usar uno por defecto y agregar en CFG?
                'fromName' => $headers['name'],
                'apikey' => $this->key,
                'subject' => $headers['subject'],
                'to' => $headers['to'],
                //'bodyHtml' => '<h1>TITULO DE LA PRUEBA</h1><p>' . $headers['message'] . '</p>',
                'bodyText' => $headers['message'],
                'isTransactional' => false,
                'attachment' => $attachment //Usar la instancia de UploadedFile
            ];

            //Inicializar cURL
            $ch = curl_init();

            // Configurar las opciones de cURL
            curl_setopt_array($ch, array(
                CURLOPT_URL => $this->url, // Asegúrate de que esta sea la URL correcta
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $post,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            //Ejecutar la solicitud y obtener la respuesta
            $result = curl_exec($ch);

            //Cerrar la sesión de cURL
            curl_close($ch);

            return $result; //Resultado

        } catch (Exception $ex) {
            echo $ex->getMessage();
        }
    }
}