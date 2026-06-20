<project-handoff>
# Project Handoff

- For project-specific context, read `project-context.md` before making product or architecture decisions.
- Treat `project-context.md` as a handoff summary, not as a source of truth for the current working tree. Always confirm current state with `git status --short`, `git log --oneline -5`, and relevant route/test commands before editing.
- Keep durable rules in this `AGENTS.md` file. Keep phase summaries, completed modules, known next steps, and handoff notes in `project-context.md`.
- After meaningful feature commits, update `project-context.md` in the same commit or in a follow-up documentation commit so new conversations can resume from the latest project context.

</project-handoff>

<project-development-rules>
# Project Development Rules

## Training Processing Jobs

- Training goal generation, per-round roleplay/feedback generation, and final report generation are queue-backed. Keep HTTP request paths fast and dispatch jobs only after the related transaction commits.
- Training processing jobs run on the Redis-backed `training` queue managed by Laravel Horizon. Do not move these jobs back to the database queue while Horizon is the worker and monitoring layer.
- Queue jobs must be idempotent or unique where appropriate, define bounded retries and timeouts, and persist an explicit terminal failure state that the frontend can render.
- Keep each training job's timeout below the Horizon supervisor timeout, and keep the Horizon timeout below the Redis `retry_after` value. The current chain is 45-second jobs, a 60-second Horizon timeout, and a 90-second Redis retry window.
- Any frontend that waits for queued work must provide processing, success, and failure states and must stop polling after reaching a terminal state.
- Processing states must not remain permanent when a worker is stopped or running stale code. Keep server-side stale-state recovery and user-visible retry controls for goal and report generation; failed round generation must return the session to an interactive state.
- A completed training round is counted only after both the roleplay response and structured coach feedback are persisted successfully. Failed or retried rounds do not consume the configured round limit.
- Each training session snapshots `max_rounds` when it is created. Later backend setting changes must not change the limit of an existing session.
- `composer run dev` starts the application server, Horizon listener, Pail, and Vite together. The Sail stack includes a dedicated `horizon` service for asynchronous feedback.
- Production deployments that use asynchronous feedback must run `php artisan horizon` under a persistent process manager.
- Horizon workers are long-lived processes. Terminate them after every deployment or code update using `php artisan horizon:terminate`; the process manager must then restart Horizon with the new code.
- For the dedicated Sail service, run `./vendor/bin/sail exec horizon php artisan horizon:terminate` so the termination signal targets the Horizon container.
- Keep Horizon dashboard and API routes behind the existing `auth` and `verified` middleware boundary and the `viewHorizon` gate. The application still has no role or administrator permission model.
- Use Horizon's built-in failed-job details, retry, batch retry, and deletion operations instead of creating a second failed-job management implementation.
- Keep `horizon:snapshot` scheduled every five minutes and prune database failed-job records older than seven days. Never automatically retry or delete an individual failed job without checking whether its persisted training state still permits safe re-execution.

## Multi-round Training

- The learner flow is conversational: scenario selection, concern selection, AI-generated goal selection, multi-round roleplay, then a final report.
- The learner controls when to stop, while reaching the session's configured maximum completed rounds automatically ends training and generates the report.
- Keep roleplay responses and coach feedback visually and structurally separate. Each completed round stores the learner message, roleplay response, total score, dimension scores, strength, improvement, and next hint.
- Safety classification runs on every learner message. Urgent content stops roleplay immediately and enters the explicit `safety_hold` terminal state without consuming a round.
- Persist rounds as separate `training_rounds` records. Do not move the conversation history into a single JSON column on `training_sessions`.

## LLM Privacy

- Never store or expose LLM API keys, complete prompts, learner responses, or raw model output in LLM diagnostic logs.
- LLM call diagnostics may contain provider, model, status, latency, token counts, and sanitized error classification only.
- Keep the deterministic local feedback generator available as the fallback when provider configuration, transport, or structured output validation fails.
- Never return a saved LLM API key to the frontend. Keep the credential input empty after saving and expose only a masked preview that is safe to display.
- Provider connection tests must use the last saved API key, Base URL, and model. Do not send unsaved credential or configuration edits as part of a test request.
- Keep provider connection tests behind the existing `auth` and `verified` middleware boundary, rate limit the endpoint, and reuse the configured provider client rather than implementing a separate transport path.
- Connection-test responses must always contain a non-empty, user-safe message and sanitized error code. Do not expose upstream response bodies, credentials, or exception messages, and do not create normal `llm_calls` diagnostic records for health checks.
- Keep the connection-test token budget large enough for reasoning models to return visible final content; the current health check uses 128 output tokens.

## Backend Authorization

- Current backend management routes use the `auth` and `verified` middleware boundary. Do not imply role-based or administrator-only authorization until a role or permission model is explicitly implemented.

## Verification

- Do not run frontend production builds concurrently with feature tests that render Inertia pages. The build rewrites the Vite manifest and can cause transient missing-asset test failures.
- After route changes used by Vue, regenerate Wayfinder output before running frontend type checks.

## Sail Environment

- **前端生产构建必须在 Sail 容器内执行：`sail npm run build`。** 宿主机直接运行 `npm run build` 会导致 Wayfinder 插件挂起，因为 PHP 无法解析 `.env` 中的 `DB_HOST=mysql`。
- Wayfinder 路由生成同样必须在 Sail 容器内运行：`sail artisan wayfinder:generate --with-form --no-interaction`。如果必须在宿主机执行，需要绕过 MySQL 连接：`DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction`。
- Sail ARM64 容器需要 `@rolldown/binding-linux-arm64-gnu` 原生绑定（已安装至 optionalDependencies）。不要移除该依赖。
- `composer run dev` 同时启动应用服务器、Horizon listener、Pail 和 Vite；宿主机开发时使用此命令而非独立运行 `npm run dev`。

</project-development-rules>

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.5
- inertiajs/inertia-laravel (INERTIA_LARAVEL) - v3
- laravel/fortify (FORTIFY) - v1
- laravel/framework (LARAVEL) - v13
- laravel/horizon (HORIZON) - v5
- laravel/prompts (PROMPTS) - v0
- laravel/wayfinder (WAYFINDER) - v0
- larastan/larastan (LARASTAN) - v3
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- pestphp/pest (PEST) - v4
- phpunit/phpunit (PHPUNIT) - v12
- @inertiajs/vue3 (INERTIA_VUE) - v3
- tailwindcss (TAILWINDCSS) - v4
- vue (VUE) - v3
- @laravel/vite-plugin-wayfinder (WAYFINDER_VITE) - v0
- eslint (ESLINT) - v9
- prettier (PRETTIER) - v3

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
