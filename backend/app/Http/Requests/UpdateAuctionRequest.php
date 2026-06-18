<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAuctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'         => 'sometimes|string|max:255',
            'description'   => 'sometimes|string',
            'bid_increment' => 'sometimes|numeric|min:1',
            'start_time'    => 'sometimes|nullable|date|after:now',
            'end_time'      => 'sometimes|date|after:now',
        ];
    }
}
