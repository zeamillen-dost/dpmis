<?php

namespace App\Http\Requests\Equipment;

use Illuminate\Foundation\Http\FormRequest;

class SubmitLEPRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'submission_id' => ['required', 'integer'],
            'lib_id'        => ['required', 'integer'],
            'impl_agency'   => ['required', 'integer'],
            'year'          => ['nullable', 'integer'], // cyear update like Joomla
            'remarks'       => ['nullable', 'string'],
        ];
    }
}
