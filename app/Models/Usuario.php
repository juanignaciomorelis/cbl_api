<?php

namespace App\Models;

use App\Enums\ReceiptTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Usuario
 * @package App\Models
 *
 * @property int $IDUsuario
 */
class Usuario extends Model
{
    use HasFactory;

    /**
     * Table name.
     * @var string.
     */
    protected $table = 'Usuarios';


    /**
     * No timestamps (updated_at, created_at)
     * @var bool
     */
    public $timestamps = false;

    /**
     * Table primary key.
     * @var string.
     */
    protected $primaryKey = 'IDUsuario';

    /**
     * Table primary key autoincrementing?.
     * @var bool.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     * @var bool.
     */
    protected $keyType = 'int';

    /**
     * @var array.
     */
    protected $guarded = [];

    protected $hidden = [
        'Pwd'
    ];

    public function idp()
    {
        return $this->hasOne(UsuarioIDP::class, 'IDUsuario', 'IDUsuario');
    }


    public function jwt()
    {
        return $this->hasOne(UsuarioJWT::class, 'IDUsuario', 'IDUsuario');
    }

    public function usuarioconfirmacion()
    {
        return $this->hasOne(UsuariosConfirmacion::class, 'IDUsuario', 'IDUsuario');
    }

    public function planesPagos()
    {
        return $this->hasMany(PlanesPagos::class, 'IDUsuario', 'IDUsuario');
    }


    public function puntosDeVenta()
    {
        return $this->hasMany(PuntosDeVenta::class, 'IDUsuario', 'IDUsuario');
    }


    public function bancos()
    {
        return $this->hasMany(Banco::class, 'IDUsuario', 'IDUsuario');
    }


    public function monedas()
    {
        return $this->hasMany(Monedas::class, 'IDUsuario', 'IDUsuario');
    }

    public function currencies()
    {
        return $this->hasMany(Monedas::class, 'IDUsuario', 'IDUsuario');
    }

    public function cajas()
    {
        return $this->hasMany(Caja::class, 'IDUsuario', 'IDUsuario');
    }

    public function usuariosAdicionales()
    {
        return $this->hasMany(UsuariosAdicionales::class, 'IDUsuario', 'IDUsuario');
    }

    public function condicionesventa()
    {
        return $this->hasMany(CondicionesVenta::class, 'IDUsuario', 'IDUsuario');
    }

    public function configuracionplandecuentas()
    {
        return $this->hasOne(ConfiguracionPlanDeCuenta::class, 'IDUsuario', 'IDUsuario');
    }

    public function planesdecuenta()
    {
        return $this->hasMany(PlanDeCuenta::class, 'IDUsuario', 'IDUsuario');
    }

    public function rubros()
    {
        return $this->hasMany(Rubro::class, 'IDUsuario', 'IDUsuario');
    }

    public function personas()
    {
        return $this->hasMany(Persona::class, 'IDUsuario', 'IDUsuario');
    }

    public function config()
    {
        return $this->hasMany(ConfiguracionUsuario::class, 'IDUsuario', 'IDUsuario');
    }

    public function rounding(){
        return $this->hasOne(Rounding::class, "IDRedondeo", "IDRedondeo");
    }

    public function plan(){
        return $this->hasOne(PlanesPagos::class, "IDUsuario", "IDUsuario");
    }

    public function parent(){
        return $this->belongsTo(Usuario::class, 'IDUsuarioPadre');
    }

    public function principal(){
        return $this->hasOne(Usuario::class, 'IDUsuario',  'IDUsuarioPadre');
    }

    public function headings()
    {
        return $this->hasMany(Heading::class, 'IDUsuario', 'IDUsuario');
    }

    public function budgets()
    {
        return $this->hasMany(Budget::class, 'IDUsuario', 'IDUsuario');
    }

    public function priceList()
    {
        return $this->hasMany(PriceList::class, 'IDUsuario', 'IDUsuario');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'IDCiudad', 'IDCiudad');
    }

    public function province()
    {
        return $this->belongsTo(Province::class, 'IDProvincia', 'IDProvincia');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'IDPais', 'IDPais');
    }

    private function allowSaleWithoutStock()
    {
        return $this->VenderSinStock;
    }

    public function isCorporatePlan()
    {
        return $this->UsaPlanCorporativo;
    }

    public function canAccessReceiptType(ReceiptTypeEnum $receiptType): bool
    {
        return in_array($receiptType, $this->getAllowedReceiptTypes());
    }

    public function getAllowedReceiptTypes(): array
    {
        return match (strtoupper($this->CondicionIva)) {
            'RI' => [ReceiptTypeEnum::FCB, ReceiptTypeEnum::NDB, ReceiptTypeEnum::NCB, ReceiptTypeEnum::COT, ReceiptTypeEnum::NCT],
            'EX', 'MO' => [ReceiptTypeEnum::FCC, ReceiptTypeEnum::NDC, ReceiptTypeEnum::NCC, ReceiptTypeEnum::COT, ReceiptTypeEnum::NCT],
            'NI' => [ReceiptTypeEnum::COT, ReceiptTypeEnum::NCT],
            default => [],
        };
    }

    public function isContabiliumUser(): bool
    {
        return str_contains($this->Email, '@contabilium.com');
    }

    public function isMultiCurrencyUser(): bool
    {
        return $this->monedas()
                ->where('Activa', 1)
                ->count() > 1;
    }

    public function usesFinalPriceWithVAT(): bool
    {
        return (bool) $this->UsaPrecioFinalConIVA;
    }

    public function getDefaultCurrency()
    {
        return $this->monedas()
            ->where('Activa', 1)
            ->where('PorDefecto', 1)
            ->first();
    }
}
