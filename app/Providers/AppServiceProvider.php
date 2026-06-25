<?php

namespace App\Providers;

use App\Contracts\EmergencyContactProvider;
use App\Contracts\TrainingFeedbackGenerator;
use App\Models\LlmProvider;
use App\Models\TrainingSetting;
use App\Models\User;
use App\Services\EmergencyContact\ChinaEmergencyContactProvider;
use App\Services\Prompt\GoalsEvaluator;
use App\Services\Prompt\PromptTypeEvaluatorRegistry;
use App\Services\Prompt\ReportEvaluator;
use App\Services\Prompt\RoundEvaluator;
use App\Services\Prompt\SafetyEvaluator;
use App\Services\Prompt\SafetySeedEvaluator;
use App\Services\Training\LlmTrainingFeedbackGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Evaluators are self-describing through PromptTypeEvaluator::type().
     *
     * @var list<class-string>
     */
    private const EVALUATORS = [
        GoalsEvaluator::class,
        RoundEvaluator::class,
        ReportEvaluator::class,
        SafetyEvaluator::class,
        SafetySeedEvaluator::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TrainingFeedbackGenerator::class, LlmTrainingFeedbackGenerator::class);
        $this->app->bind(EmergencyContactProvider::class, ChinaEmergencyContactProvider::class);

        $this->app->tag(self::EVALUATORS, 'prompt-type-evaluators');
        $this->app->singleton(PromptTypeEvaluatorRegistry::class, function (Application $app): PromptTypeEvaluatorRegistry {
            return new PromptTypeEvaluatorRegistry($app->tagged('prompt-type-evaluators'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureLlmProviderRateLimit();
        $this->configureTrainingRateLimits();
        $this->ensureProductionRegistrationSafeguards();
    }

    private function configureAuthorization(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->isAdministrator());
        Gate::define('review-training-content', fn (User $user): bool => $user->canReviewTrainingContent());
    }

    private function configureLlmProviderRateLimit(): void
    {
        RateLimiter::for('llm-provider', function (): Limit {
            if (TrainingSetting::current()->llm_mode !== TrainingSetting::LLM_MODE_LIVE) {
                return Limit::none();
            }

            $provider = LlmProvider::query()
                ->where('is_default', true)
                ->where('is_enabled', true)
                ->first();

            if ($provider === null || $provider->requests_per_minute <= 0) {
                return Limit::none();
            }

            return Limit::perMinute($provider->requests_per_minute)
                ->by("llm-provider:{$provider->id}");
        });
    }

    private function ensureProductionRegistrationSafeguards(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        if (! config('registration.captcha.enabled')) {
            throw new RuntimeException('Public registration requires local captcha in production.');
        }

        if ((int) config('training.daily_session_limit') <= 0) {
            throw new RuntimeException('Public registration requires a positive daily training session limit.');
        }

        if ((int) config('llm.monthly_token_budget') <= 0) {
            throw new RuntimeException('Public registration requires a positive monthly LLM token budget.');
        }
    }

    private function configureTrainingRateLimits(): void
    {
        RateLimiter::for('training-session-create', function ($request): array {
            $userId = $request->user()?->id ?? 'guest';
            $ip = $request->ip();

            return [
                Limit::perMinute(3)->by("training-create:user-ip:{$userId}|{$ip}"),
                Limit::perHour(10)->by("training-create:user:{$userId}"),
                Limit::perMinute(20)->by("training-create:ip:{$ip}"),
            ];
        });

        RateLimiter::for('training-round-submit', function ($request): array {
            $userId = $request->user()?->id ?? 'guest';
            $ip = $request->ip();

            return [
                Limit::perMinute(6)->by("training-round:user-ip:{$userId}|{$ip}"),
                Limit::perMinute(30)->by("training-round:ip:{$ip}"),
            ];
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
