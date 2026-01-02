<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\RouteService;

class RouteController extends Controller
{
    public function best(Request $request, RouteService $routeService)
    {
        $validated = $request->validate([
            'start_lat' => ['required','numeric','between:35.7,36.2'],
            'start_lng' => ['required','numeric','between:14.1,14.7'],
            'dest_lat'  => ['required','numeric','between:35.7,36.2'],
            'dest_lng'  => ['required','numeric','between:14.1,14.7'],
        ]);

        $result = $routeService->bestRouteAvoidingReports(
            (float)$validated['start_lat'],
            (float)$validated['start_lng'],
            (float)$validated['dest_lat'],
            (float)$validated['dest_lng']
        );

        if (!$result) {
            return response()->json(['message' => 'Routing failed'], 422);
        }

        return response()->json($result);
    }
}
