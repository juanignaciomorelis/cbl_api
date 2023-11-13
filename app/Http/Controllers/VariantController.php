<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Providers\Addons\Facades\JWTAuth;
use App\Http\Services\VariantService;
use App\Http\Requests\VariantRequest;
use App\Http\Services\ProductService;

class VariantController extends Controller
{
    public function __construct(
            public VariantService $variantService,
            public ProductService $productService
            ){}

    public function store(VariantRequest $request){
        
        try{
            
            $payload = $request->all();

            $atributes = $payload['Atributo']; 
            $variants = $payload['Variante'];

            unset($payload['Atributo']);
            unset($payload['Variante']);

            $payload["PrecioUnitario"] = 0;

            $productoPadre = $this->productService->store($payload)['id'];
            
            //TODO: Aca va la parte de atributos
            
            $productosHijo = [];

            //Producto hijo
            foreach($variants as $variant) {
                $variant['Descripcion'] = $payload['Descripcion'];
                $variant['IDMoneda'] = $payload['IDMoneda'];
                $variant['PrecioUnitario'] = $payload['PrecioUnitario'];
                $variant['Observaciones'] = $payload['Observaciones'];
                $variant['IDPersona'] = $payload['IDPersona'];
                $variant['IDRubro'] = $payload['IDRubro'];
                $variant['IDSubRubro'] = $payload['IDSubRubro'];
                $variant['IDPlanDeCuentaCompras'] = $payload['IDPlanDeCuentaCompras'];
                $variant['IDPlanDeCuentaVentas'] = $payload['IDPlanDeCuentaVentas'];
                $variant['IDPlanDeCuentaMercaderia'] = $payload['IDPlanDeCuentaMercaderia'];
                $variant['Visible'] = $payload['Visible'];
                $variant['MostrarDetallado'] = $payload['MostrarDetallado'];
                $variant['ConDespacho'] = $payload['ConDespacho'];
                $variant['AplicaRG5329'] = $payload['AplicaRG5329'];
                $variant['Tipo'] = $payload['Tipo'];
                $variant['IDConceptoPadre'] = $productoPadre;

                $productosHijo[] = $this->productService->store($variant)['id'];
            }
            
            return response()->json(['concept' => $productoPadre, 'variants' => $productosHijo], 201);
            
        } catch (Exception $ex) {
            return response()->json(['error' => $ex], 400); //Modificar y usar ContabiliumValidatorException
        }

        
  
    }
            
}
