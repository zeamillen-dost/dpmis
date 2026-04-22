<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProjectManagerController extends Controller
{
    // PROJECT MANAGER
    public function store(Request $request) {}
    public function show($id) {}
    public function update(Request $request, $id) {}

    // EDUCATION
    public function storeEducation(Request $request) {}
    public function showEducation($id) {}
    public function updateEducation(Request $request, $id) {}
    public function destroyEducation($id) {}

    // ASSIGNMENT
    public function assignProjectManager(Request $request, $project_id) {}
    public function showAssignment($project_id) {}
}