<?php

namespace App\Http\Services;
use App\Repositories\Mssql\MensajesGeneralesRepository;

class MessageService
{
    public function BannerMessage($db_country)
    {
        $messagesRepository = new MensajesGeneralesRepository($db_country);
        $messages = $messagesRepository->menssage();

        return (object)[
            'message' => $messages->first()
        ];
    }

}