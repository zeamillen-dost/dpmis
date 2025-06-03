<?php

namespace App\Http\Controllers;

use App\Models\UserEducations;
use Illuminate\Http\Request;

class EducationController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'level' => 'required|string|max:255',
            'school' => 'required|string|max:255',
            'degree' => 'required|string|max:255',
            'year_graduated' => 'required|string|max:255',
            'awards' => 'nullable|string|max:255',
        ]);

        $data['user_id'] = auth()->id();

        $education = UserEducations::create($data);

        return response()->json($education);
    }

    public function update(Request $request, $id)
    {
        $education = UserEducations::findOrFail($id);

        $data = $request->validate([
            'level' => 'required|string|max:255',
            'school' => 'required|string|max:255',
            'degree' => 'required|string|max:255',
            'year_graduated' => 'required|numeric|digits:4',
            'awards' => 'nullable|string|max:255',
        ]);

        $education->update($data);

        return response()->json(['message' => 'Updated']);
    }


    public function destroy($id)
    {
        $education = UserEducations::findOrFail($id);
        $education->delete();

        return response()->json(['message' => 'Deleted']);
    }

}
