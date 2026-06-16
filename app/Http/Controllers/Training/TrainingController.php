<?php

namespace App\Http\Controllers\Training;

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Http\Controllers\Controller;
use App\Support\Training\DormitoryTrainingContent;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function index(EnsureDefaultTrainingCatalog $ensureDefaultTrainingCatalog): Response
    {
        $topic = $ensureDefaultTrainingCatalog();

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
            ])->values(),
            'concerns' => DormitoryTrainingContent::concerns(),
            'goals' => DormitoryTrainingContent::goals(),
        ]);
    }
}
