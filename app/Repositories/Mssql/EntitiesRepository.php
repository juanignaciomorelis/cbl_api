<?php

namespace App\Repositories\Mssql;

use App\Models\Bank;
use App\Models\BankAccountPlan;
use App\Models\Currency;
use Illuminate\Support\Carbon;

class EntitiesRepository extends Bank{

    //public function __construct(){parent::__construct();}    

    public function getEntities() {
        
        $entities = Bank::get();

        return $entities;
        
    }
    
    public function getEntity($id){
        
        $entitiy = Bank::where('IDBanco', $id)->first();

        return $entitiy;

    }
    
    public function getAccountNumber($baseBankId, $accountName) {

        $account = Bank::where('IDBancoBase', $baseBankId)->where('NroCuenta', $accountName)->first();

        return $account;
        
    }
    
    public function getAccountPlan($accountPlanId) {

        $account = BankAccountPlan::where('IDPlanDeCuenta', $accountPlanId)->first();

        return $account;
        
    }
    
    public function getActiveCurrency($currencyId) {
        
        //TODO: este metodo debe ser agregado dentro del modulo de monedas una vez mergeado
        $currency = Currency::where('IDMoneda', $currencyId)->first();
        
        return $currency;
    }
    
    public function storeEntity($entity) {
        
        $entity = Bank::create([
            'IDUsuario' => 26, //el Scope toma el user para hacer un create?
            'NroCuenta' => $entity->accountName,
            'Activo' => $entity->enabled,
            'FechaAlta' => Carbon::now()->toDateTimeString(),
            'SaldoInicial' => $entity->initialBalance,
            'IDBancoBase' => $entity->baseBankId,
            'Ejecutivo' => $entity->executive,
            'Direccion' => $entity->address,
            'Telefono' => $entity->phone,
            'Email' => $entity->email,
            'Observaciones' => $entity->observations,
            'Tipo' => $entity->type,
            //'IDBanco' => '', //Autoincremental?
            'TipoTarjeta' => null,
            'IDMoneda' => $entity->currencyId,
            'SaldoActual' => $entity->actualBalance,
            'EstadoModificadoPor' => null,
            'FechaBaja' => null
            ]);
        dd($entity->toSql());
        
        /*
         * 
         * //Solo UPDATE
                if (!auxBool && entity.Activo && dbContext.CondicionesVentas.Any(x => x.IDBanco == id && x.Activa))
                    throw new BusinessException("El Banco/Entidad se encuentra asociada a 1 o más condiciones de venta que estan bloqueando su desactivacion.");

                if (auxBool && auxBool != entity.Activo)
                {
                    entity.EstadoModificadoPor = usuEmail;
                    entity.FechaBaja = null;
                }
                else if (!auxBool && auxBool != entity.Activo)
                {
                    entity.EstadoModificadoPor = usuEmail;
                    entity.FechaBaja = DateTime.Now;
                }
            }
            else
            {
                entity = new Bancos();
                entity.FechaAlta = DateTime.Now;
                entity.IDUsuario = idUsuario;
                entity.SaldoActual = 0;
            }
         * 
         * entity.IDBancoBase = idBancoBase;
            entity.NroCuenta = nroCuenta.ToString().Trim();
            entity.IDMoneda = idMoneda;
            //entity.Moneda = moneda;
            entity.Activo = auxBool;
            entity.Tipo = tipo;
            entity.Ejecutivo = ejecutivo;
            entity.Direccion = direccion;
            entity.Telefono = telefono;
            entity.Email = email;
            entity.Observaciones = observacion;
         * 
         * 
         * 
            'IDBancoBase' => $entity->baseBankId,
            'IDMoneda' => $entity->currencyId,
            'IDPlanDeCuenta' => $entity->accountPlanId,
            'Activo' => $entity->enabled,
            'NroCuenta' => $entity->accountName,
            'SaldoInicial' => $entity->initialBalance,
            'Ejecutivo' => $entity->executive,
            'Direccion' => $entity->address,
            'phone' => $entity->phone,
            'Email' => $entity->email,
            'Observaciones' => $entity->observations,
            'Tipo' => $entity->type,
            'SaldoActual' => $entity->actualBalance
         * 
            IDUsuario
            NroCuenta
            Activo
            FechaAlta
            SaldoInicial
            IDBancoBase
            Ejecutivo
            Direccion
            Telefono
            Email
            Observaciones
            Tipo
            IDBanco
            TipoTarjeta
            IDMoneda
            SaldoActual
            EstadoModificadoPor
            FechaBaja
         */
    }

}