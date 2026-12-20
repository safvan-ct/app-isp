<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetLmsLessonDetailsRequest;
use App\Http\Resources\Api\LmsLessonDetailResource;
use App\Services\LmsLessonService;

class LmsLessonController extends Controller
{
    public function __construct(
        protected LmsLessonService $lessonService
    ) {}

    public function show(GetLmsLessonDetailsRequest $request, string $slug): LmsLessonDetailResource
    {
        $validated = $request->validated();

        $lang = $validated['translation'];

        return $this->lessonService->getLessonBySlug($slug, $lang);
    }
}
