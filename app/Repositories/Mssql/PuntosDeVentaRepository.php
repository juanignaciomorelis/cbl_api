<?php

namespace App\Repositories\Mssql;

use App\Models\PuntosDeVenta;
use App\Models\SalePoint;
use App\Providers\Addons\Facades\JWTAuth;

class PuntosDeVentaRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createFromRegister($punto, $default = true)
    {
        $now = date('Y-m-d H:i:s');

        return PuntosDeVenta::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Punto' => $punto,
            'FechaAlta' => $now,
            'PorDefecto' => $default,
            'PorDefectoIntegraciones' => true
        ]);
    }

    public function createInitial() : PuntosDeVenta
    {
        $now = date('Y-m-d H:i:s');

        return PuntosDeVenta::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Punto' => 1,
            'FechaAlta' => $now,
            'PorDefecto' => true,
            'PorDefectoIntegraciones' => true
        ]);
        
    }

    public function create(int $point, string|null $address, string|null $alias, bool $default, bool $integration_default): PuntosDeVenta
    {
        $now = date('Y-m-d H:i:s');
        
        $salePoint = $this->getPunto($point);

        if(!$salePoint) {
            $body = [
                'IDUsuario' => $this->user_id,
                'Punto' => $point,
                'FechaAlta' => $now,
                'PorDefecto' => $default,
                'PorDefectoIntegraciones' => $integration_default,
                'Domicilio' => empty($address) ? null : $address,
                'Alias' => $alias
            ];

            if($this->country == 'py') {
                $body['Establecimiento'] = 1;
            }

            $salePoint = PuntosDeVenta::on($this->country)->create($body);
        }
        
        return $salePoint;
    }

    public function getPunto($punto)
    {
        return PuntosDeVenta::on($this->country)->where('IDUsuario', $this->user_id)->where('Punto', $punto)->first();
    }

    public function getSalePoints()
    {
        if (JWTAuth::isAditional()) {
            $query = SalePoint::on($this->country)
                ->whereHas('salePointAdditionalUser', function ($q) {
                    $q->where('IDUsuarioAdicional', JWTAuth::aditionalId());
                });
        } else {
            $query = SalePoint::on($this->country);
        }
        $query->where('IDUsuario', $this->user_id)
            ->where('FechaBaja', null)
            ->orderBy('Punto', 'ASC');

        return $query;
    }

    public function getSalePointById(int $salePointId)
    {
        return SalePoint::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->where('IDPuntoVenta', $salePointId)
            ->value('Punto');
    }
}