<?php

namespace App\Repositories\Mssql;

use App\Models\Caja;
use App\Models\CajaView;
use App\Utilities\DateParser;
use DateTime;

class CajasRepository
{
    private ?int $user_id;
    private ?string $country;

    public function __construct(int $user_id = null, $country = null)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function create(int $id_moneda) : Caja
    {
        return Caja::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'Nombre' => 'Caja en pesos',
            'IDMoneda' => $id_moneda
        ]);
    }

    public function getActiveSavingBanks() {
        return Caja::on($this->country)->with('moneda.monedabase')->where([
            ['IDUsuario', '=', $this->user_id],
            ['FechaBaja', '=', null]])
            ->orderBy('Nombre','ASC')->get();
    }

    public static function validateArcheoDate(DateTime $date, int $boxId): bool
    {
        $box = Caja::find($boxId);

        if (empty($box) || empty($box->FechaArqueo)) {
            return false;
        }

        return DateParser::lt($date, DateParser::parse($box->FechaArqueo));
    }

    /**
     * Retrieves balances grouped by Caja (bank) for the specified user.
     *
     * @param array $bankIds Array of Caja (bank) IDs to filter the balances.
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, \App\Models\CajaView>>
     *         A collection grouped by 'IDCajas', where each group contains a collection of CajaView movements
     *         with the fields: 'IDCajas', 'Importe', 'TipoMovimiento', 'TipoDeCambio', 'IDMonedaMovimiento'.
     */
    public function getBalancesGroupedByCajaForUser(array $bankIds)
    {
        if (empty($bankIds)) {
            return null;
        }

        return CajaView::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->whereIn('IDCajas', $bankIds)
            ->select('IDCajas', 'Importe', 'TipoMovimiento', 'TipoDeCambio', 'IDMonedaMovimiento')
            ->get()
            ->groupBy('IDCajas');
    }

    /**
     * Returns movements grouped by Caja (bank) for the given user, with each movement object
     * injected with the corresponding bank currency ID (`IDMonedaCaja`).
     *
     * @param array $bankIds Array of bank (Caja) IDs to filter movements.
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, object>>
     *         A collection grouped by bank ID, each containing movement objects.
     *         Each movement object will have an additional property `IDMonedaCaja` representing
     *         the currency ID of the corresponding bank (Caja).
     *
     * @sideeffect Modifies each movement object by adding the `IDMonedaCaja` property.
     */
    public function getBalancesGroupedByCajaForUserWithBankCurrency(array $bankIds, array $bankCurrencyMap = [])
    {
        // Reusar la implementación existente que agrupa movimientos por caja
        $movements = $this->getBalancesGroupedByCajaForUser($bankIds);

        // Si no se proporcionó el mapa, obtenerlo (retrocompatibilidad)
        if (empty($bankCurrencyMap)) {
            $activeBanks = $this->getActiveSavingBanks();
            foreach ($activeBanks as $bank) {
                $bankCurrencyMap[$bank->IDCaja] = $bank->moneda->IDMoneda ?? $bank->moneda->IdMoneda ?? null;
            }
        }

        // Inyectar IDMonedaCaja en cada movimiento para que el servicio lo use
        foreach ($movements as $bankId => $bankMovements) {
            foreach ($bankMovements as $movement) {
                $movement->IDMonedaCaja = $bankCurrencyMap[$bankId] ?? null;
            }
        }

        return $movements;
    }
}
