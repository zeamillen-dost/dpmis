<?php

namespace App\Http\Requests\Equipment;

use Illuminate\Foundation\Http\FormRequest;

class UploadSupplementaryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'submission_id'      => ['required', 'integer'],
            'supplementary_id'   => ['required', 'integer'],
            'lib_id'             => ['required', 'integer'],
            'implementing_agency'=> ['required', 'integer'],
            'file_upload'        => ['required', 'file', 'max:20480'], // 20MB
        ];
    }
}
