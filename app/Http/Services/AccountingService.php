<?php

namespace App\Http\Services;

use App\Models\Bank;
use App\Models\AccountPlan;
use App\Http\Services\Service;
use App\Models\BankAccountPlan;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\EntitiesRepository;

class AccountingService extends Service{
    
    public function __construct(
        public EntitiesRepository $entitiesRepository
    ){}

    //TODO REFACTOR    
    public function createBankAccount(int $bankId, int $accountPlanId) : bool{

        $errors = [];
        $bankAccountPlan = BankAccountPlan::find($bankId);

        if (!$bankAccountPlan && $accountPlanId) {
        
            $config = $this->entitiesRepository->getConfigAccountPlan();

            if (!$config) $errors = [...$errors, 'ACCOUNTPLAN_NOT_EXIST'];
            
            $bank = Bank::find($bankId);
            
            if (!$bank) $errors = [...$errors, 'USERBANK_NOT_EXIST'];
                
            $parentAccount = $this->entitiesRepository->getAccountPlan($config->IDCtaBancos);

            if (!$parentAccount) $errors = [...$errors, 'USERACOOUNTPLAN_NOT_EXIST'];
            
            $maxCode = $this->entitiesRepository->getMaxCodePCxIDPadre($parentAccount->IDPlanDeCuenta);

            if (!$maxCode) $errors = [...$errors, 'USERACOOUNTPLAN_NOT_EXIST'];
            
            $baseBank = $this->entitiesRepository->getBaseBank($bank->IDBancoBase);
            
            $accountName = "Cta cte banco " . $baseBank->Nombre;
            
            if ($maxCode->Puntos)
                $code = $parentAccount->Codigo . '.' . ($maxCode->Numero + 1);
            else 
                $code = ($maxCode->Numero + 1);
            
            if (!$accountPlanId) {

                $entity = [];
                $entity['Nombre'] = $accountName;
                $entity['Codigo'] = $code;
                $entity['IDPadre'] = $parentAccount->IDPlanDeCuenta;
                $entity['AdminiteAsientoManual'] = true;
                $entity['TipoDeCuenta'] = 'ACTIVO';
                
                $accountPlan = AccountPlan::create($entity);
                
            }else{
                $accountPlan = AccountPlan::find($accountPlanId);
            }
            
            if (!$bankAccountPlan) {

                $bankAccountPlan = [];
                $bankAccountPlan['IDBanco'] = $bankId;
                $bankAccountPlan['IDPlanDeCuenta'] = $accountPlan->IDPlanDeCuenta;
                $bankAccountPlan['IDUsuario'] = JWTAuth::id();
                
                BankAccountPlan::create($bankAccountPlan);
                
            } else {
                $bankAccountPlan->IDPlanDeCuenta = $accountPlan->IDPlanDeCuenta;
                $bankAccountPlan->save();
            }

            return true;
        }
        return false;
    }
}