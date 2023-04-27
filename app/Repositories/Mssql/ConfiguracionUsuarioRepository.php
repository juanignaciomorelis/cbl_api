<?php

namespace App\Repositories\Mssql;

use App\Models\ConfiguracionUsuario;

class ConfiguracionUsuarioRepository extends ConfiguracionUsuario
{   
    private $user_id;
    private $country;

    public function __construct($user_id = null, $country = null)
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

    public function getImportDecimals(){
        $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte')->first(['Valor']);
        if($value) return $value->Valor;
        return 2;
    }
}