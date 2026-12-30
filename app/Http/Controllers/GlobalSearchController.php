<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request, GlobalSearch $search): JsonResponse
    {
        abort_if($request->user()->customer_id, 403);
        $text = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';

        return response()->json(['success' => true, 'data' => $search->find($request->user(), $text)]);
    }
}
