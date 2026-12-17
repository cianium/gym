<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\Auth\AdminAccess;
use App\Services\Training\ExerciseCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class ExerciseCatalogController
{
    private function filters(Request $request, ExerciseCatalog $catalog): array
    {
        $facets = $catalog->facets();
        return Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', Rule::in($facets['category'])],
            'equipment' => ['nullable', 'string', Rule::in($facets['equipment'])],
            'level' => ['nullable', 'string', Rule::in($facets['level'])],
            'muscle' => ['nullable', 'string', Rule::in($facets['muscle'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ])->validate();
    }

    public function index(Request $request, ExerciseCatalog $catalog): JsonResponse
    {
        return response()->json($catalog->search($this->filters($request, $catalog)));
    }

    public function page(Request $request, ExerciseCatalog $catalog): Response
    {
        if (! AdminAccess::permitted($request->user(), $request)) {
            return redirect('/admin');
        }
        try {
            $filters = $this->filters($request, $catalog);
        } catch (ValidationException $e) {
            return redirect()->route('coach.exercises')->withErrors($e->errors());
        }
        return response()->view('coach-exercises', [
            'filters' => $filters,
            'catalog' => $catalog->search($filters),
        ])->header('Cache-Control', 'private, no-store');
    }
}
