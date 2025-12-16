<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Jenssegers\Mongodb\Eloquent\Model;
use Carbon\Carbon;

class DashboardConfiguration extends Model
{
    use HasFactory;
    
    protected $connection = 'dashboard';
    protected $collection = 'users';
    protected $guarded = [];
    public $timestamps = true;
    
    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'userId' => 'integer',
        'parentId' => 'integer',
        'planId' => 'integer',
        'canSaveConfiguration' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
    
    /**
     * Set the collection name based on country
     *
     * @param string $country
     * @return \Jenssegers\Mongodb\Eloquent\Builder
     */
    public static function forCountry(string $country)
    {
        $instance = new static();
        $collectionName = 'users-' . strtolower($country);
        $instance->collection = $collectionName;
        
        // Retornar un nuevo query builder con la colección establecida
        return $instance->newQuery();
    }
    
    /**
     * Set the collection name
     *
     * @param string $collection
     * @return void
     */
    public function setCollection($collection)
    {
        $this->collection = $collection;
    }
    
    /**
     * Get the table name for the model.
     *
     * @return string
     */
    public function getTable()
    {
        // Si collection está establecido, usarlo; de lo contrario usar el default
        if (isset($this->collection) && $this->collection !== 'users') {
            return $this->collection;
        }
        return $this->collection ?? strtolower(class_basename(static::class));
    }
    
    /**
     * Set the table name dynamically
     *
     * @param string $collection
     * @return $this
     */
    public function setTable($collection)
    {
        $this->collection = $collection;
        return $this;
    }
    
    /**
     * Get the collection name
     *
     * @return string
     */
    public function getCollectionName()
    {
        return $this->collection;
    }
}

