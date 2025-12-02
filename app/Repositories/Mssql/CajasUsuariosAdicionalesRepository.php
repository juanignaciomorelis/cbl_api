<?php

namespace App\Repositories\Mssql;

use App\Models\CajasUsuariosAdicionales;

class CajasUsuariosAdicionalesRepository
{
    private int $user_id;
    private string $country;

    public function __construct(int $user_id, $country)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getSavingBanks() {
        return CajasUsuariosAdicionales::on($this->country)
            ->with(['moneda.monedabase'])
            ->where('IDUsuarioAdicional', $this->user_id)
            ->get();
    }

    public function createSavingBanks($idBank, $additionalUserId)
    {
        CajasUsuariosAdicionales::on($this->country)->create([
            'IDCaja' => $idBank,
            'IDUsuarioAdicional' => $additionalUserId
        ]);
    }
}
