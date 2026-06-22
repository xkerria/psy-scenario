<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeleteTrainingSessionController extends Controller
{
    public function __invoke(Request $request, TrainingSession $trainingSession): RedirectResponse
    {
        Gate::authorize('delete', $trainingSession);

        $trainingSession->delete();

        return to_route('training.sessions.index')->with('toast', [
            'type' => 'success',
            'message' => '训练记录已删除。',
        ]);
    }
}
