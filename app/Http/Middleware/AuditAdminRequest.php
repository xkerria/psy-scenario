<?php

namespace App\Http\Middleware;

use App\Actions\Admin\RecordAdminAudit;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditAdminRequest
{
    /**
     * @var array<string, string>
     */
    private const ACTIONS = [
        'dashboard' => 'admin.dashboard.viewed',
        'queue-monitor' => 'admin.horizon.viewed',
        'horizon.index' => 'admin.horizon.viewed',
        'admin.training-sessions.index' => 'admin.training_sessions.viewed',
        'admin.training-sessions.show' => 'admin.training_session.viewed',
        'admin.learners.index' => 'admin.learners.viewed',
        'admin.learners.store' => 'admin.learner.created',
        'admin.learners.invite' => 'admin.learner.invitation_sent',
        'admin.learners.verify-email' => 'admin.learner.email_verified',
        'admin.prompt-evaluations.index' => 'admin.prompt_evaluations.viewed',
        'admin.prompt-evaluations.show' => 'admin.prompt_evaluation.viewed',
        'admin.prompt-templates.index' => 'admin.prompt_templates.viewed',
        'admin.prompt-templates.edit' => 'admin.prompt_template.viewed',
        'admin.prompt-templates.update' => 'admin.prompt_template.version_created',
        'admin.prompt-templates.evaluations.store' => 'admin.prompt_template.evaluation_started',
        'admin.prompt-templates.activate' => 'admin.prompt_template.activated',
        'admin.prompt-templates.archive' => 'admin.prompt_template.archived',
        'admin.prompt-templates.restore' => 'admin.prompt_template.restored',
        'admin.prompt-templates.destroy' => 'admin.prompt_template.deleted',
        'admin.safety-keywords.index' => 'admin.safety_keywords.viewed',
        'admin.safety-keywords.create' => 'admin.safety_keyword.create_viewed',
        'admin.safety-keywords.store' => 'admin.safety_keyword.created',
        'admin.safety-keywords.edit' => 'admin.safety_keyword.viewed',
        'admin.safety-keywords.update' => 'admin.safety_keyword.updated',
        'admin.safety-keywords.destroy' => 'admin.safety_keyword.deleted',
        'admin.safety-keywords.regenerate' => 'admin.safety_keywords.regeneration_started',
        'admin.emergency-contacts.index' => 'admin.emergency_contacts.viewed',
        'admin.emergency-contacts.create' => 'admin.emergency_contact.create_viewed',
        'admin.emergency-contacts.store' => 'admin.emergency_contact.created',
        'admin.emergency-contacts.edit' => 'admin.emergency_contact.viewed',
        'admin.emergency-contacts.update' => 'admin.emergency_contact.updated',
        'admin.emergency-contacts.destroy' => 'admin.emergency_contact.deleted',
        'admin.safety-reviews.index' => 'admin.safety_reviews.viewed',
        'admin.safety-reviews.show' => 'admin.safety_review.viewed',
        'admin.safety-reviews.start-review' => 'admin.safety_review.started',
        'admin.safety-reviews.update-notes' => 'admin.safety_review.notes_updated',
        'admin.safety-reviews.resolve' => 'admin.safety_review.resolved',
        'admin.safety-reviews.escalate' => 'admin.safety_review.escalated',
        'admin.safety-reviews.approve-appeal' => 'admin.safety_review.appeal_approved',
        'admin.safety-reviews.deny-appeal' => 'admin.safety_review.appeal_denied',
        'llm-providers.index' => 'admin.llm_providers.viewed',
        'llm-providers.store' => 'admin.llm_provider.created',
        'llm-providers.update' => 'admin.llm_provider.updated',
        'llm-providers.default' => 'admin.llm_provider.default_changed',
        'llm-providers.test-connection' => 'admin.llm_provider.connection_tested',
        'training-settings.edit' => 'admin.training_settings.viewed',
        'training-settings.update' => 'admin.training_settings.updated',
        'admin.usage-controls.edit' => 'admin.usage_controls.viewed',
        'admin.usage-controls.update' => 'admin.usage_controls.updated',
        'admin.usage-controls.mode' => 'admin.llm_mode.updated',
        'admin.llm-usage.index' => 'admin.llm_usage.viewed',
    ];

    public function __construct(
        private readonly RecordAdminAudit $recordAdminAudit,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();
        $action = is_string($routeName) ? self::ACTIONS[$routeName] ?? null : null;
        $subject = $this->routeSubject($request);
        $metadata = $this->metadata($request, $routeName);

        $response = $next($request);

        if (
            $action !== null
            && $this->wasSuccessful($response)
            && ! $request->session()->has('errors')
            && $request->user() instanceof User
        ) {
            ($this->recordAdminAudit)(
                actor: $request->user(),
                action: $action,
                subject: $subject,
                metadata: [
                    ...$metadata,
                    'response_status' => $response->getStatusCode(),
                ],
                request: $request,
            );
        }

        return $response;
    }

    private function routeSubject(Request $request): ?Model
    {
        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function metadata(Request $request, ?string $routeName): array
    {
        if ($routeName === 'llm-providers.store' || $routeName === 'llm-providers.update') {
            return [
                'api_key_changed' => $request->filled('api_key'),
            ];
        }

        return [];
    }

    private function wasSuccessful(Response $response): bool
    {
        return $response->getStatusCode() < 400
            || (
                $response->getStatusCode() === Response::HTTP_CONFLICT
                && $response->headers->has('X-Inertia-Location')
            );
    }
}
