<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GetLessonDetailsRequest;
use App\Services\LessonService;

class LessonController extends Controller
{
    public function __construct(
        protected LessonService $lessonService
    ) {}

    public function show(GetLessonDetailsRequest $request, string $slug)
    {
        $validated = $request->validated();

        $lang = $validated['translation'];

        return $this->lessonService->getLessonBySlug($slug, $lang);
    }
}
