<?php

namespace App\Http\Resources;

use App\Providers\Addons\Facades\JWTAuth;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;

class TrainingResource extends JsonResource
{
    private static array $countryTimezones = [
        'CL' => 'America/Santiago',
        'AR' => 'America/Argentina/Buenos_Aires',
        'UY' => 'America/Montevideo',
        'PY' => 'America/Asuncion',
    ];

    private static array $dateFields = ['FechaInicio', 'FechaFin'];

    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $keys = null;
        if($request->query('select')) $keys = $this->queryParams($request->query('select'));

        if($keys){
            $resource = $this->mapWithQueryParams($keys);
            return $resource->toArray();
        }

        $resource = $this->mapResource();

        return $resource;
    }

    private function queryParams($query){
        $keys = explode(",", $query);
        $mapConcept = array_flip($this->map());
        $map = [];
        foreach($keys as $key){
            if(isset($mapConcept[$key])) $map[$mapConcept[$key]] = $mapConcept[$key];
        }

        return $map;
    }

    private function mapWithQueryParams($query){
        $map = $this->map();
        $resource = collect([]);
        foreach($query as $key){
            if($map[$key] ?? null) $resource->put($map[$key], $this->getValue($key));
        }

        return $resource;
    }

    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            $resource->put($map[$key], $this->getValue($key));
        }

        return $resource->toArray();
    }

    /**
     * Safe accessor that works for arrays (mocks) and objects (Eloquent models).
     * Applies timezone conversion for date fields.
     *
     * @param string $key
     * @return mixed
     */
    private function getValue(string $key)
    {
        // first try data_get on the underlying resource (handles arrays and objects)
        $value = data_get($this->resource, $key);

        // if not found, try property access (for nested JsonResource wrapping objects)
        if ($value === null && isset($this->{$key})) {
            $value = $this->{$key};
        }

        // Apply timezone conversion for date fields
        if ($value !== null && in_array($key, self::$dateFields)) {
            $value = $this->convertToTimezone($value);
        }

        return $value;
    }

    /**
     * Convert a date value to the user's country timezone.
     *
     * @param mixed $value
     * @return string
     */
    private function convertToTimezone($value): string
    {
        $country = JWTAuth::country();
        $timezone = self::$countryTimezones[$country] ?? 'UTC';

        return Carbon::parse($value)->setTimezone($timezone)->format('Y-m-d H:i:s');
    }

    private function map()
    {
        $map = require(app_path("Validations/training.php"));
        return array_merge($map['map'], $map['aditional-map'] ?? []);
    }
}
