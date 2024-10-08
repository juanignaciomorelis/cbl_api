<?php

namespace App\Repositories\Mssql;

use App\Models\CondicionesVenta;
use App\Models\Bank;
use Illuminate\Database\Eloquent\Builder;


class CondicionesVentaRepository
{   
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function createInitial(int $caja_id): void
    {

        $currentAccountName = $this->country == 'cl' ? 'Crédito' :  'Cuenta corriente';

        $condiciones = [
            'Efectivo' => [
                'CobranzaAutomatica' => true,
                'PorDefecto' => 1,
                'IDCaja' => $caja_id,
                'Activa' => 1,
                'FormaDePago' => 'Efectivo'
            ],
            $currentAccountName => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => null
            ],
            'MercadoPago' => [
                'CobranzaAutomatica' => true,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => 'Transferencia'
            ],
            'Tarjeta de credito' => [
                'CobranzaAutomatica' => true,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => 'débito'
            ]
        ];

        $banks = Bank::on($this->country)->where('IDUsuario', $this->user_id)->get();
        $baseBanks = [];

        foreach($banks as $bank){
            $baseBank = $bank->baseBank->toArray();
            $baseBanks[$baseBank['Nombre']] = array_merge(['IDBanco' => $bank['IDBanco']], $baseBank);
        }

        foreach($condiciones as $condicion => $parametros) {
            
            $idBank = null;
            if ($condicion == 'Tarjeta de credito') $idBank = $baseBanks['Default']['IDBanco'];
            if ($condicion == 'MercadoPago') $idBank = $baseBanks['MercadoPago']['IDBanco'];
            
            CondicionesVenta::on($this->country)->create([
                'IDUsuario'     => $this->user_id,
                'Activa'        => $parametros['Activa'],
                'FechaAlta'     => date('Y-m-d H:i:s'),
                'Nombre'        => $condicion,
                'CobranzaAutomatica' => $parametros['CobranzaAutomatica'],
                'IDCaja' => $parametros['IDCaja'],
                'PorDefecto' => $parametros['PorDefecto'],
                'FormaDePago' => $parametros['FormaDePago'],
                'IDBanco' => $idBank
            ]);
        }
    }

    /**
     * Retrieves the condition of sale based on the provided condition ID or condition name. If no condition ID is provided,
     * it defaults to "Cuenta Corriente".
     *
     * @param int|null $conditionId (optional) The ID of the condition of sale
     * @param string|null $conditionName (optional) The name of the condition of sale
     * @return CondicionesVenta|null The retrieved condition of sale
     */
    public function getCondition(?int $conditionId = null, ?string $conditionName = "Cuenta Corriente"): ?CondicionesVenta
    {
        return CondicionesVenta::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->when($conditionId, function(Builder $query) use ($conditionId) {
                $query->where('IDCondicionVenta', $conditionId);
            })
            ->when(!$conditionId && $conditionName, function(Builder $query) use ($conditionName) {
                $query->where('Nombre', $conditionName);
            })
            ->first();
    }
}