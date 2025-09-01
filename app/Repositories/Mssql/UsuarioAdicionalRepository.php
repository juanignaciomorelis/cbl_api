<?php

namespace App\Repositories\Mssql;

use App\Models\UsuariosAdicionales;

class UsuarioAdicionalRepository
{
    private  $user_id;
    private  $country;

    public function __construct($user_id = null, $country = null)
    {
        $this->user_id = $user_id;
        $this->country = $country;
    }

    public function getParentUserID()
    {
        return UsuariosAdicionales::on($this->country)->select('IDUsuario')->where('IDUsuarioAdicional', $this->user_id)->first();
    }

    /**
     * Get the commission percentage for the user.
     *
     * @return float|null The commission percentage as a float value.
     */
    public function getCommission(int $additionalUser): ?float
    {
        return UsuariosAdicionales::on($this->country)
            ->where('IDUsuarioAdicional', $additionalUser)
            ->value('PorcentajeComision');
    }

    /**
     * Get the additional user ID.
     *
     * @return UsuariosAdicionales|null The additional user ID.
     */
    public function getAdditionalUser(?int $userId = null): ?UsuariosAdicionales
    {
        if (!empty($userId)) {
            return UsuariosAdicionales::on($this->country)->find($userId);
        }

        return UsuariosAdicionales::on($this->country)
            ->where('IDUsuario', $this->user_id)
            ->orWhere('IDUsuarioAdicional', $this->user_id)
            ->first();
    }
}
