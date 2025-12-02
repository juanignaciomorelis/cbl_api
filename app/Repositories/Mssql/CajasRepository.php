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

    public function getBalancesGroupedByCajaForUser(array $bankIds)
    {
        if (empty($bankIds)) {
            return [];
        }

        return CajaView::whereIn('IDCajas', $bankIds)
            ->select('IDCajas', 'Importe', 'TipoMovimiento', 'TipoDeCambio', 'IDMonedaMovimiento')
            ->get()
            ->groupBy('IDCajas');
    }
}
