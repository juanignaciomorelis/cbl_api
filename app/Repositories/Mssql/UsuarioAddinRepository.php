<?php

namespace App\Repositories\Mssql;

use App\Enums\AddinsEnum;
use App\Models\Usuario;
use App\Models\UsuarioAddin;
use App\Utilities\DateParser;
use DateTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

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
    
    public function hasCountAddin(Usuario $user, AddinsEnum $addinsEnum, DateTime $planEndDate) : int
    {
        $graceDays =  config($user->TieneDebitoAutomatico ? 'general.grace_days_debit' : 'general.grace_days');
        $now = new DateTime;

        $adjustedPlanEndDate = DateParser::subDays($planEndDate, $graceDays);
        
        return UsuarioAddin::where('Activo', true)
                ->where('IDAddin', $addinsEnum->value)
                ->where('FechaDesde', '<=', $now)
                ->where(function($query) use ($now, $planEndDate, $graceDays) {
                    $query->whereNull('FechaHasta')
                            ->orWhere('FechaHasta', '>=', $now);

                if ($planEndDate) {
                    $datePlanEndDate = Carbon::parse($planEndDate);
                    $dateEndGraceDays = $datePlanEndDate->copy()->addDays($graceDays);

                    $query->orWhere(function($q) use ($datePlanEndDate, $dateEndGraceDays) {
                        $q->where('FechaHasta', '>=', $datePlanEndDate)
                          ->where('FechaHasta', '<=', $dateEndGraceDays);
                    });
                }
            })
            ->sum('Cantidad');
    }

    public function showAddin(Usuario $user, int $addinId)
    {
        return UsuarioAddin::select(
                'Addins.Titulo',
                'UsuarioAddins.IDAddin',
                'UsuarioAddins.FechaHasta',
                DB::raw('SUM(UsuarioAddins.cantidad) OVER () AS Cantidad'),
                'UsuarioAddins.Activo'
                )
                ->join('Addins', 'UsuarioAddins.IDAddin', '=', 'Addins.IDAddin')
                ->where('UsuarioAddins.IDAddin', $addinId)
                ->where('UsuarioAddins.Activo', true)
                ->where('UsuarioAddins.FechaHasta', '>=', Carbon::now())
                ->orderBy('UsuarioAddins.FechaAlta')
                ->first();
    }

}