<?php

namespace App\Repositories\Mssql;

use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;

class BulkImportRepository
{
    CONST TABLE = 'temp_concept_table_';
    private int $userId;
    private  $sql;

    public function __construct(){
        $this->userId = JWTAuth::id();
        //$this->sql = new PDO(...config('bulkimport.conection.'.JWTAuth::country()));     
    }

    public function createTable(){
        return Schema::connection(JWTAuth::country())->create(SELF::TABLE.$this->userId, function ($table){
            $table->bigIncrements('IDBulkImport');
            $table->integer('IDUsuario')->unsigned()->notNullable();
            $table->string('Nombre', 500)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->string('Codigo', 50)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->string('Descripcion', 500)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->decimal('PrecioUnitario', 18, 3)->notNullable();
            $table->text('Observaciones')->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->decimal('Iva', 5, 3)->notNullable();
            $table->char('Tipo', 1)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->char('Estado', 1)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->string('Foto', 150)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->decimal('CostoInterno', 18, 3)->nullable();
            $table->integer('StockMinimo')->nullable();
            $table->string('CodigoOEM', 50)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->decimal('Rentabilidad', 18, 3)->default(0)->notNullable();
            $table->string('CodigoBarras', 128)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->string('Rubro', 128)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->string('SubRubro', 128)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('PlanDeCuentaVentas', 150)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('PlanDeCuentaCompras', 150)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('PlanDeCuentaMercaderia', 150)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('Moneda', 3)->collation('Modern_Spanish_CI_AS')->notNullable();
            $table->string('CodigoProveedor', 50)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->boolean('AplicaRG5329')->default(false)->notNullable();

            //Variantes
            $table->string('CodigoVariante', 50)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('NombreVariante', 500)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('Atributo1', 50)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('ItemAtributo1', 50)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('Atributo2', 50)->collation('Modern_Spanish_CI_AS')->nullable();
            $table->string('ItemAtributo2', 50)->collation('Modern_Spanish_CI_AS')->nullable();       
        });
    }

    public function insertTable($params){
        collect($params)->chunk(50)->each(
            function ($params){
                DB::table(SELF::TABLE.$this->userId)->insert($params->toArray());
            }
        );
           
    }

    public function dropTable(){
        //return $this->sql->exec('DROP TABLE '.SELF::TABLE.$this->userId);
        return Schema::dropIfExists(SELF::TABLE.$this->userId);
    }
}