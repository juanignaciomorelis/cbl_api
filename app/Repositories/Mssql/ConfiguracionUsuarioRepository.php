<?php

namespace App\Repositories\Mssql;

use App\Models\Scopes\UserScope;
use App\Models\ConfiguracionUsuario;
use App\Providers\Addons\Facades\JWTAuth;

class ConfiguracionUsuarioRepository extends ConfiguracionUsuario
{   
    private $user_id;
    private $country;

    public function __construct($user_id = null, $country = null)
    {
        parent::__construct();
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getChangeType(): ?ConfiguracionUsuario
    {
        return ConfiguracionUsuario::on($this->country)->withoutGlobalScope(UserScope::class)->where('IDUsuario', $this->user_id)->where('Nombre', 'TipoDeCambioGlobal')->first();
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
        
        if ($this->country && $this->user_id) {
            $value = ConfiguracionUsuario::on($this->country)
                    ->where([['Nombre', 'CantidadDecimalesImporte'],['IDUsuario', $this->user_id]])->first(['Valor']);
        } else {
            $value = ConfiguracionUsuario::where('Nombre', 'CantidadDecimalesImporte')->first(['Valor']); //Trae resultado mediante los Scopes
        }

        if($value) return $value->Valor;

        return 2;
    }

    public function saveLabelConfig($json){
        return ConfiguracionUsuario::on($this->country)->create([
            'IDUsuario'     => $this->user_id,
            'Nombre'        => 'ConfiguracionEtiquetas',
            'Valor'         => $json
        ]);
    }

    public function updateLabelConfig($json){
        return ConfiguracionUsuario::on($this->country)->where([
            ['IDUsuario',$this->user_id],
            ['Nombre','ConfiguracionEtiquetas']])
            ->update(['Valor' => $json]);
    }

    public function getUserLabelConfig(){
        return ConfiguracionUsuario::on($this->country)->where([['IDUsuario', $this->user_id],['Nombre','ConfiguracionEtiquetas']])->first();
    }


    public function getVPS(){
        return ConfiguracionUsuario::on($this->country)->where([['IDUsuario', $this->user_id],['Nombre','VPS']])->first();
    }
}