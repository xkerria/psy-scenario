<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\FreezeLearner;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLearnerFreezeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class FreezeLearnerController extends Controller
{
    public function __invoke(
        UpdateLearnerFreezeRequest $request,
        User $learner,
        FreezeLearner $freezeLearner,
    ): RedirectResponse {
        abort_if($learner->isAdministrator(), 404);

        $freezeLearner(
            learner: $learner,
            frozen: $request->boolean('frozen'),
            reason: $request->validated('reason'),
            administrator: $request->user(),
            request: $request,
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => $request->boolean('frozen') ? '学员账号已冻结。' : '学员账号已解冻。',
        ]);
    }
}
