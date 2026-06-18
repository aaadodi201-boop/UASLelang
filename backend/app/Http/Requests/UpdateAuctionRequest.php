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
            'image'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'bid_increment' => 'sometimes|numeric|min:1',
            'start_time'    => 'sometimes|nullable|date',
            'end_time'      => 'sometimes|date|after:now',
        ];
    }
}
