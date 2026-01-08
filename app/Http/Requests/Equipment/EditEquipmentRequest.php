<?php

namespace App\Http\Requests\Equipment;

use Illuminate\Foundation\Http\FormRequest;

class EditEquipmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'lib_item_id'          => ['required', 'integer'],
            'location_equipment'   => ['required', 'integer'],
            'aep_quantity'         => ['nullable', 'numeric'],
            'aep_description'      => ['nullable', 'string'],
            'aa_unitcost'          => ['nullable', 'numeric'],
            'aa_totalcost'         => ['nullable', 'numeric'],
            'serial_number'        => ['nullable', 'string'],
            'date_acquired'        => ['nullable', 'date'],
            'inv_controlno'        => ['nullable', 'string'],
            'item_condition'       => ['nullable', 'string'],
            'equipment_status'     => ['nullable', 'integer'], // keep if you need status updates per item
            'equipment_remarks'    => ['nullable', 'string'],
        ];
    }
}
