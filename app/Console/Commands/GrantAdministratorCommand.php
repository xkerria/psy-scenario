<?php

namespace App\Console\Commands;

use App\Actions\Admin\RecordAdminAudit;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('user:grant-admin {email : 用户邮箱} {--revoke : 撤销管理员权限} {--review-training-content : 同时授予训练内容审查权限}')]
#[Description('授予或撤销用户的管理员权限')]
class GrantAdministratorCommand extends Command
{
    public function handle(RecordAdminAudit $recordAdminAudit): int
    {
        $email = $this->argument('email');

        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null) {
            $this->error("未找到用户：{$email}");

            return self::FAILURE;
        }

        $isAdmin = ! $this->option('revoke');
        $canReviewTrainingContent = $isAdmin && (bool) $this->option('review-training-content');

        DB::transaction(function () use ($canReviewTrainingContent, $isAdmin, $recordAdminAudit, $user): void {
            $user->forceFill([
                'is_admin' => $isAdmin,
                'can_review_training_content' => $canReviewTrainingContent,
            ])->save();

            $recordAdminAudit(
                actor: null,
                action: $isAdmin ? 'admin.user.granted' : 'admin.user.revoked',
                subject: $user,
                metadata: [
                    'source' => 'console',
                    'can_review_training_content' => $canReviewTrainingContent,
                ],
                routeName: 'console:user:grant-admin',
                method: 'CLI',
            );
        });

        $this->info($isAdmin
            ? "已授予 {$user->email} 管理员权限。"
            : "已撤销 {$user->email} 管理员权限。");

        return self::SUCCESS;
    }
}
