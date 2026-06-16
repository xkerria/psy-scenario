# PsyScenario Project Context

Last updated: 2026-06-16
Latest reviewed commit: `56b1681 feat: 增加匿名训练与后台 LLM 配置能力`

## Project Goal

This is a Laravel 13 + Inertia Vue 3 application for AI-assisted psychological skill training.

The current product direction is an anonymous communication training MVP with a future path toward configurable LLM providers. During development, the application may use fake AI feedback and does not need to call a real LLM unless explicitly requested.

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
- Backend/admin pages include `dashboard`, `settings/*`, and `llm-providers`.
- Route calls from Vue should use Wayfinder imports from `@/actions` or `@/routes`, not hardcoded URLs.
- LLM integration should be provider-configurable. Avoid hardcoding the product to one vendor such as DeepSeek.
- LLM API keys must not be displayed in full and must be encrypted at rest.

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
- The application currently uses fake structured feedback.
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
- `PATCH /llm-providers/{llmProvider}`
- `PATCH /llm-providers/{llmProvider}/default`

Key files:

- `app/Models/LlmProvider.php`
- `app/Actions/Llm/EnsureDefaultLlmProviders.php`
- `app/Http/Controllers/LlmProviderController.php`
- `app/Http/Controllers/DefaultLlmProviderController.php`
- `app/Http/Requests/LlmProvider/UpdateLlmProviderRequest.php`
- `resources/js/pages/llm-providers/Index.vue`
- `database/migrations/2026_06_16_080620_create_llm_providers_table.php`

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
- This module manages configuration only. It does not yet call real LLM APIs.

## Tests

Important test files:

- `tests/Feature/TrainingFlowTest.php`
- `tests/Unit/FakeTrainingFeedbackGeneratorTest.php`
- `tests/Feature/LlmProviderSettingsTest.php`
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

## Recommended Next Work

The next major feature should be a real LLM adapter layer:

- Define a provider-neutral LLM client contract.
- Add request/response DTOs for chat-style interactions.
- Implement an OpenAI-compatible adapter first for DeepSeek, Qwen, Doubao, and OpenAI-compatible endpoints.
- Add separate adapters for Claude and Gemini where their APIs differ.
- Let `TrainingFeedbackGenerator` select fake or real generation through configuration.
- Add timeouts, retries, failure fallback, prompt versioning, and call logging.
- Keep fake generation available for local development and tests.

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
