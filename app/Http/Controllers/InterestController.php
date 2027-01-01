<?php

namespace App\Http\Controllers;

use App\Http\Requests\InterestRequest;
use App\Utils\Helper;
use Illuminate\Http\JsonResponse;

/**
 * The categories the logged in user has chosen to see. None means all.
 */
class InterestController extends Controller
{
    public function show(): JsonResponse
    {
        return Helper::ApiResponse('', [
            'category_ids' => auth()->user()->interests()->pluck('categories.id'),
        ]);
    }

    public function update(InterestRequest $request): JsonResponse
    {
        auth()->user()->interests()->sync($request->validated('category_ids'));

        return $this->show();
    }
}
