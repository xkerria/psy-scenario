<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTrainingSettingRequest;
use App\Models\TrainingSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSettingController extends Controller
{
    public function edit(): Response
    {
        $setting = TrainingSetting::current();

        return Inertia::render('training-settings/Edit', [
            'setting' => [
                'max_rounds' => $setting->max_rounds,
                'min_rounds' => (int) config('training.min_rounds'),
                'max_allowed_rounds' => (int) config('training.max_rounds'),
            ],
        ]);
    }

    public function update(UpdateTrainingSettingRequest $request): RedirectResponse
    {
        TrainingSetting::current()->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => '训练设置已更新。']);

        return to_route('training-settings.edit');
    }
}
