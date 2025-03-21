<?php

namespace App\Repositories\Mssql;

use App\Models\Inventario;
use App\Models\Receipt;
use App\Providers\Addons\Facades\JWTAuth;

class InventariosRepository
{   

    public function __construct(private $user_id = null, private $puntoventa_id = null, private $country = null){}

    public function create(int $provincia_id, int $ciudad_id, string $telefono) : Inventario
    {
        $now = date('Y-m-d H:i:s');

        return Inventario::on($this->country)->create([
            'IDUsuario' => $this->user_id,
            'IDPuntoVenta' => $this->puntoventa_id,
            'FechaAlta'    => $now,
            'Nombre'  => 'Principal',
            'IDProvincia' => $provincia_id,
            'IDCiudad' => $ciudad_id,
            'Direccion' => '',
            'Telefono'  => $telefono,
            'FechaUltimoInventarioFisico' => $now,
            'Activo' => 1,
            'PorDefectoReservas' => 1
        ]);
        
    }

    public function getInventoriesByUser(){
        return Inventario::where('IDUsuario', JWTAuth::id())->active()->orderBy('Nombre', 'ASC');
    }

    public function getInventoryByUserAndDefault(int $userId): ?int
    {
        return Inventario::where('IDUsuario', $userId)
            ->defaultReserve()
            ->active()
            ->value('IDInventario');
    }

    public function getInventoryByUser(int $userId, bool $active = false): Inventario
    {
        $query = Inventario::where('IDUsuario', $userId);

        if ($active) {
            $query->active();
        }

        return $query->first();
    }

    public function getInventoryById(int $inventoryId): ?Inventario
    {
        return Inventario::find($inventoryId);
    }

    public function getLastInventoryBilled(){

        $comprobante = Receipt::with('inventory')
            ->where('IDUsuario', JWTAuth::id())
            ->whereNotNull('CAE')
            ->where('CAE', '!=', '')
            ->orderBy('IDComprobante', 'desc')
            ->first();

        return !empty($comprobante) && !empty($comprobante->inventory) ? $comprobante->inventory : null;

    }
}