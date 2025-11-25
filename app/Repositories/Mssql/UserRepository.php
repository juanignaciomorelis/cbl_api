<?php

namespace App\Repositories\Mssql;

use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class UserRepository
{

    /**
     * @param int $userId
     * @return bool
     */
    public function isRetentionAgent(int $userId): bool
    {
        return (bool)Usuario::find($userId)?->EsAgenteRetencion;
    }

    public function createChildUser($params, $currentUser)
    {
        $user = Usuario::on($params->country)->create([
            'FechaAlta' => Carbon::now(),
            'RazonSocial' => $params->razonSocial,
            'IDUsuarioPadre' => $params->userId,
            'Theme' => 'default',
            'Pais' => config('countries.name.' . $params->country),
            'TemplateFc' => 'default',
            'Pwd' => $params->pwd,
            'TieneFacturaElectronica' => false,
            'Logo' => null,
            'Activo' => true,
            'IDPlan' => 4,
            'FechaUltLogin' => Carbon::now(),
            'SetupRealizado' => true,
            'CorreoPortal' => $currentUser->CorreoPortal,
            'PortalClientes' => $currentUser->PortalClientes,
            'FechaFinPlan' => Carbon::now()->addDays(30),
            'UsaProd' => false,
            'UsaFechaFinPlan' => false,
            'UsaPlanCorporativo' => $currentUser->UsaPlanCorporativo,
            'CondicionIva' => $params->razonSocial,
            'EmailFrom' => $params->razonSocial,
            'CondicionIva' => $params->condicionIva,
            'CUIT' => $params->cuit,
            'IIBB' => '',
            'Personeria' => $params->personeria,
            'Email' => $params->email,
            'EmailAlertas' => $params->email,
            'EmailStock' => $params->email,
            'Telefono' => '',
            'Celular' => '',
            'Contacto' => '',
            'IDProvincia' => $params->idProvincia,
            'IDCiudad' => $params->idCiudad,
            'Domicilio' => $params->domicilio,
            'PisoDepto' => $params->pisoDepto ?? '',
            'CodigoPostal' => '',
            'EsAgentePercepcionIVA' => false,
            'EsAgentePercepcionIIBB' => false,
            'IDJurisdiccion' => $params->idProvincia,
            'EsAgenteRetencion' => false,
            'CantidadEmpresas' => 0,
            'ExentoIIBB' => false,
            'UsaPrecioFinalConIVA' => true,
            'EnvioAutomaticoComprobante' => false,
            'EnvioAutomaticoRecibo' => false,
            'EsContador' => false,
            'MostrarBonificacionFc' => true,
            'PorcentajeDescuento' => 0,
            'VenderSinStock' => $currentUser->VenderSinStock,
            'TieneDebitoAutomatico' => $currentUser->TieneDebitoAutomatico,
            'IDRedondeo' => 1,
            'EstaBloqueado' => 0,
            'CantIntentos' => 0,
            'ApiKey' => str_replace('-', '', Str::uuid()->toString())
        ]);

        return $user;
    }

    public function inactivateChildUser($childUserDB, $params)
    {
        $childUserDB->categoriaBaja = $params->CategoriaBaja;
        $childUserDB->MotivoBaja = $params->MotivoBaja;
        $childUserDB->Activo = false;
        $childUserDB->FechaBaja = Carbon::now();
        $childUserDB->save();
    }

    /**
     * @param int $userId
     * @return Usuario|null
     */
    public function getById(int $userId): ?Usuario
    {
        return Usuario::find($userId);
    }
}
