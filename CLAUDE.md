# 项目文档入口

> **重要：在开始任何工作前，AI 工具必须先阅读以下两份文件：**
>
> - [AGENTS.md](AGENTS.md) — 项目规则与开发规范（交通法规）
> - [PROJECT-CONTEXT.md](PROJECT-CONTEXT.md) — 当前状态与交接摘要（行车日志）

---

<laravel-boost-guidelines>
=== 基础规则 ===

# Laravel Boost 指南

以下指南由 Laravel 维护者专为本应用策划。在构建 Laravel 应用时应严格遵循这些指南，以确保最佳开发体验。

## 基础上下文

本应用是一个 Laravel 应用，以下是主要的 Laravel 生态包及版本。你需要精通所有这些包，并严格遵守对应的版本。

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

## 技能激活

本项目在 `**/skills/**` 中有特定领域的技能。在对应领域工作时必须激活相关技能——不要等到遇到困难才使用。

## 编码约定

- 必须遵循应用中所有已有的代码约定。创建或编辑文件时，检查同级文件以了解正确的结构、方法和命名。
- 使用描述性变量名和方法名。例如：`isRegisteredForDiscounts`，而不是 `discount()`。
- 编写新组件前，检查是否有可复用的已有组件。

## 验证脚本

- 当测试已覆盖某功能并能证明其正常工作时，不要创建验证脚本或 Tinker 代码。单元测试和功能测试更重要。

## 应用结构与架构

- 遵守现有目录结构，未经批准不要创建新的基础文件夹。
- 未经批准不要更改应用的依赖项。

## 前端打包

- 如果用户没有看到前端变更反映在 UI 中，可能意味着他们需要运行 `sail npm run build`、`npm run dev` 或 `composer run dev`。提醒他们。

## 文档文件

- 仅在用户明确要求时创建文档文件。

## 回复风格

- 回复简洁，聚焦重点，不必解释显而易见的细节。

=== Boost 规则 ===

# Laravel Boost

## 工具

- Laravel Boost 是一个 MCP 服务器，提供专为本应用设计的工具。优先使用 Boost 工具而非手动替代方案（如 shell 命令或文件读取）。
- 使用 `database-query` 执行只读 SQL 查询，而不是在 Tinker 中写原始 SQL。
- 使用 `database-schema` 在编写迁移或模型之前检查表结构。
- 使用 `get-absolute-url` 获取项目 URL 的正确协议、域名和端口。向用户分享 URL 前务必使用此工具。
- 使用 `browser-logs` 读取浏览器日志、错误和异常。仅近期日志有用，忽略旧条目。

## 文档搜索（重要）

- 代码修改前必须使用 `search-docs`。不要跳过此步骤。它会根据已安装的包自动返回版本特定的文档。
- 当你知道相关包时，传入 `packages` 数组限定搜索范围。
- 使用多个宽泛的主题查询：`['rate limiting', 'routing rate limiting', 'routing']`。最相关的结果排在最前面。
- 不要在查询中添加包名，因为包信息已包含在上下文中。使用 `test resource table`，而非 `filament 4 test resource table`。

### 搜索语法

1. 使用单词实现自动词干的 AND 逻辑：`rate limit` 同时匹配 "rate" 和 "limit"
2. 使用 `"引号短语"` 进行精确位置匹配：`"infinite scroll"` 要求单词按顺序相邻出现
3. 组合单词和短语进行混合查询：`middleware "rate limit"`
4. 使用多个查询实现 OR 逻辑：`queries=["authentication", "middleware"]`

## Artisan

- 直接通过命令行运行 Artisan 命令（例如 `php artisan route:list`）。使用 `php artisan list` 查看可用命令，`php artisan [command] --help` 查看参数。
- 使用 `php artisan route:list` 检查路由。过滤器：`--method=GET`、`--name=users`、`--path=api`、`--except-vendor`、`--only-vendor`。
- 使用点号读取配置值：`php artisan config:show app.name`、`php artisan config:show database.default`。或直接从 `config/` 目录读取配置文件。

## Tinker

- 在应用上下文中执行 PHP 进行调试和测试。未经用户批准不要创建模型，优先使用带工厂的测试。优先使用已有的 Artisan 命令而非自定义 Tinker 代码。
- 始终使用单引号防止 shell 展开：`php artisan tinker --execute 'Your::code();'`
  - PHP 内部字符串使用双引号：`php artisan tinker --execute 'User::where("active", true)->count();'`

=== PHP 规则 ===

# PHP

- 始终为控制结构使用花括号，即使是单行主体。
- 使用 PHP 8 构造函数属性提升：`public function __construct(public GitHub $github) { }`。除非构造函数是私有的，否则不要留空的零参数 `__construct()` 方法。
- 为所有方法参数使用显式返回类型声明和类型提示：`function isAccessible(User $user, ?string $path = null): bool`
- Enum 键使用 TitleCase：`FavoritePerson`、`BestLake`、`Monthly`。
- 优先使用 PHPDoc 块而非行内注释。仅在逻辑异常复杂时添加行内注释。
- 在 PHPDoc 块中使用数组形状类型定义。

=== 部署规则 ===

# 部署

- Laravel 可通过 [Laravel Cloud](https://cloud.laravel.com/) 部署，这是部署和扩展生产 Laravel 应用的最快方式。

=== 测试规则 ===

# 测试强制要求

- 每个变更必须有测试覆盖。编写新测试或更新已有测试，然后运行受影响的测试确保通过。
- 运行最少数量的测试以保证代码质量和速度。使用 `php artisan test --compact` 并指定文件名或过滤器。

=== Inertia/Laravel 核心规则 ===

# Inertia

- Inertia 创建全客户端渲染的 SPA，无现代 SPA 的复杂性，利用已有的服务端模式。
- 组件位于 `resources/js/pages`（除非 `vite.config.js` 另有指定）。使用 `Inertia::render()` 进行服务端路由，而非 Blade 视图。
- 必须使用 `search-docs` 获取版本特定的 Inertia 文档和最新的代码示例。
- **重要：处理 Inertia Vue 客户端模式时，激活 `inertia-vue-development` 技能。**

# Inertia v3

- 使用 Inertia v1、v2 和 v3 的所有功能。修改前查阅文档确保使用正确的方式。
- v3 新功能：独立 HTTP 请求（`useHttp` hook）、带自动回滚的乐观更新、布局 props（`useLayoutProps` hook）、即时访问、通过 `@inertiajs/vite` 插件简化的 SSR、自定义异常处理用于错误页面。
- 从 v2 继承：延迟 props、无限滚动、合并 props、轮询、预取、一次性 props、闪存数据。
- 使用延迟 props 时，添加带有脉冲或动画骨架的空状态。
- Axios 已移除。使用内置 XHR 客户端及拦截器，或根据需要单独安装 Axios。
- `Inertia::lazy()` / `LazyProp` 已移除，使用 `Inertia::optional()` 替代。
- Prop 类型（`Inertia::optional()`、`Inertia::defer()`、`Inertia::merge()`）在嵌套数组中通过点号路径工作。
- 在 Vite 开发模式下 SSR 自动工作，使用 `@inertiajs/vite`——开发期间不需要单独的 Node.js 服务器。
- 事件重命名：`invalid` 现为 `httpException`，`exception` 现为 `networkError`。
- `router.cancel()` 被 `router.cancelAll()` 替代。
- `future` 配置命名空间已移除——所有 v2 的未来选项现在始终启用。

=== Laravel 核心规则 ===

# 以 Laravel 的方式行事

- 使用 `php artisan make:` 命令创建新文件（如迁移、控制器、模型等）。使用 `php artisan list` 列出可用 Artisan 命令，`php artisan [command] --help` 查看参数。
- 创建通用 PHP 类时使用 `php artisan make:class`。
- 为所有 Artisan 命令传递 `--no-interaction` 以确保无需用户输入即可运行。同时传递正确的 `--options` 以确保正确行为。

### 模型创建

- 创建新模型时，也要创建有用的工厂和填充器。使用 `php artisan make:model --help` 查看可用选项。

## API 与 Eloquent Resource

- 对于 API，默认使用 Eloquent API Resource 和 API 版本管理，除非已有 API 路由采用不同方式，此时应遵循现有应用约定。

## URL 生成

- 生成到其他页面的链接时，优先使用命名路由和 `route()` 函数。

## 测试

- 在测试中创建模型时使用模型工厂。在手动设置模型前，检查工厂是否有可用的自定义状态。
- Faker：使用方法如 `$this->faker->word()` 或 `fake()->randomDigit()`。遵循已有约定使用 `$this->faker` 还是 `fake()`。
- 创建测试时使用 `php artisan make:test [options] {name}` 创建功能测试，传递 `--unit` 创建单元测试。大多数测试应为功能测试。

## Vite 错误

- 如果收到 "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" 错误，可以运行 `sail npm run build`，或提醒用户运行 `npm run dev` 或 `composer run dev`。

=== Wayfinder 核心规则 ===

# Laravel Wayfinder

使用 Wayfinder 为 Laravel 路由生成 TypeScript 函数。从 `@/actions/`（控制器）或 `@/routes/`（命名路由）导入。

=== Pint 核心规则 ===

# Laravel Pint 代码格式化

- 修改任何 PHP 文件后，必须在最终确认变更前运行 `vendor/bin/pint --dirty --format agent`，确保代码符合项目期望的风格。
- 不要运行 `vendor/bin/pint --test --format agent`，直接运行 `vendor/bin/pint --format agent` 修复格式化问题。

=== Pest 核心规则 ===

## Pest

- 本项目使用 Pest 进行测试。创建测试：`php artisan make:test --pest {name}`。
- `{name}` 参数不应包含测试套件目录。使用 `php artisan make:test --pest SomeFeatureTest` 而非 `php artisan make:test --pest Feature/SomeFeatureTest`。
- 运行测试：`php artisan test --compact`，或过滤：`php artisan test --compact --filter=testName`。
- 未经批准不要删除测试。

=== Inertia/Vue 核心规则 ===

# Inertia + Vue

- Vue 组件必须有单个根元素。
- **重要：处理 Inertia Vue 客户端模式时，激活 `inertia-vue-development` 技能。**

</laravel-boost-guidelines>
