<?php

namespace App\Console\Commands;

use App\Actions\Admin\RecordAdminAudit;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

#[Signature('user:create-admin {email : 管理员邮箱} {--name= : 管理员姓名} {--review-training-content : 同时授予训练内容审查权限}')]
#[Description('创建一个已验证的管理员账号')]
class CreateAdministratorCommand extends Command
{
    public function handle(
        RecordAdminAudit $recordAdminAudit,
    ): int {
        $email = mb_strtolower(trim($this->argument('email')));
        $nameOption = $this->option('name');
        $name = is_string($nameOption) && $nameOption !== ''
            ? trim($nameOption)
            : (string) $this->ask('管理员姓名');
        $password = $this->secret('管理员密码');
        $passwordConfirmation = $this->secret('确认管理员密码');
        $canReviewTrainingContent = (bool) $this->option('review-training-content');

        try {
            $user = DB::transaction(function () use (
                $email,
                $name,
                $password,
                $passwordConfirmation,
                $canReviewTrainingContent,
                $recordAdminAudit,
            ) {
                $validated = Validator::make([
                    'name' => $name,
                    'email' => $email,
                    'password' => (string) $password,
                    'password_confirmation' => (string) $passwordConfirmation,
                ], [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', Rule::unique(User::class)],
                    'password' => ['required', 'string', Password::default(), 'confirmed'],
                ])->validate();

                $user = User::query()->create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                ]);

                $user->forceFill([
                    'email_verified_at' => now(),
                    'is_admin' => true,
                    'can_review_training_content' => $canReviewTrainingContent,
                    'registration_source' => 'administrator',
                ])->save();

                $recordAdminAudit(
                    actor: null,
                    action: 'admin.user.created',
                    subject: $user,
                    metadata: [
                        'source' => 'console',
                        'can_review_training_content' => $canReviewTrainingContent,
                    ],
                    routeName: 'console:user:create-admin',
                    method: 'CLI',
                );

                return $user;
            });
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $this->info("已创建管理员账号：{$user->email}");

        return self::SUCCESS;
    }
}
