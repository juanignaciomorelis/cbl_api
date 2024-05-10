<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BulkImportResource extends JsonResource
{
    private string $status;
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        if(isset($this->running)) {
            $this->status = 'inProgress';
            $countImport = '--/--';
        }
        
        if(!isset($this->running)) $countImport = $this->countImports($this->log);
        $respose = [ 'status' => $this->status, 'countImports' => $countImport];

        $resource = $this->mapResource();

        $respose = array_merge($respose, $resource);
        
        return $respose;
    }


    private function mapResource(){
        $map = $this->map();
        $resource = collect([]);

        foreach($map as $key => $value){
            if ($map[$key] == 'date') $this->{$key} = $this->dateParse($this->created_at);
            $resource->put($map[$key], $this->{$key});
        }

        return $resource->toArray();
    }


    private function map(){
        return [
            'created_at' => 'date',
            'log' => 'logs',
        ];
    }


    private function dateParse($date){
        $date = strtotime($date);
        return date('d-m-Y H:i:s', $date);        
    }


    private function countImports($logs){
        $quantity = count($logs);
        $succes = 0;

        foreach ($logs as $log) {
            if (count($log) == 1) $succes += 1;

            continue;
        }

        if ($succes) $this->status = 'complete';
            else $this->status = 'error';

        return ['succes' => $succes, 'of' => $quantity];
    }
}
