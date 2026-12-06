<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates an exception status change. */
class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('exception'));
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in(ShipmentException::STATUSES)]];
    }
}
