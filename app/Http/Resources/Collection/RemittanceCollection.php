<?php

namespace App\Http\Resources\Collection;

use App\Http\Resources\CustomPaginatedResourceResponse;
use App\Http\Resources\RemittanceResource;
use Illuminate\Http\Resources\Json\PaginatedResourceResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\AbstractPaginator;

class RemittanceCollection extends ResourceCollection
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
            $default['TotalPage'] = $default["meta"]["last_page"];
            $default['TotalItems'] = $default["meta"]["total"];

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
    public function toArray($request)
    {
        return RemittanceResource::collection($this->collection);
    }

    /**
     * Determines the response for the given request.
     *
     * @param \Illuminate\Http\Request $request The request object
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function toResponse($request)
    {
        if($this->resource instanceof AbstractPaginator && $request?->net) {
            return (new CustomPaginatedResourceResponse($this))->toResponse($request);
        }

        if($this->resource instanceof AbstractPaginator) {
            return (new PaginatedResourceResponse($this))->toResponse($request);
        }

        return parent::toResponse($request);
    }
}
