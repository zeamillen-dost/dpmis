<?php

namespace App\Http\Requests\Equipment;

use Illuminate\Foundation\Http\FormRequest;

class AddEquipmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'submission_id'        => ['required', 'integer'],
            'lib_id'               => ['required', 'integer'],
            'lib_item_id'          => ['required', 'integer'],
            'implementing_agency'  => ['required', 'integer'],
            'location_equipment'   => ['required', 'integer'], // agency_id location
            'aep_quantity'         => ['nullable', 'numeric'],
            'aep_description'      => ['nullable', 'string'],
            'aa_unitcost'          => ['nullable', 'numeric'],
            'aa_totalcost'         => ['nullable', 'numeric'],
            'serial_number'        => ['nullable', 'string'],
            'date_acquired'        => ['nullable', 'date'],
            'inv_controlno'        => ['nullable', 'string'],
            'item_condition'       => ['nullable', 'string'],
        ];
    }
}
