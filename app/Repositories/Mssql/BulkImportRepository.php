<?php

namespace App\Repositories\Mssql;

use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\DB;
use PDO;

class BulkImportRepository
{
    CONST TABLE = 'temp_concept_table_';
    private int $userId;
    private  $sql;

    public function __construct(){
        $this->userId = JWTAuth::id();
        $this->sql = new PDO(...config('bulkimport.variant.conection.'.JWTAuth::country()));     
    }

    public function createTable(){
        try {
                $this->sql->exec('CREATE TABLE '.SELF::TABLE.$this->userId.'(
                    IDBulkImport int IDENTITY(1,1) NOT NULL PRIMARY KEY,
                    IDUsuario int NOT NULL,
                    Nombre varchar(500) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    Codigo varchar(50) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    Descripcion varchar(500) COLLATE Modern_Spanish_CI_AS NULL,
                    PrecioUnitario decimal(18,3) NOT NULL,
                    Observaciones text COLLATE Modern_Spanish_CI_AS NOT NULL,
                    Iva decimal(5,3) NOT NULL,
                    Tipo char(1) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    Estado char(1) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    Foto varchar(150) COLLATE Modern_Spanish_CI_AS NULL,
                    CostoInterno decimal(18,3) NULL,
                    StockMinimo int NULL,
                    CodigoOEM varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                    Rentabilidad decimal(18,3) DEFAULT 0 NOT NULL,
                    CodigoBarras varchar(128) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    Rubro varchar(128) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    SubRubro varchar(128) COLLATE Modern_Spanish_CI_AS NULL,
                    PlanDeCuentaVentas varchar(150) COLLATE Modern_Spanish_CI_AS NULL,
                    PlanDeCuentaCompras varchar(150) COLLATE Modern_Spanish_CI_AS NULL,
                    PlanDeCuentaMercaderia varchar(150) COLLATE Modern_Spanish_CI_AS NULL,
                    Moneda varchar(3) COLLATE Modern_Spanish_CI_AS NOT NULL,
                    CodigoProveedor varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                    AplicaRG5329 bit DEFAULT 0 NOT NULL,
                    
                    CodigoVariante varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                    NombreVariante varchar(500) COLLATE Modern_Spanish_CI_AS NULL,
                    Atributo1 varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                    ItemAtributo1 varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                    Atributo2 varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                    ItemAtributo2 varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                );'
            );

            return true;
        } catch (\Throwable $th) {
            return false;
        }
        
    }

    public function insetrTable($params){
        return $this->sql->exec(
            "INSERT INTO ".SELF::TABLE.$this->userId."(
                IDUsuario,
                Nombre,
                Codigo,
                Descripcion,
                PrecioUnitario,
                Observaciones,
                Iva,
                Tipo,
                Estado,
                Foto,
                CostoInterno,
                StockMinimo,
                CodigoOEM,
                Rentabilidad,
                CodigoBarras,
                Rubro,
                SubRubro,
                PlanDeCuentaVentas,
                PlanDeCuentaCompras,
                PlanDeCuentaMercaderia,
                Moneda,
                CodigoProveedor,
                AplicaRG5329,
                
                CodigoVariante,
                NombreVariante,
                Atributo1,
                ItemAtributo1,
                Atributo2,
                ItemAtributo2
            )
            VALUES(
                '".$params['IDUsuario']."',
                '".$params['Nombre']."',
                '".$params['Codigo']."',
                '".$params['Descripcion']."',
                '".$params['PrecioUnitario']."',
                '".$params['Observaciones']."',
                '".$params['Iva']."',
                '".$params['Tipo']."',
                '".$params['Estado']."',
                '".$params['Foto']."',
                '".$params['CostoInterno']."',
                '".$params['StockMinimo']."',
                '".$params['CodigoOEM']."',
                '".$params['Rentabilidad']."',
                '".$params['CodigoBarras']."',
                '".$params['Rubro']."',
                '".$params['SubRubro']."',
                '".$params['PlanDeCuentaVentas']."',
                '".$params['PlanDeCuentaCompras']."',
                '".$params['PlanDeCuentaMercaderia']."',
                '".$params['Moneda']."',
                '".$params['CodigoProveedor']."',
                '".$params['AplicaRG5329']."',
            
                '".$params['CodigoVariante']."',
                '".$params['NombreVariante']."',
                '".$params['Atributo1']."',
                '".$params['ItemAtributo1']."',
                '".$params['Atributo2']."',
                '".$params['ItemAtributo2']."'
            );"
        );        
    }

    public function dropTable(){
        return $this->sql->exec('DROP TABLE '.SELF::TABLE.$this->userId);
    }


    public function getTable(){
        return DB::table(SELF::TABLE.$this->userId)->get();
    }
}