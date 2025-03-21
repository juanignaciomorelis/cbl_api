<?php

namespace App\Repositories\Mssql;

use App\Enums\AddinsEnum;
use App\Models\Usuario;
use App\Models\UsuarioAddin;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Database\Eloquent\Builder;

class UsuarioAddinRepository
{   
    private ?int $userId;
    private ?string $country;

    public function __construct(int $userId = null, $country = null)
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

    /**
     * @throws \DateInvalidOperationException
     */
    public function hasAddin(Usuario $user, AddinsEnum $addinsEnum, DateTime $planEndDate): bool
    {
        $graceDays =  config($user->TieneDebitoAutomatico ? 'general.grace_days_debit' : 'general.grace_days');
        $now = new DateTime;

        $adjustedPlanEndDate = DateParser::subDays($planEndDate, $graceDays);

        return UsuarioAddin::whereHas('usuario', function (Builder $query) {
            $query->whereNull('FechaBaja');
        })
            ->where('IDAddin', $addinsEnum->value)
            ->active()
            ->where('FechaDesde', '<=', $now)
            ->when(DateParser::gte($adjustedPlanEndDate, $now), function (Builder $query) use ($planEndDate, $graceDays, $now) {
                $query->whereNull('FechaHasta')
                    ->orWhereDate('FechaHasta', '>=', $now)
                    ->orWhereDate('FechaHasta', '>=', $planEndDate);
            })
            ->exists();
    }

}