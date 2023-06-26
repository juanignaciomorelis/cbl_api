<?php
namespace App\Integrations;

use Illuminate\Support\Str;
use App\Models\ComboConcept;
use App\Contracts\Integration;
use App\Traits\IntegrationTrait;
use Illuminate\Support\Facades\DB;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Redis\RedisIntegration;
use App\Models\Integration as IntegrationModel;

class OpnIntegration extends RedisIntegration implements Integration{

    use IntegrationTrait;
    
    public function __construct(public $typeMove){
        $this->getConnection();
    }

    public function queueIntegrationSimple($idConcept, $withCombo, $idUser = null){
        //TODO se elimina funcionalidad del if ln:154 a ln:168
        $integrations = IntegrationModel::with("parameters")
            ->where("IDUsuario", $idUser ?? JWTAuth::id())
            ->where("Tipo", "<>", "MercadoPago")
            ->whereNull("FechaEliminacion")
            ->get();
        //TODO ln 176 a 177 ver de implementar en otro metodo cuando llegue el momento

        $integrations->each(function($item, $key) use($idConcept, $withCombo){
            if($item->Tipo != "MercadoLibre" && $item->Tipo != "Shopee" && $item->Tipo != "TiendaNube"){
                if($item->parameters->contains(fn($item) => $item->Clave == "Url" && $item->Valor != ""))
                    $this->toRedis($item, $idConcept, $withCombo);
            }
        });
    }
    public function toRedis($item, $idConcept, $withCombo, $publication = null){
        $key = Str::replace(" ", "_", $this->typeMove);
        $userId = JWTAuth::id();
        if($item->Tipo != "MercadoLibre" && $item->Tipo != "Shopee" && $item->Tipo != "TiendaNube"){
            $value = Str::slug("{$this->getType($item->Tipo)} {$userId} {$idConcept} {$item->IDIntegracion} {$publication}", "_");
            $this->addQueue($key, $value);

            if($withCombo){
                $combos = ComboConcept::select('IDConceptoCombo')->where('IDConceptoItem', $idConcept)->distinct()->get();
                foreach($combos as $combo){
                    $value = Str::slug("{$this->getType($item->Tipo)} {$userId} {$combo->IDConceptoCombo} {$item->IDIntegracion} {$publication}", "_");
                    $this->addQueue($key, $value);
                }
            }
        return;    
        }
        $pub = DB::select("exec ObtenerPublicacionesParaRedis ?,?,?,?,?", [$userId, $item->IDIntegracion, $idConcept, $withCombo ? "1" : "0", '']);
        
        foreach ($pub as $int)
        {
            $value = "{$this->getType($item->Tipo)}{$userId}{$int->IDConceptoCombo}{$item->IDIntegracion}{$int->text}";
            $this->addQueue($key, $value);
        }

    }
    
    public function addQueue($key, $value){
        $this->connection->sadd($key, $value);
        while(true){
            if(!$this->connection->sismember($key, $value)){
                $this->connection->sadd($key, $value);
            }
            break;
        }
    }
}