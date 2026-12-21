<?php

namespace App\Http\Resources\Api\V1\Dashboard;

use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray($request): array
    {
        $this->load('users' , 'resources.resource');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => null,//$this->description,
            'deadline' => $this->end_date,
            'status' => $this->status,
            'user_id' => $this->user_id,
            'all_engineers_assigned' => $this->allEngineersAssigned(),
            'users' => $this->users,
            'resources' => $this->whenLoaded('resources'),
            'reject_message' => $this->reject_message,
            'reopen_reason' => $this->reopen_reason,
            'created_at' => $this->created_at,

        ];
    }
}
