<?php

namespace App\Models;

use App\Models\Scopes\CountryScope;
use App\Models\Scopes\UserScope;
use DateTime;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Check
 *
 * @package App\Models
 *
 * @property int $IDCheque
 * @property int $IDUsuario
 * @property string $Numero
 * @property DateTime $FechaEmision
 * @property float $Importe
 * @property DateTime $FechaAlta
 * @property string $Estado
 * @property string $Emisor
 * @property string $Observaciones
 * @property DateTime $FechaCobro
 * @property DateTime $FechaVencimiento
 * @property bool $EsPropio
 * @property int $IDBanco
 * @property int $IDMoneda
 * @property int $IDBancoPropio
 * @property string $NroDocumento
 */
class Check extends MasterModel
{
    use HasFactory;

    protected $table = 'Cheques';
    public $timestamps = false;
    protected $primaryKey = 'IDCheque';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $guarded = [];

    /**
     * The "booted" method is called after the model has been booted.
     * It adds global query scopes to the model.
     *
     * @return void
     */
    public static function booted(): void
    {
        static::addGlobalScope(new CountryScope);
        static::addGlobalScope(new UserScope);
    }

    /**
     * Defines a relationship with the Bank model.
     *
     * @return BelongsTo The relationship instance connecting to the Bank model.
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'IDBanco', 'IDBanco');
    }

    /**
     * Establishes a relationship with the Currency model.
     *
     * @return BelongsTo The relationship instance linking to the Currency model.
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'IDMoneda', 'IDMoneda');
    }
}
