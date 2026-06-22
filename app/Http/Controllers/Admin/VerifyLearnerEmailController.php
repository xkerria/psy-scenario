<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyLearnerEmailRequest;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;

class VerifyLearnerEmailController extends Controller
{
    public function __invoke(VerifyLearnerEmailRequest $request, User $learner): RedirectResponse
    {
        abort_if($learner->isAdministrator(), 404);

        if ($learner->markEmailAsVerified()) {
            event(new Verified($learner));
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => '学员邮箱已由管理员标记为验证完成。',
        ]);
    }
}
