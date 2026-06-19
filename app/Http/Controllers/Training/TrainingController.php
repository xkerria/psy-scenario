<?php

namespace App\Http\Controllers\Training;

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Http\Controllers\Controller;
use App\Models\LlmProvider;
use App\Support\Training\DormitoryTrainingContent;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function index(EnsureDefaultTrainingCatalog $ensureDefaultTrainingCatalog): Response
    {
        $topic = $ensureDefaultTrainingCatalog();
        $activeProvider = LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->first();

        return Inertia::render('training/Index', [
            'topic' => [
                'id' => $topic->id,
                'title' => $topic->title,
                'description' => $topic->description,
                'version' => $topic->version,
            ],
            'scenarios' => $topic->scenarios->map(fn ($scenario): array => [
                'id' => $scenario->id,
                'title' => $scenario->title,
                'description' => $scenario->description,
                'situation_prompt' => $scenario->situation_prompt,
                'response_starter' => collect(DormitoryTrainingContent::scenarios())
                    ->firstWhere('slug', $scenario->slug)['response_starter'] ?? '',
            ])->values(),
            'concerns' => DormitoryTrainingContent::concerns(),
            'goals' => DormitoryTrainingContent::goals(),
            'aiProvider' => $activeProvider?->hasApiKey() === true
                ? $activeProvider->name
                : null,
        ]);
    }
}
