<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerRegistrationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request)
    {
        return [
            'customer_registrations_id' => $this->customer_registrations_id,
            'name'    => $this->name,
            'email'   => $this->email,
            'phone'   => $this->phone,
            'country' => $this->country,
            'cities'  => $this->cities,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
