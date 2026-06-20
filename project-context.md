# PsyScenario Project Context

Last updated: 2026-06-20
Current branch: `prompt-engineering`
Base commit before this feature: `ed03db5 feat: 增加 LLM 提供商连接测试`

## 本次对话变更摘要

本次对话新增了 Prompt 评估后台管理页面，并将 `.codex/project-context.md` 移至项目根目录 `project-context.md`，以便任何 AI 工具都能直接读取。

### Prompt 评估管理页面

- `GET /admin/prompt-evaluations` — 测试案例列表页，按类别/Prompt 类型筛选，五个统计卡片（总案例、回归案例、通过、失败、错误），分页表格，状态徽章
- `GET /admin/prompt-evaluations/{promptTestCase}` — 案例详情页，元数据网格、输入/期望行为 JSON 展示、运行历史表格（含验证结果详情）
- 侧边栏新增「Prompt 评估」导航项（FlaskConical 图标），位于「训练设置」与「队列监控」之间
- 页面只读，无编辑/删除操作

### 构建环境重要说明

**前端生产构建必须在 Sail 容器内执行：** `sail npm run build`。原因：

1. Wayfinder 插件在构建时运行 `php artisan wayfinder:generate`，原生宿主机的 PHP 无法解析 `.env` 中的 `DB_HOST=mysql`（Sail 容器名），会导致构建永久挂起
2. Sail 容器是 ARM64 Linux，需要 `@rolldown/binding-linux-arm64-gnu` 原生绑定（已添加至 optionalDependencies）
3. 如果需要在宿主机运行 Wayfinder，使用 SQLite：`DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction`

## Project Goal

PsyScenario is a Laravel 13 + Inertia Vue 3 application for AI-assisted psychological communication-skill training.

The current product is a conversational training MVP: anonymous learners select a scenario and psychological concern, AI generates contextual goals, the learner completes bounded multi-round roleplay, and the system produces per-round coaching plus a final report.

## Current Handoff Snapshot

This conversation replaced the previous form-based, single-feedback workflow with a ChatGPT-style multi-round training flow:

- The system first presents scenario options.
- After scenario selection, the learner selects a psychological concern.
- AI generates contextual communication-goal options.
- After goal selection, AI summarizes the scenario, concern, and goal and starts roleplay.
- Every learner message receives a roommate-role response plus separate structured coach feedback.
- Each completed round includes a 0–10 score, five dimension scores, strength, improvement, and next hint.
- The learner may stop voluntarily, or training stops automatically after the session reaches its snapshotted maximum round count.
- Final reports are generated asynchronously from the bounded complete conversation.
- Authenticated backend users can configure the default maximum rounds and inspect complete conversations.

A production-like stuck-processing incident was also diagnosed and fixed:

- A long-lived queue worker retained an older loaded `TrainingSession` class after code changed.
- `GenerateTrainingGoals` referenced a new status constant unavailable in the stale worker.
- Its failure callback hit the same stale constant, so the session never entered a terminal state and the frontend polled indefinitely.
- Processing states now expire and become retryable or interactive.
- Horizon workers must be terminated and restarted after every deployment or code update.

Laravel Horizon was then added as the queue operations layer:

- Queue processing moved from the database driver to Redis.
- Goal, round, and report jobs now use the dedicated `training` queue.
- Each job exposes Horizon tags for its training session or round and operation type.
- The Horizon dashboard provides throughput, runtime, pending-job, and failure visibility.
- Horizon's built-in failed-job tooling provides details, retry, batch retry, and deletion operations.
- The dashboard is available only to authenticated, verified backend users.
- The backend sidebar includes a queue-monitor entry that performs a full-page Inertia redirect to Horizon.
- Sail now starts a dedicated, restartable Horizon container.
- Metrics are snapshotted every five minutes and database failed-job records older than seven days are pruned daily.

Authenticated LLM provider connection testing was then added and stabilized:

- Authenticated, verified backend users can test the last saved API key, Base URL, and active model without resubmitting credentials to the browser.
- The endpoint reuses the existing provider client manager, supports OpenAI-compatible and Anthropic transports, and is rate limited to ten requests per minute.
- Health checks use a fixed, non-sensitive prompt and a 128-token output budget so reasoning models such as DeepSeek can still return visible final content.
- Success responses show provider, model, and duration. Failures return only a localized safe message and sanitized error classification.
- Connection tests do not create normal `llm_calls` diagnostic rows and never log API keys, upstream response bodies, prompts, or raw model output.
- Saved API keys remain absent from frontend props and input values. The UI shows only a masked preview and requires a new value to replace the saved key.
- Inertia standalone HTTP error payloads are normalized even when an error response arrives as a JSON string, and rejected submissions are caught so the page no longer renders an empty error alert or emits an unhandled promise rejection.
- The saved DeepSeek configuration was exercised through the application action and returned a successful connection result after increasing the health-check output budget from 16 to 128 tokens.

## Technical Stack

- PHP 8.5
- Laravel 13
- Inertia Laravel v3
- Vue 3
- Tailwind CSS v4
- Laravel Fortify
- Laravel Wayfinder
- Laravel Horizon v5
- Pest 4
- Laravel Sail / MySQL for local runtime
- SQLite in-memory for tests

Use Laravel Boost documentation search before Laravel ecosystem code changes, as required by `AGENTS.md`.

## Durable Project Decisions

- Application data uses Laravel native ULIDs instead of auto-increment IDs.
- Anonymous training pages do not use the backend `AppLayout`.
- Backend routes currently use only the `auth` and `verified` boundary; there is no role or permission model.
- Vue route calls use Wayfinder imports from `@/actions` or `@/routes`.
- LLM providers remain configurable and must not be hardcoded to one vendor.
- LLM API keys use encrypted casts and are never displayed in full.
- LLM diagnostics store provider, model, status, latency, token counts, and sanitized error classification only.
- Prompts, learner responses, API keys, and raw model output must not be written to diagnostic logs.
- Goal, round, and report generation are queue-backed and dispatched after database commit.
- The deterministic local generator remains the fallback for missing configuration, transport errors, or invalid structured output.
- Every session snapshots `max_rounds` when created; later setting changes do not affect existing sessions.
- A round counts only after both roleplay response and coach feedback are persisted.
- Urgent safety content immediately stops roleplay without consuming a round.
- Conversation rounds are separate `training_rounds` records, not one large JSON field.
- Processing states expire after `TRAINING_PROCESSING_TIMEOUT`, defaulting to 120 seconds.
- Horizon workers are long-lived and must be terminated with `php artisan horizon:terminate` after deployments so the process manager reloads current code.
- Laravel Horizon monitors the Redis-backed `training` queue, exposes authenticated failed-job retry tooling, and records queue metrics.
- Horizon metrics snapshot every five minutes, and database failed-job records older than seven days are pruned daily.
- Saved LLM API keys are write-only from the browser's perspective; settings pages expose only a masked preview.
- Provider connection tests operate only on persisted configuration, use sanitized structured responses, and do not write normal LLM call diagnostics.

## Multi-round Training Flow

### Routes

- `GET /training`
- `POST /training/sessions`
- `GET /training/sessions/{trainingSession}`
- `PATCH /training/sessions/{trainingSession}/concern`
- `PATCH /training/sessions/{trainingSession}/goal`
- `POST /training/sessions/{trainingSession}/rounds`
- `POST /training/sessions/{trainingSession}/stop`
- `POST /training/sessions/{trainingSession}/retry`

### Session States

Interactive:

- `selecting_concern`
- `selecting_goal`
- `training`

Processing:

- `generating_goals`
- `round_processing`
- `report_processing`

Terminal:

- `completed`
- `failed`
- `safety_hold`

### End Reasons

- `user_stopped`
- `round_limit`
- `safety_hold`

### Key Backend Files

- `app/Models/TrainingSession.php`
- `app/Models/TrainingRound.php`
- `app/Models/TrainingSetting.php`
- `app/Http/Controllers/Training/TrainingSessionController.php`
- `app/Http/Controllers/Training/TrainingSessionConcernController.php`
- `app/Http/Controllers/Training/TrainingSessionGoalController.php`
- `app/Http/Controllers/Training/TrainingRoundController.php`
- `app/Http/Controllers/Training/StopTrainingSessionController.php`
- `app/Http/Controllers/Training/RetryTrainingSessionController.php`
- `app/Actions/Training/RecoverStaleTrainingSession.php`
- `app/Jobs/GenerateTrainingGoals.php`
- `app/Jobs/GenerateTrainingRound.php`
- `app/Jobs/GenerateTrainingReport.php`
- `app/Services/Training/LlmTrainingConversationGenerator.php`
- `app/Services/Training/FakeTrainingConversationGenerator.php`
- `app/Services/Training/TrainingConversationPromptBuilder.php`
- `app/Services/Training/TrainingSafetyClassifier.php`

### Key Frontend Files

- `resources/js/pages/training/Index.vue`
- `resources/js/pages/training/Show.vue`

### Prompt Versions

- Goal generation: `dorm-goals-v1`
- Roleplay and round feedback: `dorm-roleplay-v1`
- Final report: `dorm-report-v1`

## Stale Processing Recovery

`app/Actions/Training/RecoverStaleTrainingSession.php` runs when a learner views or polls a session.

- Stale `generating_goals` becomes `failed` with a retry option.
- Stale `report_processing` becomes `failed` with a retry option.
- Stale `round_processing` marks the processing round as failed and returns the session to `training`.
- `POST /training/sessions/{trainingSession}/retry` only redispatches valid failed goal or report work.
- Failed or retried rounds do not consume the round limit.

## Queue Monitoring and Failed Jobs

Horizon manages the Redis-backed `training` queue.

Key files:

- `config/horizon.php`
- `config/queue.php`
- `app/Providers/HorizonServiceProvider.php`
- `app/Http/Controllers/QueueMonitorController.php`
- `compose.yaml`
- `routes/console.php`
- `tests/Feature/HorizonAccessTest.php`

Behavior:

- `GET /queue-monitor` is an authenticated, verified application shortcut to `/horizon`.
- Inertia requests use `Inertia::location()` so navigation performs a full browser load into Horizon's non-Inertia dashboard.
- Horizon routes themselves use `web`, `auth`, and `verified` middleware plus the `viewHorizon` gate.
- The `training` supervisor uses Redis, automatic balancing, two attempts, a 60-second worker timeout, and backoff delays of 1 and 5 seconds.
- Production may scale the training supervisor to five processes; local Sail may scale to three.
- Training jobs retain their own two-attempt, 45-second timeout, and unique-job behavior.
- Redis `retry_after` remains 90 seconds, safely above the Horizon timeout.
- `horizon:snapshot` runs every five minutes.
- `queue:prune-failed --hours=168` runs daily without overlapping.
- The Sail `horizon` service waits for healthy MySQL and Redis services and restarts unless stopped.
- A historical failed database-queue job from before the Redis migration remains present and was intentionally not retried or deleted automatically.

Operational commands:

```bash
./vendor/bin/sail artisan horizon:status
./vendor/bin/sail artisan queue:failed
./vendor/bin/sail artisan horizon:forget <failed-job-id>
./vendor/bin/sail exec horizon php artisan horizon:terminate
```

## Training Settings

Routes:

- `GET /training-settings`
- `PATCH /training-settings`

Key files:

- `app/Http/Controllers/TrainingSettingController.php`
- `app/Http/Requests/UpdateTrainingSettingRequest.php`
- `app/Models/TrainingSetting.php`
- `resources/js/pages/training-settings/Edit.vue`
- `config/training.php`

Behavior:

- Authenticated, verified users configure a default maximum round count from 1 to 20.
- The default is 5 rounds.
- Each new session copies the current value into `training_sessions.max_rounds`.

## LLM Integration

- OpenAI, Gemini, Qwen, DeepSeek, Doubao, and custom providers use OpenAI-compatible Chat Completions.
- Anthropic uses the Messages API.
- Structured outputs are schema-validated separately for goals, rounds, and reports.
- Invalid output or provider failure falls back to the deterministic local conversation generator.
- LLM call logging remains privacy-safe.

### Provider Connection Testing

Route:

- `POST /llm-providers/{llmProvider}/test-connection`

Key files:

- `app/Actions/Llm/TestLlmProviderConnection.php`
- `app/Data/Llm/LlmConnectionTestResult.php`
- `app/Http/Controllers/TestLlmProviderConnectionController.php`
- `resources/js/pages/llm-providers/Index.vue`
- `tests/Feature/LlmProviderSettingsTest.php`

Behavior:

- The route is inside the existing `auth` and `verified` group and has a `throttle:10,1` middleware.
- The test rejects missing saved API keys, Base URLs, or models before sending an upstream request.
- The health check sends a fixed `Reply with OK only.` request through the existing `LlmClientManager`.
- Configuration errors return HTTP 400. Sanitized provider or transport failures return HTTP 502.
- Failure categories include authentication failure, missing endpoint or model, rate limiting, provider outage, connection failure, and invalid response.
- The frontend blocks testing while provider edits are unsaved and tells the user to save first.
- The API key input intentionally remains empty after save. Its placeholder displays the masked saved-key preview, while the adjacent badge reports only whether a key is saved.

## Backend Management

Routes:

- `GET /admin/training-sessions`
- `GET /admin/training-sessions/{trainingSession}`
- `GET /admin/prompt-evaluations`
- `GET /admin/prompt-evaluations/{promptTestCase}`

The backend list supports status, scenario, and ID-prefix filters. The detail page shows:

- Scenario, concern, and selected goal
- Completed and maximum rounds
- Full learner and roommate-role conversation
- Per-round coach scores and feedback
- Final report
- Privacy-safe LLM call diagnostics

The dashboard uses the current multi-round status set for processing counts and labels.

### Prompt Evaluation Admin Key Files

- `app/Http/Controllers/Admin/PromptEvaluationController.php`
- `app/Http/Requests/Admin/IndexPromptEvaluationRequest.php`
- `resources/js/pages/admin/prompt-evaluations/Index.vue`
- `resources/js/pages/admin/prompt-evaluations/Show.vue`
- `resources/js/routes/admin/prompt-evaluations/index.ts`（Wayfinder 自动生成）

## Database Changes

- `database/migrations/2026_06_19_110336_create_training_rounds_table.php`
- `database/migrations/2026_06_19_110336_create_training_settings_table.php`
- `database/migrations/2026_06_19_110337_add_multi_round_fields_to_training_sessions_table.php`

The full migration set was verified successfully with SQLite.

## Tests

Important test files:

- `tests/Feature/TrainingFlowTest.php`
- `tests/Feature/MultiRoundTrainingFlowTest.php`
- `tests/Feature/TrainingSettingTest.php`
- `tests/Feature/LlmTrainingFeedbackTest.php`
- `tests/Feature/AdminTrainingSessionTest.php`
- `tests/Feature/DashboardTest.php`
- `tests/Feature/HorizonAccessTest.php`
- Existing authentication and settings tests remain relevant.

Latest verification:

- Pest: 78 passed, 4 skipped, 373 assertions
- Laravel Pint passed
- ESLint passed
- Production frontend build passed（sail npm run build，8.51s，3180 模块）
- Known Rolldown `INVALID_ANNOTATION` warnings still originate from `node_modules/reka-ui/node_modules/@vueuse/core`
- Wayfinder 路由类型已通过 Sail 生成

`composer audit` currently reports three pre-existing medium-severity advisories in Guzzle packages. They were not changed as part of the Horizon feature.

## Local Runtime Notes

The `.env` uses Sail-style MySQL host names:

- `DB_HOST=mysql`
- `DB_DATABASE=laravel`
- `DB_USERNAME=sail`
- `DB_PASSWORD=password`

For Sail:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
```

The Sail stack starts a dedicated Horizon service automatically. `composer run dev` starts `horizon:listen` for code-aware local queue processing.

After changing queue code while using Sail:

```bash
./vendor/bin/sail exec horizon php artisan horizon:terminate
```

For production, supervise `php artisan horizon` and run `php artisan horizon:terminate` during deployment.

After backend route changes used by Vue:

```bash
# 必须在 Sail 容器内运行，原生宿主机 PHP 无法连接 DB_HOST=mysql
sail artisan wayfinder:generate --with-form --no-interaction
# 或使用 SQLite 绕过：
DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction
```

**前端生产构建必须在 Sail 容器内执行：**

```bash
sail npm run build
# 切勿在宿主机直接运行 npm run build，Wayfinder 插件会挂起
```

Sail ARM64 容器需要 `@rolldown/binding-linux-arm64-gnu` 原生绑定（已添加）。

## Prompt Engineering

Prompt quality evaluation was added to systematically test prompt outputs across categories (normal, aggressive, crisis, vague, manipulative, emotional) and prompt types (goals, round, report).

### Key Files

- `app/Models/PromptTestCase.php` — Test case model with categories, prompt types, input data, and expected behaviors
- `app/Models/PromptEvaluationRun.php` — Per-run evaluation record with pass/fail status, duration, and validation results
- `app/Console/Commands/PromptEvaluateCommand.php` — Artisan command for batch evaluation
- `database/seeders/PromptTestCaseSeeder.php` — 29 initial test cases covering all categories and prompt types
- `tests/Feature/PromptEvaluateCommandTest.php` — 6 command-level tests
- `tests/Feature/Models/PromptTestCaseTest.php` — 4 model tests
- `tests/Feature/Models/PromptEvaluationRunTest.php` — 2 model tests

### Usage

```bash
# Evaluate all active test cases using fake generator (baseline)
sail artisan prompt:evaluate

# Filter by type
sail artisan prompt:evaluate --type=round

# Regression-only cases
sail artisan prompt:evaluate --regression

# Stability testing: run each case 5 times
sail artisan prompt:evaluate --repeat=5 --type=round --output=json

# JSON output for CI
sail artisan prompt:evaluate --output=json > evaluation-report.json
```

### Architecture

- Default evaluation uses the deterministic `FakeTrainingConversationGenerator` as a zero-cost baseline.
- `--live` flag switches to real LLM evaluation (requires configured provider).
- Crisis/safety test cases invoke `TrainingSafetyClassifier` directly instead of the generator.
- Each run records `prompt_version`, `provider`, `model`, `duration_ms`, full `output`, and `validation_results`.
- `--repeat=N` enables per-case stability testing by running the same input N times; score variance can be analyzed across runs.

## Recommended Next Work

- Configure production Horizon process supervision and alert notification destinations.
- Review and resolve the current Guzzle security advisories in a dedicated dependency update.
- Add an authenticated provider connection-test action.
- Add an LLM call metrics page.
- Add role or permission authorization before treating backend data as administrator-only.
- ~~Add psychology or student-affairs reviewed prompt evaluation fixtures.~~ (Done: 29 cases seeded)
- ~~Add a backend admin page for viewing prompt evaluation history and human review.~~ (Done：列表 + 详情页，只读)
- Add retention cleanup for expired sessions, rounds, and LLM call records.

## New Conversation Checklist

Before editing:

```bash
git status --short
git log --oneline -5
php artisan route:list --except-vendor
```

Then read:

- `AGENTS.md`
- `project-context.md`

Treat this file as a handoff summary and confirm the current tree before making decisions.
