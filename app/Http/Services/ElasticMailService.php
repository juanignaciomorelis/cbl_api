<?php

namespace App\Http\Services;

use Carbon\Carbon;
use App\Repositories\Redis\ElasticMailRedis;
use Illuminate\Support\Facades\Log;
use App\Traits\fileManagementTrait;

class ElasticMailService extends Service
{
    use fileManagementTrait;

    private $emails;
    private $to;

    public function sendMail($headers, $userId, $country)
    {
        try {
            //Validar TTL
            $this->emails = $headers['to'];
            $ttl = $this->excecTTL($headers['countmails'], $userId, $country);

            if (!$ttl) return response()->json(['send' => true], 200);

            //Subir archivo
            if (isset($headers['file'])) {
                $uploadFile = json_decode(
                        $this->uploadFile($headers['entity'], 
                        $headers['id'] ?? rand(1, 100), 
                        $headers['filetype'] ?? $headers['file']->getClientMimeType(), 
                        $headers['file'],
                        $headers['fileName'] ?? '')
                );

                if ($uploadFile->success) {
                    $fileID = $uploadFile->data->fileid;
                } else {
                    return response()->json(['send' => false, 'message' => 'Error uploading the file. Please try again.'], 400);
                }
            }

            $logoUrl = $this->getUserLogo($headers['logo'], $country);
            $logoHeaders = @get_headers($logoUrl);

            //Header del correo
            $post = [
                'from' => config('elasticmail.from'),
                'fromName' => $headers['name'],
                'apikey' => config('elasticmail.key'),
                'subject' => $headers['subject'],
                'to' => implode(", ", $this->to), //$headers['to']
                //'bodyText' => $headers['message'],
                'bodyHtml' => view(config('elasticmail.view'),
                        [
                            'userId' => $userId,
                            'name' => $headers['name'],
                            'message' => $headers['message'],
                            'logo' => ($logoHeaders && strpos($logoHeaders[0], '200') !== false) ? $logoUrl : ''
                        ])->render(),
                'isTransactional' => true,
                'attachments' => isset($headers['file']) ? $fileID : ''
            ];

            //Envia correo
            $execute = json_decode($this->execCurl(config('elasticmail.endpoint.sendMail'), $post));

            return response()->json(['send' => $execute->success, 'message' => $execute->data], 200);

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

    private function excecTTL($count, $userId, $country)
    {
        $redis = new ElasticMailRedis($userId, $country);
        $ttlExist = $redis->exist();

        $result = true;
        
        if ($ttlExist) {
            $ttlGet = $redis->get();
            $total = $ttlGet >= $count ? $ttlGet - $count : 0;
            $redis->set($total);
            if($ttlGet > 0) $this->createMailsTo($ttlGet); //Si sobran algunos usos de correo, los utiliza a todos.
            $result = $ttlGet > 0 ? true : false; //Si sobra alguno envia correo
        } else {
            $total = config('elasticmail.ttl.totalMail');
            $redis->create($total - $count);
            $this->createMailsTo($total);
            $result = true;
        }
        
        if (!$result)
            Log::info('ELASTICMAIL - El usuario ' . $userId . ' del pais ' . $country . ' tiene varios intentos de envio de correo, le queda un total de ' . $count . '.');

        return $result;
    }

    private function createMailsTo($countTotalMail)
    {
        $mails = explode(", ", $this->emails);

        $total = $countTotalMail - 1;
        
        for ($i = 0; $i <= $total; $i++) {
            if (isset($mails[$i])) {
                $this->to[] = $mails[$i];
            } else {
                break;
            }
        }
    }

    private function uploadFile($entity, $id, $type, $file, $fileName)
    {
        $fileName = $fileName ? $fileName
                              : $entity . '_' . $id . '_' . Carbon::now()->format('Y-m-d_H-i-s');

        //Header del correo
        $post = [
            'from' => config('elasticmail.from'),
            'apikey' => config('elasticmail.key'),
            'expiresAfterDays' => config('elasticmail.expiresAfterDays'), //Disponibilidad en dias del archivo en la nube
            'file' => is_file($file) ? new \CURLFile($file, $type, $fileName) : new \CURLStringFile($file, $fileName, $type)
        ];

        return $this->execCurl(config('elasticmail.endpoint.uploadFile'), $post);
    }

    private function execCurl($endpoint, $post)
    {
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