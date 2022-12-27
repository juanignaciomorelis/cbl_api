<?php

namespace App\Http\Services;
use App\Repositories\Mssql\MensajesGeneralesRepository;

class MessageService
{
    const ALERT_DANGER      =   1;
    const ALERT_WARNING     =   2;
    const ALERT_INFO        =   3;

    public function BannerMessage($db_country)
    {
        $response = [
            'priority' => 0,
            'messages' => []
        ];

        $messagesRepository = new MensajesGeneralesRepository($db_country);
        $messages = $messagesRepository->menssage();

        $alertDanger     = [];
        $alertWarning    = [];
        $alertInfo       = [];

        foreach ($messages as $message) 
        {
            if ( $message->Prioridad == SELF::ALERT_DANGER) 
            {
                $alertDanger[] = $message->Texto;
            }

            if ( $message->Prioridad == SELF::ALERT_WARNING)
            {
                $alertWarning[] = $message->Texto;
            }

            if ( $message->Prioridad == SELF::ALERT_INFO)
            {
                $alertInfo[] = $message->Texto;
            }
        }

        if (!empty($alertInfo)) {
            $response = ['priority' => 3,'messages' => $alertInfo];
        } else if (!empty($alertWarning)) {
            $response = ['priority' => 2,'messages' => $alertWarning];
        } else if (!empty($alertDanger)) {
            $response = ['priority' => 1,'messages' => $alertDanger];
        }

        return $response;
    }

}