<?php

namespace App\Repositories\Mssql;

use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BulkImportRepository
{
    const TABLE = 'temp_concept_table_';
    private int $userId;

    public function __construct(){
        $this->userId = JWTAuth::id();
    }

    public function createTable($errors = false){
        return Schema::connection(JWTAuth::country())->create(SELF::TABLE.$this->userId, function ($table) use ($errors){
            $table->bigIncrements('IDBulkImport');
            $table->text('IDUsuario')->unsigned()->nullable();
            $table->text('Nombre')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Codigo')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Descripcion')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('PrecioUnitario')->nullable();
            $table->text('Observaciones')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Iva')->nullable();
            $table->text('Tipo')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Estado')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Foto')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('CostoInterno')->nullable();
            $table->text('StockMinimo')->nullable();
            $table->text('CodigoOEM')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Rentabilidad')->default(0)->nullable();
            $table->text('CodigoBarras')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Rubro')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('SubRubro')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('PlanDeCuentaVentas')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('PlanDeCuentaCompras')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('PlanDeCuentaMercaderia')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Moneda')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('CodigoProveedor')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('AplicaRG5329')->default(false)->nullable();

            //Variantes
            $table->text('CodigoVariante')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('NombreVariante')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Atributo1')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('ItemAtributo1')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Atributo2')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('ItemAtributo2')->collation('Modern_Spanish_CI_AS')->nullable();
            
            //Errores
            if ($errors) $table->text('Errores')->collation('Modern_Spanish_CI_AS')->nullable();
        });
    }

    public function insertTable($params){
        collect($params)->chunk(50)->each(
            function ($params){
                DB::connection(JWTAuth::country())->table(SELF::TABLE.$this->userId)->insert($params->toArray());
            }
        );
    }

    public function dropTable(){
        return Schema::connection(JWTAuth::country())->dropIfExists(SELF::TABLE.$this->userId);
    }


    public function getTempData() {
        return DB::connection(JWTAuth::country())->table(SELF::TABLE.$this->userId)->get();
    }
}