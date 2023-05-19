<?php 
namespace App\Providers\Addons\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static object createSql($entity, array $payload)
 * @method static void transaction($finish = false, $break = false)
 *
 */
class Transactions extends Facade{
    protected static function getFacadeAccessor(){return 'Transactions';}
}