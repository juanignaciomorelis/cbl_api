<?php

namespace App\Repositories\Mssql;

use App\Exceptions\ContabiliumException;
use App\Models\CondicionesVenta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Str;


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
            'Cheque' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => null
            ],
            $currentAccountName => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => null
            ],
            'MercadoPago' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1,
                'FormaDePago' => 'Transferencia'
            ],
            'Tarjeta de debito' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'Tarjeta de credito' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'Ticket' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'PayU' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => null
            ],
            'PagoNube' => [
                'CobranzaAutomatica' => false,
                'PorDefecto' => 0,
                'IDCaja' => null,
                'Activa' => 1, 
                'FormaDePago' => 'Transferencia'
            ]
        ];

        foreach($condiciones as $condicion => $parametros) {
            CondicionesVenta::on($this->country)->create([
                'IDUsuario'     => $this->user_id,
                'Activa'        => $parametros['Activa'],
                'FechaAlta'     => date('Y-m-d H:i:s'),
                'Nombre'        => $condicion,
                'CobranzaAutomatica' => $parametros['CobranzaAutomatica'],
                'IDCaja' => $parametros['IDCaja'],
                'PorDefecto' => $parametros['PorDefecto'],
                'FormaDePago' => $parametros['FormaDePago']
            ]);
        }
    }

    /**
     * Retrieves the condition of sale based on the provided condition ID or condition name. If no condition ID is provided,
     * it defaults to "Cuenta Corriente".
     *
     * @param int|null $conditionId (optional) The ID of the condition of sale
     * @param string|null $conditionName (optional) The name of the condition of sale
     * @return CondicionesVenta The retrieved condition of sale
     */
    public function getCondition(?int $conditionId = null, ?string $conditionName = "Cuenta Corriente"): CondicionesVenta
    {
        return CondicionesVenta::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->when($conditionId, function(Builder $query) use ($conditionId) {
                return $query->where('IDCondicionVenta', $conditionId);
            })
            ->when(!$conditionId && $conditionName, function(Builder $query) use ($conditionName) {
                return $query->where('Nombre', $conditionName);
            })
            ->first();
    }
}