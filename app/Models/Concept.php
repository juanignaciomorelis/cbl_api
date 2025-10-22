<?php
namespace App\Models;

use App\Http\Helper\DataBaseHelper;
use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Config;

/**
 * App\Models\Concept
 *
 * @property int $IDConcepto
 * @property int $IDConceptoPadre
 * @property string $Codigo
 * @property string $Nombre
 * @property string $Descripcion
 * @property float $Cantidad
 * @property string $Tipo
 */
class Concept extends MasterModel
{
    use HasFactory;

    const CREATED_AT = 'FechaAlta';
    const UPDATED_AT = 'FechaModificacion';

    protected $table = 'Conceptos';
    protected $guarded = [];
    protected $primaryKey = 'IDConcepto';

    public static function booted(): void{
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    protected $casts = [
        "IDConcepto" => 'integer',
        "Iva" => "float",
        "IDMoneda" => 'integer',
        "PrecioUnitario" => "float",
        "CostoInterno" => "float",
        "Rentabilidad" => "float",
        "IDUsuario" => "integer",
        "IDRubro" => "integer",
        "IDSubRubro" => "integer",
        "PrecioAutomatico" => "boolean",
        "Visible" => "boolean",
        "MostrarDetallado" => "boolean",
        "ConDespacho" => "boolean",
        "AplicaRG5329" => "boolean",
        "PrecioFinal" => "float",
        "StockMinimo" => "integer",
        "IDPersona" => 'integer',
        "IDPlanDeCuentaVentas" => 'integer',
        "IDPlanDeCuentaCompras" => 'integer',
        "IDPlanDeCuentaMercaderia" => 'integer',
        "IDTasaIva" => 'integer'
    ];

    public function getFechaAltaAttribute($value)
    {
        return Carbon::create($value)->tz(Config::get('app.timezone'))->toDateTimeString();
    }

    public function getFechaModificacionAttribute($value)
    {
        return Carbon::create($value)->toDateTimeString();
    }

    public function getFechaModificacionPrecioAttribute($value)
    {
        return Carbon::create($value)->toDateTimeString();
    }

    public function user(){
        return $this->belongsTo(Usuario::class, 'IDUsuario', 'IDUsuario');
    }
    public function combo(){
        return $this->hasMany(ComboConcept::class, 'IDConceptoCombo', 'IDConcepto');
    }
    public function stock(){
        return $this->hasMany(ConceptStock::class, 'IDConcepto', 'IDConcepto');
    }
    public function purchaseRetail(){
        return $this->hasMany(PurchaseRetail::class, 'IDConcepto', 'IDConcepto');
    }
    public function budgetDetail(){
        return $this->hasMany(BudgetDetail::class, 'IDConcepto', 'IDConcepto');
    }
    public function vouchersDetail(){
        return $this->hasMany(VouchersDetail::class, 'IDConcepto', 'IDConcepto');
    }
    public function saleOrderDetail(){
        return $this->hasMany(SaleOrderDetail::class, 'IDConcepto', 'IDConcepto');
    }
    public function paymentsDetail(){
        return $this->hasMany(PaymentsDetail::class, 'IDConcepto', 'IDConcepto');
    }
    public function deliveryNoteDetail(){
        return $this->hasMany(DeliveryNoteDetail::class, 'IDConcepto', 'IDConcepto');
    }
    public function purchaseOrdersDetail(){
        return $this->hasMany(PurchaseOrdersDetail::class, 'IDConcepto', 'IDConcepto');
    }
    //TODO: Chequear la relacion
    public function purchasePlan(){
        return $this->belongsTo(Usuario::class, 'IDPlanDeCuenta', 'IDPlanDeCuentaCompras');
    }
    //TODO: Chequear la relacion
    public function salePlan(){
        return $this->belongsTo(Usuario::class, 'IDPlanDeCuenta', 'IDPlanDeCuentaVentas');
    }
    public function saleAccount(): BelongsTo
    {
        return $this->belongsTo(PlanDeCuenta::class, 'IDPlanDeCuentaVentas', 'IDPlanDeCuenta');
    }
    //TODO: Chequear la relacion
    public function merchandisePlan(){
        return $this->belongsTo(Usuario::class, 'IDPlanDeCuenta', 'IDPlanDeCuentaMercaderia');
    }
    public function ivaRate(){
        return $this->hasOne(Rate::class, 'IDTasaIva', 'IDTasaIva');
    }

    public function scopeDuplicateSku($q, $code){
        return $q->where('Codigo', $code);
    }

    public function scopeWhereType($q, $type){
        return $q->where('Tipo', $type);
    }

    public function scopeSearch($query, $search){
        $search = DataBaseHelper::productSearchEscape($search);
        return $query->where('Nombre', 'like', "%{$search}%")
            ->orWhere('Codigo', 'like', "%{$search}%")
            ->orWhere('Descripcion', 'like', "%{$search}%");
    }
    
    public function scopeCleanList($q){
        return $q->whereNotIn('Tipo', ['G', 'V']);
    }
    public function conceptsAttributes(){
        return $this->hasMany(ConceptsAttributes::class, 'IDConcepto', 'IDConcepto');
    }

    public function variant(){
        return $this->hasMany(Concept::class, 'IDConceptoPadre', 'IDConcepto');
    }

    public function publications(){
        return $this->hasMany(IntegrationPubConfig::class, 'IDConcepto', 'IDConcepto');
    }

    public function comboItems()
    {
        return $this->hasMany(ComboConcept::class, 'IDConceptoItem', 'IDConcepto');
    }
}
