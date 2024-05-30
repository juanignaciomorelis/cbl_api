<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BulkImportResource extends JsonResource
{
    private string $status;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request): array|\JsonSerializable|\Illuminate\Contracts\Support\Arrayable
    {
        $countImport = isset($this->running) ? '--/--' : $this->countImports($this->log);
        $this->status = isset($this->running) ? 'inProgress' : $this->status;
        $response = ['status' => $this->status, 'countImports' => $countImport];

        return array_merge($response, $this->mapResource());
    }


    /**
     * Maps the resource attributes based on the defined mapping.
     *
     * @return array The mapped resource attributes.
     */
    private function mapResource(): array
    {
        $map = $this->map();
        $resource = [];

        foreach ($map as $key => $value) {
            $resource[$key] = $value === 'date'
                ? $this->created_at->format('d-m-Y H:i:s')
                : $this->{$key};
        }

        return $resource;
    }


    /**
     * Returns the mapping of resource attributes.
     *
     * @return array The mapping of resource attributes.
     */
    private function map(): array
    {
        return [
            'created_at' => 'date',
            'email' => 'email',
            'log' => 'logs',
        ];
    }

    /**
     * Counts the number of successful import logs and total logs.
     *
     * @param array $logs The array of import logs.
     *
     * @return array An array containing the count of successful imports and total logs.
     */
    private function countImports(array $logs): array
    {
        $quantity = count($logs);
        $success = 0;

        foreach ($logs as $log) {
            if (count($log) == 1) {
                $success++;
            }
        }

        $this->status = $success ? 'complete' : 'error';

        return ['success' => $success, 'of' => $quantity];
    }
}
