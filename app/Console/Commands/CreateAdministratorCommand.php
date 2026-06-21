<?php

namespace App\Console\Commands;

use App\Actions\Admin\RecordAdminAudit;
use App\Actions\Fortify\CreateNewUser;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Signature('user:create-admin {email : 管理员邮箱} {--name= : 管理员姓名}')]
#[Description('创建一个已验证的管理员账号')]
class CreateAdministratorCommand extends Command
{
    public function handle(
        CreateNewUser $createNewUser,
        RecordAdminAudit $recordAdminAudit,
    ): int {
        $email = mb_strtolower(trim($this->argument('email')));
        $nameOption = $this->option('name');
        $name = is_string($nameOption) && $nameOption !== ''
            ? trim($nameOption)
            : (string) $this->ask('管理员姓名');
        $password = $this->secret('管理员密码');
        $passwordConfirmation = $this->secret('确认管理员密码');

        try {
            $user = DB::transaction(function () use (
                $createNewUser,
                $email,
                $name,
                $password,
                $passwordConfirmation,
                $recordAdminAudit,
            ) {
                $user = $createNewUser->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => (string) $password,
                    'password_confirmation' => (string) $passwordConfirmation,
                ]);

                $user->forceFill([
                    'email_verified_at' => now(),
                    'is_admin' => true,
                ])->save();

                $recordAdminAudit(
                    actor: null,
                    action: 'admin.user.created',
                    subject: $user,
                    metadata: ['source' => 'console'],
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
