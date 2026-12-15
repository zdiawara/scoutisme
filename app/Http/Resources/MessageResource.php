<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = collect(parent::toArray($request))->except([])
            ->merge([
                'createdBy' => new UserResource($this->whenLoaded('createdBy')),
                'created_at' => date('Y-m-d H:i:s', strtotime($this->created_at)),
            ]);

        if (
            array_key_exists('deliveries_total', $this->resource->getAttributes())
            && $this->deliveries_total > 0
        ) {
            $data->put('delivery_summary', [
                'total' => (int) $this->deliveries_total,
                'queued' => (int) $this->deliveries_queued,
                'sent' => (int) $this->deliveries_sent,
                'failed' => (int) $this->deliveries_failed,
            ]);
        }

        return $data->all();
    }
}
