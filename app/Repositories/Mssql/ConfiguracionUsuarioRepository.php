<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class ConfiguracionUsuarioRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getChangeType(): ?ConfiguracionUsuario
    {
        return ConfiguracionUsuario::on($this->country)->where('IDUsuario', $this->user_id)->where('Nombre', 'TipoDeCambioGlobal')->first();
    }

    public function createChangeType(float $changeTypeValue)
    {
        return ConfiguracionUsuario::on($this->country)->create(
            [
                'IDUsuario' => $this->user_id,
                'Nombre' => 'TipoDeCambioGlobal',
                'Valor' => $changeTypeValue
            ]
        );
    }

    public function updateChangeType(ConfiguracionUsuario $userConfig, float $changeTypeValue)
    {
        return $userConfig->update(['Valor' => $changeTypeValue]);
    }

    public function createAmountDecimals( int $decimals )
    {
        return ConfiguracionUsuario::on($this->country)
        ->create([
            'IDUsuario'     => $this->user_id,
            'Nombre'        => 'CantidadDecimalesImporte',
            'Valor'         => $decimals
        ]);
    }

    public function createStockDecimals( int $decimals )
    {
       return ConfiguracionUsuario::on($this->country)
        ->create([
            'IDUsuario'     => $this->user_id,
            'Nombre'        => 'CantidadDecimalesStock',
            'Valor'         => $decimals
        ]);
    }
}