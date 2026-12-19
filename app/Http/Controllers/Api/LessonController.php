<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetLessonDetailsRequest;
use App\Http\Resources\Api\LessonDetailResource;
use App\Services\LessonService;

class LessonController extends Controller
{
    public function __construct(
        protected LessonService $lessonService
    ) {}

    public function show(GetLessonDetailsRequest $request, string $slug): LessonDetailResource
    {
        $validated = $request->validated();

        $lang = $validated['translation'];

        return $this->lessonService->getLessonBySlug($slug, $lang);
    }
}
