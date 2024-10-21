<?php

namespace App\Http\Services;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Carbon\Carbon;

class ElasticMailService extends Service
{
    public function sendMail($headers)
    {
        try {
            //Subir archivo
            if (isset($headers['file'])) {
                $uploadFile = json_decode(
                        $this->uploadFile($headers['entity'], 
                        $headers['id'] ?? rand(1, 100), 
                        $headers['filetype'] ?? $headers['file']->getClientMimeType(), 
                        $headers['file'])
                        );
            
                if ($uploadFile->success) {
                    $fileID = $uploadFile->data->fileid;
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se pudo adjuntar el presupuesto, favor de volver a intentar.',
                        ], 400);
                }
            }

            //Header del correo
            $post = [
                'from' => config('elasticmail.from'),
                'fromName' => $headers['name'],
                'apikey' => config('elasticmail.key'),
                'subject' => $headers['subject'],
                'to' => $headers['to'],
                //'bodyText' => $headers['message'],
                'bodyHtml' => view(config('elasticmail.view'),
                        [
                            'userId' => $headers['iduser'],
                            'name' => $headers['name'],
                            'message' => $headers['message']
                        ])->render(),
                'isTransactional' => true,
                'attachments' => isset($headers['file']) ? $fileID : ''
            ];

            return $this->execCurl(config('elasticmail.endpoint.sendMail'), $post);

        } catch (Exception $ex) {
            echo $ex->getMessage();
        }
    }
    
    public function listFiles(){
        //Header del correo
        $post = [
            'from' => config('elasticmail.from'),
            'apikey' => config('elasticmail.key')
        ];
        
        return $this->execCurl(config('elasticmail.endpoint.listFile'), $post);
    }
    
    private function uploadFile($entity, $id, $type, $file){

        $fileName = $entity . '_' . $id . '_' . Carbon::now()->format('Y-m-d_H-i-s');

        //Header del correo
        $post = [
            'from' => config('elasticmail.from'),
            'apikey' => config('elasticmail.key'),
            'expiresAfterDays' => config('elasticmail.expiresAfterDays'), //Disponibilidad en dias del archivo en la nube
            'file' => is_file($file) ? new \CURLFile($file, $type, $fileName) : new \CURLStringFile($file, $fileName, $type)
        ];
        
        return $this->execCurl(config('elasticmail.endpoint.uploadFile'), $post);
    }
    
    private function execCurl($endpoint, $post){
        //Inicializar cURL
        $ch = curl_init();

        // Configurar las opciones de cURL
        curl_setopt_array($ch, array(
            CURLOPT_URL => config('elasticmail.url') . $endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_SSL_VERIFYPEER => false
        ));

        //Ejecutar la solicitud y obtener la respuesta
        $result = curl_exec($ch);

        //Cerrar la sesion de cURL
        curl_close($ch);

        return $result; //Resultado
    }
}