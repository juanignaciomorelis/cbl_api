<?php 
namespace App\Providers\Addons\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static object createSql($entity, array $payload)
 * @method static void transaction($finish = false, $break = false)
 * @method static void updateOrCreateSql($entity, $params, $payload)
 * @method static void finish()
 * @method static void kill()
 */
class Transactions extends Facade{
    protected static function getFacadeAccessor(){return 'Transactions';}
}