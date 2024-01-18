<?php

namespace App\Http\Resources\Entities;

use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Http\Resources\Json\ResourceCollection;
use App\Http\Resources\CustomPaginatedResourceResponse;
use Illuminate\Http\Resources\Json\PaginatedResourceResponse;

class EntityCollection extends ResourceCollection
{

    /**
     * Customize the pagination information for the resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array $paginated
     * @param  array $default
     * @return array
     */
    public function paginationInformation($request, $paginated, $default)
    {
        if($request?->net){
            $default['aditionalValues'] = null;
            $default['pages'] = $default["meta"]["last_page"];
            $default['pagesNumber'] = $default["meta"]["current_page"] - 1;
            $default['currentPage'] = $default["meta"]["current_page"] - 1;
            $default['totalCount'] = $default["meta"]["total"];
            $default['resultCount'] = $default["meta"]["to"];
                    
            unset($default["meta"]);
            unset($default["links"]);
        }
        return $default;
}

    /**
     * Transform the resource collection into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request){
        return EntityResource::collection($this->collection);
    }

    public function toResponse($request)
    {
        if($this->resource instanceof AbstractPaginator && $request?->net)
            return (new CustomPaginatedResourceResponse($this))->toResponse($request);
        if($this->resource instanceof AbstractPaginator)
            return (new PaginatedResourceResponse($this))->toResponse($request);
        
        return parent::toResponse($request);
    }
}
