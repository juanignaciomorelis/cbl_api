<?php

namespace App\Repositories\Mssql;

use App\Models\Concept;

class VariantRepository
{
    public function getVariants($queryParams){
        $query = Concept::with([
            "variant",
            "conceptsAttributes",
            ])->whereIn("Tipo",['G', 'V']);

        $query->configQuery($queryParams);

        return $query;
    }

    public function getVariant($id){
        return Concept::with([
            "variant",
            "conceptsAttributes",
            ])->whereIn("Tipo",['G', 'V'])
            ->where('IDConcepto', $id)->first();                
    }
    
    public function getParentConcept($id){
        return Concept::where('IDConcepto', $id)->where('IDConceptoPadre', null)->first();
    }
    
    public function updateVariant($id, $variant){

        $concept = Concept::find($id);
                
        $concept->Nombre = $variant['Nombre'];
        $concept->Codigo = $variant['Codigo'];
        $concept->Descripcion = $variant['Descripcion'];
        $concept->Estado = $variant['Estado'];
        $concept->IDMoneda = $variant['IDMoneda'];
        $concept->PrecioUnitario = $variant['PrecioUnitario'];
        $concept->Iva = $variant['Iva'];
        $concept->Observaciones = $variant['Observaciones'];
        $concept->CostoInterno = $variant['CostoInterno'];
        $concept->StockMinimo = $variant['StockMinimo'];
        $concept->CodigoOEM = $variant['CodigoOEM'];
        $concept->IDPersona = $variant['IDPersona'];
        $concept->Rentabilidad = $variant['Rentabilidad'];
        $concept->CodigoBarras = $variant['CodigoBarras'];
        $concept->IDRubro = $variant['IDRubro'];
        $concept->IDSubRubro = $variant['IDSubRubro'];
        $concept->IDPlanDeCuentaCompras = $variant['IDPlanDeCuentaCompras'];
        $concept->IDPlanDeCuentaVentas = $variant['IDPlanDeCuentaVentas'];
        $concept->IDPlanDeCuentaMercaderia = $variant['IDPlanDeCuentaMercaderia'];
        $concept->PrecioAutomatico = $variant['PrecioAutomatico'];
        $concept->Visible = $variant['Visible'];
        $concept->MostrarDetallado = $variant['MostrarDetallado'];
        $concept->ConDespacho = $variant['ConDespacho'];
        $concept->AplicaRG5329 = $variant['AplicaRG5329'];
        $concept->Foto = $variant['Foto'];
        $concept->IDConceptoPadre = $variant['IDConceptoPadre'];
        $concept->PrecioFinal = $variant['PrecioFinal'];
        $concept->CodigoProveedor = $variant['CodigoProveedor'];
        $concept->FechaModificacionPrecio = $variant['FechaModificacionPrecio'];
        
        return $concept->save();
    }
}