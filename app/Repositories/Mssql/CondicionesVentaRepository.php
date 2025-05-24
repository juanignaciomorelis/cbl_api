<?php

namespace App\Repositories\Mssql;

use App\Models\CondicionesVenta;
use App\Models\Bank;
use App\Models\SaleCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;


class CondicionesVentaRepository
{   
    private ?int $user_id;
    private ?string $country;

    public function __construct(?int $user_id = null, $country = null)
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
                'FormaDePago' => 'Débito'
            ]
        ];

        $banks = Bank::on($this->country)->where('IDUsuario', $this->user_id)->get();
        $baseBanks = [];

        foreach($banks as $bank){
            $baseBank = $bank->baseBank->toArray();
            $baseBanks[$baseBank['Nombre']] = ['IDBanco' => $bank['IDBanco']];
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
     * @param int|string $condition
     * @return SaleCondition|null The retrieved condition of sale
     */
    public function getCondition(int|string $condition): ?SaleCondition
    {
        return SaleCondition::when(is_numeric($condition), function(Builder $query) use ($condition) {
                $query->where('IDCondicionVenta', $condition);
            })
            ->when(!is_numeric($condition), function(Builder $query) use ($condition) {
                $query->where('Nombre', Str::ucfirst($condition));
            })
            ->first();
    }
}