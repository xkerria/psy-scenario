<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SendLearnerInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InviteLearnerRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class InviteLearnerController extends Controller
{
    public function __invoke(
        InviteLearnerRequest $request,
        User $learner,
        SendLearnerInvitation $sendLearnerInvitation,
    ): RedirectResponse {
        abort_if($learner->isAdministrator(), 404);

        $sendLearnerInvitation($learner);

        return back()->with('toast', [
            'type' => 'success',
            'message' => '密码设置邀请已重新发送。',
        ]);
    }
}
