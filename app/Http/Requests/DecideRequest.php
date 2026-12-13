<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->route('correctionRequest'));
    }

    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:500']];
    }
}
