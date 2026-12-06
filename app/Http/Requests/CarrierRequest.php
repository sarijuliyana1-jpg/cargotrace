<?php

namespace App\Http\Requests;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both create and update (the route parameter tells them apart). */
class CarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $carrier = $this->route('carrier');
        return $carrier instanceof Carrier
            ? $this->user()->can('update', $carrier)
            : $this->user()->can('create', Carrier::class);
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('carriers', 'code')->ignore($carrier instanceof Carrier ? $carrier->id : null)],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
