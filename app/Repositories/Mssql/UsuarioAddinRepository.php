<?php

namespace App\Repositories\Mssql;

use App\Enums\AddinsEnum;
use App\Models\Usuario;
use App\Models\UsuarioAddin;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class UsuarioAddinRepository
{   
    private int $userId;
    private string $country;

    public function __construct(int $userId, $country)
    {
        $this->userId = $userId;
        $this->country = $country;
    }

    public function setUserAddin(int $idAddin): UsuarioAddin
    {
        return UsuarioAddin::on($this->country)->create([
            'IDAddin'   => $idAddin,
            'IDUsuario' => $this->userId,
            'FechaDesde' => date('Y-m-d H:i:s'),
            'FechaHasta' => null,
            'Activo' => 1,
            'Cantidad' => 1,
            'Bonificacion' => null, 
            'FechaAlta' => date('Y-m-d H:i:s'),
            'FechaBaja' => null,
            'MotivoBaja' => null
        ]);
    }

    public function hasAddin(Usuario $user, AddinsEnum $addinsEnum, Carbon $planEndDate): bool
    {
        $graceDays =  config($user->TieneDebitoAutomatico ? 'general.grace_days_debit' : 'general.grace_days');
        $now = now();
        return UsuarioAddin::whereHas('usuario', function (Builder $query) {
            $query->whereNull('FechaBaja');
        })
            ->where('IDAddin', $addinsEnum->value)
            ->active()
            ->where('FechaDesde', '<=', $now)
            ->when($planEndDate->subDays($graceDays)->gte(now()), function (Builder $query) use ($planEndDate, $graceDays, $now) {
                $query->whereNull('FechaHasta')
                    ->orWhereDate('FechaHasta', '>=', $now)
                    ->orWhereDate('FechaHasta', '>=', $planEndDate);
            })
            ->exists();
    }

}