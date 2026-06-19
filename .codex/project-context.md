# PsyScenario Project Context

Last updated: 2026-06-19
Latest reviewed commit: `4137f5e feat: 增加后台训练会话管理与异步 AI 反馈`

## Project Goal

This is a Laravel 13 + Inertia Vue 3 application for AI-assisted psychological skill training.

The current product direction is a usable communication training MVP with anonymous learner workflows, configurable real LLM providers, asynchronous feedback generation, and authenticated operational views.

## Current Handoff Snapshot

The latest conversation completed and committed the first operational AI training workflow:

- LLM providers are configurable from the backend, including common presets and custom OpenAI-compatible providers.
- Anonymous training submissions now dispatch real AI feedback generation through the queue.
- The learner result page polls during processing and handles ready, failed, completed, and safety hold states.
- Authenticated, verified users can browse and inspect training sessions from the backend.
- The dashboard now uses real session and provider data instead of placeholder content.
- The feature commit is `4137f5e`.

The working tree was clean immediately after that feature commit. Always verify this again at the start of the next conversation.

## Technical Stack

- PHP 8.5
- Laravel 13
- Inertia Laravel v3
- Vue 3
- Tailwind CSS v4
- Laravel Fortify
- Laravel Wayfinder
- Pest 4
- Laravel Sail / MySQL for local app runtime
- SQLite in-memory for tests

Use Laravel Boost documentation search before Laravel ecosystem code changes, as required by `AGENTS.md`.

## Durable Project Decisions

- Do not use default auto-increment primary keys for application data. Use Laravel native ULIDs.
- `User` and business models should use `HasUlids`.
- Anonymous training pages are front-facing application pages. They must not be rendered inside the backend `AppLayout`.
- Backend/admin pages include `dashboard`, `settings/*`, `llm-providers`, and `admin/training-sessions/*`.
- Route calls from Vue should use Wayfinder imports from `@/actions` or `@/routes`, not hardcoded URLs.
- LLM integration should be provider-configurable. Avoid hardcoding the product to one vendor such as DeepSeek.
- LLM API keys must not be displayed in full and must be encrypted at rest.
- Training feedback generation is asynchronous and requires an active queue worker outside the test environment.
- LLM diagnostics must remain privacy-safe and must not store prompts, learner text, API keys, or raw model responses.
- Backend routes currently mean authenticated and email-verified access; no role or permission system exists yet.

## Completed Modules

### ULID Foundation

- `users.id` uses ULID.
- Related session user IDs use `foreignUlid`.
- `app/Models/User.php` uses `HasUlids`.
- Profile validation accepts string ULID user IDs.

### Anonymous Training MVP

Routes:

- `GET /training`
- `POST /training/sessions`
- `GET /training/sessions/{trainingSession}`
- `PATCH /training/sessions/{trainingSession}`

Key backend files:

- `app/Models/TrainingTopic.php`
- `app/Models/TrainingScenario.php`
- `app/Models/TrainingSession.php`
- `app/Actions/Training/EnsureDefaultTrainingCatalog.php`
- `app/Services/Training/FakeTrainingFeedbackGenerator.php`
- `app/Services/Training/TrainingSafetyClassifier.php`
- `app/Services/Training/TrainingReportBuilder.php`
- `app/Contracts/TrainingFeedbackGenerator.php`

Key frontend files:

- `resources/js/pages/training/Index.vue`
- `resources/js/pages/training/Show.vue`
- `resources/js/pages/Welcome.vue`

Behavior:

- Anonymous users can select a scenario, concern, goal, and original response.
- Normal sessions dispatch real LLM feedback generation to the configured queue.
- The result page polls while feedback is processing and presents explicit processing, ready, failed, and safety hold states.
- Users can rewrite their response and receive a training report.
- High-risk content is diverted to a safety hold state.

### Frontend Layout Split

`resources/js/app.ts` sets:

- `Welcome` and `training/*` pages: no backend layout.
- `auth/*`: auth layout.
- `settings/*`: backend app layout plus settings layout.
- Other pages: backend app layout.

This prevents anonymous training pages from appearing inside the management UI.

### Backend LLM Provider Configuration

Route:

- `GET /llm-providers`
- `POST /llm-providers`
- `PATCH /llm-providers/{llmProvider}`
- `PATCH /llm-providers/{llmProvider}/default`

Key files:

- `app/Models/LlmProvider.php`
- `app/Actions/Llm/EnsureDefaultLlmProviders.php`
- `app/Http/Controllers/LlmProviderController.php`
- `app/Http/Controllers/DefaultLlmProviderController.php`
- `app/Http/Requests/LlmProvider/UpdateLlmProviderRequest.php`
- `app/Http/Requests/LlmProvider/StoreLlmProviderRequest.php`
- `resources/js/pages/llm-providers/Index.vue`
- `database/migrations/2026_06_16_080620_create_llm_providers_table.php`
- `database/migrations/2026_06_16_101923_add_configuration_fields_to_llm_providers_table.php`

Supported provider records:

- OpenAI
- Claude / Anthropic
- Gemini / Google
- Qwen / 通义千问
- DeepSeek
- Doubao / 豆包

Behavior:

- API key uses Laravel `encrypted` cast.
- API key is never sent to the frontend in full.
- The page displays only whether the key is configured and a short suffix preview.
- Saving with a blank API key keeps the existing credential.
- Setting a default provider also enables it and clears other defaults.
- Providers have editable comma-separated supported model lists and one selected active model.
- Custom OpenAI-compatible providers can be created.

### Real LLM Training Feedback

Key files:

- `app/Contracts/LlmClient.php`
- `app/Data/Llm/LlmChatRequest.php`
- `app/Data/Llm/LlmChatResponse.php`
- `app/Data/Training/TrainingFeedbackResult.php`
- `app/Services/Llm/OpenAiCompatibleClient.php`
- `app/Services/Llm/AnthropicClient.php`
- `app/Services/Llm/LlmClientManager.php`
- `app/Services/Training/LlmTrainingFeedbackGenerator.php`
- `app/Services/Training/TrainingFeedbackPromptBuilder.php`
- `app/Models/LlmCall.php`
- `database/migrations/2026_06_19_094943_create_llm_calls_table.php`

Behavior:

- OpenAI, Gemini, Qwen, DeepSeek, Doubao, and custom providers use the OpenAI-compatible Chat Completions protocol.
- Anthropic uses the Messages API with its required headers and response shape.
- The active enabled default provider generates structured Chinese communication feedback.
- Responses are schema-validated before being shown or recorded as successful.
- Missing configuration, request errors, and invalid output automatically fall back to the local rule generator.
- LLM call logs store provider, model, status, latency, token counts, and error type only. Prompts, learner text, API keys, and model output are not logged.
- Runtime controls are available through `LLM_CONNECT_TIMEOUT`, `LLM_TIMEOUT`, and `LLM_MAX_TOKENS`.
- Prompt version is `dorm-feedback-v2`.

### Asynchronous Feedback Generation

Key files:

- `app/Jobs/GenerateTrainingFeedback.php`
- `database/migrations/2026_06_19_101627_add_feedback_processing_fields_to_training_sessions_table.php`
- `resources/js/pages/training/Show.vue`

Behavior:

- Normal training submissions are created with `processing` status and dispatch `GenerateTrainingFeedback` after the database transaction commits.
- The unique queued job records processing start and completion timestamps, retries transient failures, and stores a user-safe failure message after exhausting attempts.
- Feedback statuses are `processing`, `feedback_ready`, `feedback_failed`, `safety_hold`, and `completed`.
- The anonymous result page polls only while a session is processing and stops automatically after reaching a terminal state.
- Rewritten responses can only be submitted after feedback reaches `feedback_ready`.

### Backend Training Session Management

Routes:

- `GET /admin/training-sessions`
- `GET /admin/training-sessions/{trainingSession}`

Key files:

- `app/Http/Controllers/Admin/TrainingSessionController.php`
- `app/Http/Requests/Admin/IndexTrainingSessionRequest.php`
- `resources/js/pages/admin/training-sessions/Index.vue`
- `resources/js/pages/admin/training-sessions/Show.vue`

Behavior:

- Authenticated, verified backend users can browse paginated training sessions.
- The list supports status, scenario, and session ID prefix filters and displays aggregate status counts.
- The detail page shows inputs, generated feedback, rewritten report, processing metadata, and privacy-safe LLM call diagnostics.
- The backend dashboard now displays live session statistics, the active LLM provider, and recent sessions.
- The current route boundary is management-oriented but is not role-based authorization.

### Expanded Training Catalog

- Dormitory training catalog version is now 2.
- Seven scenarios cover noise, cleaning, personal belongings, lights and temperature, visitors and privacy, shared expenses, and video calls.
- Seven psychological concerns and seven communication goals are available.
- Each scenario provides a contextual response starter in the frontend.

## Tests

Important test files:

- `tests/Feature/TrainingFlowTest.php`
- `tests/Unit/FakeTrainingFeedbackGeneratorTest.php`
- `tests/Feature/LlmProviderSettingsTest.php`
- `tests/Feature/LlmTrainingFeedbackTest.php`
- `tests/Feature/GenerateTrainingFeedbackJobTest.php`
- `tests/Feature/AdminTrainingSessionTest.php`
- `tests/Feature/DashboardTest.php`
- Existing auth/settings tests remain relevant.

Typical verification commands:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact
npm run format:check
npm run lint:check
npm run types:check
composer run types:check
npm run build
```

Known build note:

- `npm run build` may emit Rolldown `INVALID_ANNOTATION` warnings from `node_modules/reka-ui/node_modules/@vueuse/core/dist/index.js`. The build still succeeds; this is dependency output, not project code.
- Do not run `npm run build` concurrently with tests that render Inertia pages. The Vite manifest can be replaced while tests are reading it, causing a transient missing font asset error.

Latest verification for commit `4137f5e`:

- Pest: 55 passed, 4 skipped, 259 assertions.
- Laravel Pint passed.
- PHPStan passed with zero errors.
- Prettier check passed.
- ESLint passed.
- Vue TypeScript check passed.
- Production frontend build passed with the known dependency annotation warnings.
- `GET /training` returned HTTP 200.
- `GET /admin/training-sessions` redirected unauthenticated requests to `/login`.
- Browser screenshot verification was not completed because the in-app browser instance was unavailable.

## Local Runtime Notes

The `.env` is configured for Sail-style MySQL host names:

- `DB_HOST=mysql`
- `DB_DATABASE=laravel`
- `DB_USERNAME=sail`
- `DB_PASSWORD=password`

When using Sail, prefer:

```bash
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan migrate:fresh
```

When running artisan directly from the host while Sail containers expose MySQL locally, use:

```bash
DB_HOST=127.0.0.1 php artisan migrate
```

Do not blindly change `.env` to `127.0.0.1` if the Laravel app is running inside Sail, because the container should use `DB_HOST=mysql`.

Queue runtime:

- `composer run dev` starts `php artisan queue:listen` together with the app server, logs, and Vite.
- `sail up` starts the application containers but does not start a queue worker by itself.
- For standalone Sail development, run `./vendor/bin/sail artisan queue:work --sleep=1 --tries=2 --timeout=45`.
- Production must supervise a persistent queue worker and restart it during deployments.

Wayfinder generation:

- After backend route changes used by Vue, run `php artisan wayfinder:generate --with-form --no-interaction`.
- If direct host execution cannot resolve the Sail MySQL hostname, route generation can use an isolated SQLite connection:

```bash
DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction
```

## Recommended Next Work

- Add an authenticated provider connection test button with a short diagnostic response.
- Add an admin-only LLM call metrics page based on `llm_calls`.
- Add role or permission based authorization before treating backend session data as administrator-only.
- Add retry or regeneration controls for sessions that reach `feedback_failed`.
- Add queue monitoring and failed-job operational tooling for deployment.
- Add prompt evaluation fixtures reviewed by psychology or student-affairs domain experts.
- Add data retention cleanup for expired training sessions and their cascaded LLM call logs.

## New Conversation Checklist

When a new Codex conversation starts, ask it to do this before editing:

```bash
git status --short
git log --oneline -5
php artisan route:list --except-vendor
```

Then ask it to read:

- `AGENTS.md`
- `.codex/project-context.md`

For feature work, the new conversation should inspect the actual related files instead of relying only on this summary.

## How To Keep This File Current

After each meaningful commit:

1. Update `Latest reviewed commit`.
2. Add or adjust completed modules, routes, key files, and durable decisions.
3. Move obsolete next steps out of `Recommended Next Work`.
4. Keep transient local state out of this file. Use git and artisan commands to discover live state.
5. Commit this file with the feature when the context changed, or make a small follow-up docs commit.
