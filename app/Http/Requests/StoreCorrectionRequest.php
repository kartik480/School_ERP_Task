<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('requestCorrection', $this->route('attendanceEntry'));
    }

    public function rules(): array
    {
        return [
            'proposed_status' => ['required', Rule::enum(AttendanceStatus::class)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $entry = $this->route('attendanceEntry');

            if ($reason = $entry->correctionBlockedReason()) {
                $validator->errors()->add('proposed_status', $reason);
            } elseif ($this->input('proposed_status') === $entry->status->value) {
                $validator->errors()->add('proposed_status', 'Pick a status different from the current one.');
            }
        }];
    }
}
