<?php

namespace App\Repositories\Mssql;

use App\Exceptions\ContabiliumException;
use App\Models\ComboConcept;
use App\Models\Concept;
use App\Models\ConfigPublishIntegration;
use App\Models\RawsRemoved;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

//use App\Models\Scopes\UserScope;


class ConceptsRepository {

    public function getConcepts($queryParams){

        $mandatoryRelations = ['stock', 'saleAccount'];
        $query = Concept::with($mandatoryRelations)
            ->when(isset($queryParams['inventoryId']),
                fn($q) => $q->withSum([
                    'stock as stockTotal' => fn($subQuery) => $subQuery->where('IDInventario', $queryParams['inventoryId'])
                ], 'Stock')
                    ->withSum([
                        'stock as reserveTotal' => fn($subQuery) => $subQuery->where('IDInventario', $queryParams['inventoryId'])
                    ], 'Reserva')
                    ->whereHas('stock', fn($subQuery) => $subQuery->where('IDInventario', $queryParams['inventoryId'])),
                fn($q) => $q->withSum('stock as stockTotal', 'Stock')
                    ->withSum('stock as reserveTotal', 'Reserva')
            );

        $query->configQuery($queryParams);
        if(!isset($queryParams['all']))$query->cleanList();

        if(isset($queryParams['variants'])){
            if ($queryParams['variants'])$query->WhereNotNull('IDConceptoPadre')->orderBy('IDConceptoPadre','desc');

            if (!$queryParams['variants'])$query->WhereNull('IDConceptoPadre');
        }

        if($queryParams['status'] ?? null) $query->where('Estado', $queryParams['status']);

        if($queryParams['distinct'] ?? null) $query->DistinctColumn($queryParams['distinct']);

        if($queryParams['search'] ?? null) $query->search($queryParams['search']);

        $query->when($queryParams["type"] ?? null, fn($q) => $q->whereType(explode(",",$queryParams["type"])));

        $query->when($queryParams["currency"] ?? null, fn($q) => $q->where('IDMoneda', $queryParams["currency"]));

        $query->when($queryParams["provider"] ?? null, fn($q) => $q->where('IDPersona', $queryParams["provider"]));

        $query->when($queryParams["subHeading"] ?? null, fn($q) => $q->where('IDSubRubro', $queryParams["subHeading"]));

        $query->when($queryParams["heading"] ?? null, fn($q) => $q->where('IDRubro', $queryParams["heading"]));

        $query->when(isset($queryParams["salesVisible"]), fn($q) => $q->where('Visible', $queryParams["salesVisible"]));

        $query->when(!Arr::exists($queryParams,'select') ,
            fn($q) => $q->with(array_merge($mandatoryRelations, ['combo']))
        );

        return $query->orderBy('Nombre', 'ASC');
    }

    public function getCombos($queryParams){
        $query = Concept::query();

        $query->configQuery($queryParams);

        $query->whereType("C");

        $query->when($queryParams["currency"] ?? null, fn($q) => $q->where('IDMoneda', $queryParams["currency"]));

        return $query;
    }

    public function getServices($queryParams){
        $query = Concept::query();

        $query->configQuery($queryParams);

        $query->whereType("S");

        $query->when($queryParams["currency"] ?? null, fn($q) => $q->where('IDMoneda', $queryParams["currency"]));

        return $query;
    }

    public function getProducts($queryParams){
        $query = Concept::query();

        $query->configQuery($queryParams);

        $query->whereType("P");

        $query->when($queryParams["currency"] ?? null, fn($q) => $q->where('IDMoneda', $queryParams["currency"]));

        return $query;
    }

    public function getConcept($id){
        $concept =  Concept::with([
            "combo",
            "combo.item:IDConcepto,Codigo,Nombre,PrecioUnitario,CostoInterno,PrecioFinal",
            'stock'
            ])->find($id);
        if($concept) return $concept;
        throw new ContabiliumException('ENTITY_NOT_FOUND');
    }

    public function getConceptsByIds(array $conceptIds): Collection
    {
        return Concept::whereIn('IDConcepto', $conceptIds)->get();
    }

    public function getComboItemsByConceptIds(array $conceptIds): Collection
    {
        return ComboConcept::with('item')
            ->whereIn('IDConceptoCombo', $conceptIds)
            ->get();
    }

    public function getConceptWithRelations($id){
        $concept =  Concept::with(['combo', 'stock', 'stock.inventory'])->find($id);
        if($concept) return $concept;
        throw new ContabiliumException('ENTITY_NOT_FOUND');
    }

    public function getConceptToDelete($id){
        $concept =  Concept::with(['purchaseOrdersDetail', 'purchaseRetail', 'budgetDetail', 'vouchersDetail', 'saleOrderDetail', 'paymentsDetail', 'deliveryNoteDetail', 'combo', 'comboItems'])->find($id);
        if($concept) return $concept;
        throw new ContabiliumException('ENTITY_NOT_FOUND');
    }

    public function duplicateCode($code, $id){
        return Concept::duplicateSku($code)->where('IDConcepto', '<>', $id)->first();
    }

    public function deleteConcept($concept){

        $configIntegrations = ConfigPublishIntegration::where('IDConcepto', $concept->IDConcepto)->get();

        try{
            if ($configIntegrations->count() > 0) ConfigPublishIntegration::where('IDConcepto', $concept->IDConcepto)->update(['IDConcepto' => null]);

            //Guarda el historial en RawsEliminados
            $raws = new RawsRemoved();
            $raws->IDUsuario = $concept->IDUsuario;
            $raws->Tipo = 'Conceptos';
            $raws->ReferenciaId = $concept->IDConcepto;
            $raws->ReferenciaText = $concept->Codigo;
            $raws->Fecha = Carbon::now();
            $raws->save();

            //Generar a futuro la parte del borrado de foto del concepto
            //$archivo = $concept->Foto;
            $concept->delete();
        }catch(Exception $e){
            throw new ContabiliumException('INTERNAL_CODE_ERROR');
        }

    }


    public function getProductsIdsByCurrency(int $currencyId)
    {
        return Concept::select('IDConcepto')->where([
            'IDMoneda' => $currencyId,
            'Estado' => 'A'
        ])->get();
    }

    public function getConceptById(int $id) {
        return Concept::where('IDConcepto', $id)->first();
    }

    public function getConceptBySku(string $code) {
        return Concept::where('Codigo', $code)->first();
    }

    public function inactivateConceptById($ids){
        if(!is_array($ids)) $ids = [$ids];
        return Concept::whereIn('IDConcepto', $ids)
                        ->where('Estado', 'A')
                        ->update([
                            'Estado' => 'I',
                            'Stock' => DB::raw("CASE WHEN Stock > 0 THEN 0 ELSE Stock END"),
                            'StockMinimo' => DB::raw("CASE WHEN StockMinimo IS NOT NULL THEN NULL ELSE StockMinimo END"),
                        ]);
    }

    public function getNonSTypeConcepts(array $conceptIds)
    {
        return Concept::with('combo')
            ->whereIn('IDConcepto', $conceptIds)
            ->where('Tipo', '!=', 'S')
            ->get();
    }

    public function getNonServiceConceptById(int $id)
    {
        return Concept::with('combo')
            ->where('IDConcepto', $id)
            ->where('Tipo', '!=', 'S')
            ->first();
    }

    /**
     * Obtiene el precio medio ponderado para un producto
     *
     * @param int $conceptId ID del concepto para calcular el precio
     * @param DateTime|null $date Fecha hasta la cual calcular el precio (por defecto: fecha actual)
     * @return array Resultado completo de la consulta
     */
    public function getWeightedAveragePrice(int $conceptId, ?DateTime $date = null): array
    {
        $currentDate = $date ? $date->format("Y-m-d H:i:s") : date("Y-m-d H:i:s");

        return DB::select("SELECT dbo.ObtenerPrecioMedioPonderado(?, ?) as wap", [
            $conceptId,
            $currentDate
        ]);
    }

    /**
     * Obtiene el precio medio ponderado para un combo
     *
     * @param int $conceptId ID del combo para calcular el precio
     * @param DateTime|null $date Fecha hasta la cual calcular el precio (por defecto: fecha actual)
     * @return array Resultado completo de la consulta
     */
    public function getWeightedAverageComboPrice(int $conceptId, ?DateTime $date = null): array
    {
        $currentDate = $date ? $date->format("Y-m-d H:i:s") : date("Y-m-d H:i:s");

        return DB::select("SELECT dbo.ObtenerPrecioMedioPonderadoCombo(?, ?) as wap", [
            $conceptId,
            $currentDate
        ]);
    }

    public function executeFIFOorLIFOQuery(string $procedureName, $item, string $dateCreated, int $userId, string $inventoryValuationMethod): float
    {
        DB::statement("CREATE TABLE ##TempResult (Precio DECIMAL(18, 2));");

        $sql = "
        INSERT INTO ##TempResult
        EXEC {$procedureName}
            @IDConcepto = :conceptId,
            @fechaHasta = :dateCreated,
            @cantAVender = :quantity,
            @metodoOrdenamiento = :inventoryValuationMethod,
            @IDUsuario = :userId
    ";

        DB::statement($sql, [
            'conceptId' => $item->IDConcepto,
            'dateCreated' => $dateCreated,
            'quantity' => (int) $item->Cantidad,
            'inventoryValuationMethod' => $inventoryValuationMethod,
            'userId' => $userId,
        ]);

        $result = DB::select("SELECT Precio FROM ##TempResult");
        DB::statement("DROP TABLE ##TempResult");

        return $result[0]->Precio ?? 0.0;
    }

    public function getWeightedPrice(string $procedureName, int $conceptId, DateTime $date): float
    {
        $sql = "SELECT {$procedureName}(:conceptId, :createdAt)";
        $result = DB::select($sql, [
            'conceptId' => $conceptId,
            'createdAt' => $date->format('Y-m-d H:i:s'),
        ]);

        return !empty($result[0]) && property_exists($result[0], '')
            ? (float) $result[0]->{''}
            : 0.0;
    }
}
