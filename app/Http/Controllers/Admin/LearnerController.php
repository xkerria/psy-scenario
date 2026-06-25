<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\CreateLearner;
use App\Actions\Admin\SendLearnerInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLearnerRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LearnerController extends Controller
{
    public function index(): Response
    {
        $learners = User::query()
            ->where('is_admin', false)
            ->withCount('trainingSessions')
            ->latest()
            ->paginate(20)
            ->through(fn (User $learner): array => [
                'id' => $learner->id,
                'name' => $learner->name,
                'email' => $learner->email,
                'registration_source' => $learner->registration_source,
                'email_verified_at' => $learner->email_verified_at?->toISOString(),
                'invited_at' => $learner->invited_at?->toISOString(),
                'frozen_at' => $learner->frozen_at?->toISOString(),
                'frozen_reason' => $learner->frozen_reason,
                'training_sessions_count' => $learner->training_sessions_count,
                'created_at' => $learner->created_at?->toISOString(),
            ]);

        return Inertia::render('admin/learners/Index', [
            'learners' => $learners,
            'stats' => [
                'total' => User::query()->where('is_admin', false)->count(),
                'verified' => User::query()
                    ->where('is_admin', false)
                    ->whereNotNull('email_verified_at')
                    ->count(),
                'pending' => User::query()
                    ->where('is_admin', false)
                    ->whereNull('email_verified_at')
                    ->count(),
                'active' => User::query()
                    ->where('is_admin', false)
                    ->whereHas('trainingSessions')
                    ->count(),
                'frozen' => User::query()
                    ->where('is_admin', false)
                    ->whereNotNull('frozen_at')
                    ->count(),
            ],
        ]);
    }

    public function store(
        StoreLearnerRequest $request,
        CreateLearner $createLearner,
        SendLearnerInvitation $sendLearnerInvitation,
    ): RedirectResponse {
        $learner = $createLearner([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'mark_verified' => $request->boolean('mark_verified'),
        ], $request->user());

        if ($request->boolean('send_invitation')) {
            $sendLearnerInvitation($learner);
        }

        return to_route('admin.learners.index')->with('toast', [
            'type' => 'success',
            'message' => $request->boolean('send_invitation')
                ? '学员账号已创建，密码设置邀请已发送。'
                : '学员账号已创建，可稍后发送邀请。',
        ]);
    }
}
