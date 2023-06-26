<?php
namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Exceptions\ContabiliumException;
use App\Http\Resources\Collection\HeadingColletion;
use App\Http\Services\HeadingService;
use App\Providers\Addons\Facades\JWTAuth;
use Illuminate\Support\Facades\Log; //log de errores

class HeadingsController extends Controller
{
    public function __construct(public HeadingService $headingService){
        /* Queda pendiente validar los permisos de los roles
        if( !JWTAuth::hasRole("CUSTOMERS_SALES") && 
            (!JWTAuth::hasPermission("MODIFICATION_STOCK") || !JWTAuth::hasPermission("HEADINGS"))
        ) throw new ContabiliumException('UNAUTHORIZED');
        */
    }


    public function index(Request $request){
        $heading    = $this->headingService->getHeadings($request->query());
        
        return new HeadingColletion($heading);
    }


    public function subHeadings(Request $request,$id)
    {
        $subHeading    = $this->headingService->getSubHeadings($request->query(),$id);
        
        return new HeadingColletion($subHeading);
    }
}
