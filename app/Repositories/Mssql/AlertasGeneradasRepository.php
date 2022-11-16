<?php

namespace App\Repositories\Mssql;

use App\Models\AlertasGeneradas;

class AlertasGeneradasRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getGeneratedAlerts()
    {
        return AlertasGeneradas::on($this->country)->with('persona')->with('alerta')->where([
            ['IDUsuario', '=', $this->user_id],
            ['Visible', '=', true]
        ])->get();
    }


    public function getGenerateAlert($idAlert)
    {
        return AlertasGeneradas::on($this->country)
        ->select('IDAlertasGeneradas')
        ->where([
            ['IDUsuario', '=', $this->user_id],
            ['IDAlertasGeneradas', '=', $idAlert],
            ['Visible', '=', true]
        ])->first();
    }

    public function setAsRead( int $idAlert)
    {
        return AlertasGeneradas::on($this->country)
            ->where([
                ['IDUsuario', '=', $this->user_id],
                ['IDAlertasGeneradas', '=', $idAlert],
                ['Visible', '=', true]
                ])
            ->first()
            ->update(['Visible' => false]);
    }
}