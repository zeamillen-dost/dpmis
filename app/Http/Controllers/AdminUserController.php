<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;



class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%")
                ->orWhere('username', 'like', "%$search%");
            });
        }

        // Filter by status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Sort
        $sortBy = $request->input('sortBy', 'id');
        $sortDesc = $request->input('sortDesc', 'false') === 'true';
        $query->orderBy($sortBy, $sortDesc ? 'desc' : 'asc');

        $perPage = $request->input('perPage', 10);

        if ($perPage == 100000) {
            return response()->json($query->get()); // return all users
        }

        return response()->json(
            $query->paginate($perPage)
        );
    }
}
