<?php

namespace App\Repositories\Mssql;

use App\Providers\Addons\Facades\JWTAuth;
use PDO;

class BulkImportRepository
{
    CONST TABLE = 'temp_concept_table_';
    private int $userId;
    private  $sql;

    public function __construct(){
        $this->userId = JWTAuth::id();
        $this->sql = new PDO(...config('bulkimport.variant.conection.'.JWTAuth::country()));;     
    }

    public function createTable(){
        return $this->sql->exec('CREATE TABLE '.SELF::TABLE.$this->userId.'(
                IDBulkImport int IDENTITY(1,1) NOT NULL PRIMARY KEY,
                IDConceptoAtributo int NOT NULL,
                IDConcepto int NOT NULL,
                IDUsuario int NOT NULL,
                IDConceptoPadre int NULL,
                Nombre varchar(500) COLLATE Modern_Spanish_CI_AS NOT NULL,
                Codigo varchar(50) COLLATE Modern_Spanish_CI_AS NOT NULL,
                Descripcion varchar(500) COLLATE Modern_Spanish_CI_AS NULL,
                PrecioUnitario decimal(18,3) NOT NULL,
                Observaciones text COLLATE Modern_Spanish_CI_AS NOT NULL,
                Iva decimal(5,3) NOT NULL,
                Tipo char(1) COLLATE Modern_Spanish_CI_AS NOT NULL,
                CostoInterno decimal(18,3) NULL,
                StockMinimo int NULL,
                CodigoOEM varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                Rentabilidad decimal(18,3) DEFAULT 0 NOT NULL,
                CodigoBarras varchar(128) COLLATE Modern_Spanish_CI_AS NOT NULL,
                IDRubro int NOT NULL,
                IDSubRubro int NULL,
                IDPlanDeCuentaVentas int NULL,
                IDPlanDeCuentaCompras int NULL,
                IDMoneda int NOT NULL,
                IDPlanDeCuentaMercaderia int NULL,
                CodigoProveedor varchar(50) COLLATE Modern_Spanish_CI_AS NULL,
                AplicaRG5329 bit DEFAULT 0 NOT NULL,
                IDAtributo1 int NOT NULL,
                IDItemAtributo1 int NOT NULL,
                IDAtributo2 int NULL,
                IDItemAtributo2 int NULL,
            );'
        );
    }

    public function insetrTable($params){
        return $this->sql->exec(
            "INSERT INTO ".SELF::TABLE.$this->userId."(
                IDConceptoAtributo,
                IDConcepto,
                IDUsuario,
                IDConceptoPadre,
                Nombre,
                Codigo,
                Descripcion,
                PrecioUnitario,
                Observaciones,
                Iva,
                Tipo,
                CostoInterno,
                StockMinimo,
                CodigoOEM,
                Rentabilidad,
                CodigoBarras,
                IDRubro,
                IDSubRubro,
                IDPlanDeCuentaVentas,
                IDPlanDeCuentaCompras,
                IDMoneda,
                IDPlanDeCuentaMercaderia,
                CodigoProveedor,
                AplicaRG5329,
                IDAtributo1,
                IDItemAtributo1,
                IDAtributo2,
                IDItemAtributo2
            )
            VALUES(
                '".$params['IDConceptoAtributo']."',
                '".$params['IDConcepto']."',
                '".$params['IDUsuario']."',
                '".$params['IDConceptoPadre']."',
                '".$params['Nombre']."',
                '".$params['Codigo']."',
                '".$params['Descripcion']."',
                '".$params['PrecioUnitario']."',
                '".$params['Observaciones']."',
                '".$params['Iva']."',
                '".$params['Tipo']."',
                '".$params['CostoInterno']."',
                '".$params['StockMinimo']."',
                '".$params['CodigoOEM']."',
                '".$params['Rentabilidad']."',
                '".$params['CodigoBarras']."',
                '".$params['IDRubro']."',
                '".$params['IDSubRubro']."',
                '".$params['IDPlanDeCuentaVentas']."',
                '".$params['IDPlanDeCuentaCompras']."',
                '".$params['IDMoneda']."',
                '".$params['IDPlanDeCuentaMercaderia']."',
                '".$params['CodigoProveedor']."',
                '".$params['AplicaRG5329']."',
                '".$params['IDAtributo1']."',
                '".$params['IDItemAtributo1']."',
                '".$params['IDAtributo2']."',
                '".$params['IDItemAtributo2']."'
            );"
        );        
    }

    public function dropTable(){
        return $this->sql->exec('DROP TABLE '.SELF::TABLE.$this->userId);
    }
}