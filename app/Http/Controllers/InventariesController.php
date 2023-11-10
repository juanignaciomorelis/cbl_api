<?php
namespace App\Http\Controllers;

use App\Contracts\Inventory;
use Illuminate\Http\Request;
use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\InventaryCollection;
use App\Http\Services\InventaryAdditionalService;
use App\Http\Services\InventaryService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Log; //log de errores

class InventariesController extends Controller
{
    
    public function __construct( public Inventory $inventory){
        if(JWTAuth::hasRole("INVENTORIES") || JWTAuth::hasPermission("MODIFICATION_STOCK")) return true;
        else throw new ContabiliumException('UNAUTHORIZED');  
    }

    public function index(Request $request){
       $inventory = $this->inventory->getInventaries($request->query());

        return new InventaryCollection($inventory);
    }

}
