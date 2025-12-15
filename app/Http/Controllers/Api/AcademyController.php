<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AcademyController extends Controller
{
    private $courses = [
        ['id' => 1, 'title' => 'Introduction to Vue.js', 'instructor' => 'John Doe', 'duration' => '4 weeks', 'level' => 'beginner'],
        ['id' => 2, 'title' => 'Advanced Laravel', 'instructor' => 'Jane Doe', 'duration' => '6 weeks', 'level' => 'advanced'],
        ['id' => 3, 'title' => 'React Basics', 'instructor' => 'Bob Smith', 'duration' => '4 weeks', 'level' => 'beginner'],
    ];

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->courses], 200);
    }

    public function show($id): JsonResponse
    {
        $course = collect($this->courses)->firstWhere('id', $id);
        return response()->json(['data' => $course], 200);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['data' => null], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return response()->json(['data' => null], 200);
    }

    public function destroy($id): JsonResponse
    {
        return response()->json(null, 204);
    }
}
