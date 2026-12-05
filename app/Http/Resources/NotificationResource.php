<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'keterangan' => $this->keterangan,
            'type' => $this->type,
            'read' => (bool) ($this->is_read ?? false),
            'url' => $this->url,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
