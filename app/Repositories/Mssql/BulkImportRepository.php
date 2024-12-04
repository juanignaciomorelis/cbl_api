<?php

namespace App\Repositories\Mssql;

use App\Exceptions\ContabiliumException;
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

    public function createTable(){
        return Schema::connection(JWTAuth::country())->create(SELF::TABLE.$this->userId, function ($table) {
            $table->bigIncrements('IDBulkImport');
            $table->text('IDUsuario')->nullable();
            $table->text('Nombre')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Codigo')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('Descripcion')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('PrecioUnitario')->nullable();
            $table->text('Observaciones')->collation('Modern_Spanish_CI_AS')->nullable();
            $table->text('DetalleIva')->collation('Modern_Spanish_CI_AS')->nullable();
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
            $table->text('Errores')->default(null)->collation('Modern_Spanish_CI_AS')->nullable();
        });
    }

    public function insertTable($params){
        if(!$this->existsTable()) throw new ContabiliumException('BULK_IMPORT_TABLE_NO_EXIST');

        $sql = DB::connection(JWTAuth::country())->table(SELF::TABLE.$this->userId);
        $chunk = array_chunk($params, 50);

        foreach ($chunk as $param) {
            $sql->insert($param);
        }
    }

    public function dropTable(){
        return Schema::connection(JWTAuth::country())->dropIfExists(SELF::TABLE.$this->userId);
    }


    public function getTempData($queryParams = null) {
        $query = DB::connection(JWTAuth::country())->table(SELF::TABLE.$this->userId);

        if(isset($queryParams['errors']) && $column = Schema::connection(JWTAuth::country())->hasColumn(SELF::TABLE.$this->userId, 'Errores'))
            $queryParams['errors'] ? $query->whereNotNull('Errores') : $query->whereNull('Errores');
        elseif(!empty($queryParams['errors']) && !$column) return collect([]);

        $query->when($queryParams["type"] ?? null, fn($q) => $q->where('Tipo', explode(",",$queryParams["type"])));
        $query->when($queryParams["currency"] ?? null, fn($q) => $q->where('Moneda', $queryParams["currency"]));
        $query->when($queryParams["subHeading"] ?? null, fn($q) => $q->where('SubRubro', $queryParams["subHeading"]));
        $query->when($queryParams["heading"] ?? null, fn($q) => $q->where('Rubro', $queryParams["heading"]));

        return $query->orderBy('IDBulkImport')->get();
    }


    public function viewErrorCount() : array{
        $table = SELF::TABLE . $this->userId;
        $query = DB::connection(JWTAuth::country())->table($table);
    
        $totalRecords = $query->count('IDBulkImport');
    
        $errorCount = 0;
        if (Schema::connection(JWTAuth::country())->hasColumn($table, 'Errores')) {
            $errorCount = $query->whereNotNull('Errores')->count('IDBulkImport');
        }
    
        return [
            'total' => $totalRecords,
            'wrong' => $errorCount,
        ];
    }


    public function existsTable() : bool {
        return Schema::connection(JWTAuth::country())->hasTable(SELF::TABLE.$this->userId);
    }
    
}