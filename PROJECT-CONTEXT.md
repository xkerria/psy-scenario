# PsyScenario 项目上下文

最后更新：2026-06-24
当前分支：`feature/llm-diagnostics-analytics`

## 文档职责

本文件是随工作演进的交接摘要，记录当前状态、已完成模块、验证结果、已知问题和后续工作。

- 稳定规则和开发约束的唯一权威来源是 `AGENTS.md`。
- 本文件不重复定义 LLM 隐私、队列时序、测试要求、构建方式等规则。
- 若本文件与 `AGENTS.md` 冲突，规则以 `AGENTS.md` 为准。
- 若本文件与当前工作树冲突，以 `git status`、路由、数据库结构和测试结果为准。

## 项目目标

PsyScenario 是一个 Laravel 13 + Inertia Vue 3 应用，用于 AI 辅助的心理沟通技能训练。

当前产品形态是开放注册的对话训练 MVP：匿名访客可浏览场景，公开注册或管理员邀请且已验证邮箱的学员选择场景和心理关切，AI 生成情境化目标，学员完成有界多轮角色扮演，系统提供每轮教练反馈和最终报告。

## 技术栈快照

| 类别 | 技术 |
|---|---|
| 后端 | PHP 8.5、Laravel 13 |
| 前端 | Inertia Laravel v3、Vue 3、Tailwind CSS v4 |
| 认证 | Laravel Fortify |
| 路由类型 | Laravel Wayfinder |
| 队列 | Redis、Laravel Horizon v5 |
| 数据库 | 本地 MySQL、测试 SQLite in-memory |
| 测试 | Pest 4 |
| 本地环境 | Laravel Sail |

完整包版本以 Laravel Boost `application-info` 和锁文件为准。

## 当前功能快照

### 多轮训练

学员流程：

1. 选择训练场景。
2. 选择心理关切。
3. 异步生成沟通目标并选择目标。
4. 进行多轮角色扮演。
5. 每轮展示室友回复和独立教练反馈。
6. 用户主动停止或达到轮次上限后异步生成最终报告。

学员准入与数据归属：

- 公开注册已开放，`/register` 注册成功后进入邮箱验证流程；公开注册用户固定为非管理员。
- 注册要求同意当前版本的用户协议与隐私政策，并通过专用 IP/邮箱限流、Turnstile 和高风险邮箱域名控制。
- 注册记录来源、首触 UTM、来源站点和关键转化事件，不记录训练消息或 Prompt 正文。
- 普通账户同时受每小时、每日、每月训练次数，每日/月 Token 额度和最大处理中会话数限制；同一 IP 下的登录用户共享小时限流桶。
- 学员在场景选择页和“我的训练”页面可查看剩余训练次数、Token 余额、处理中会话和当前 Live/Fake 模式；额度不足时任务入队前拒绝并显示明确原因。
- 管理员仍可在 `/admin/learners` 创建学员。
- 管理员可立即发送密码设置与邮箱验证邮件、稍后重发邀请，或在已线下确认邮箱归属时直接标记已验证。
- 匿名访客只能访问首页和训练场景浏览页。
- 创建、查看、继续、停止、重试和删除训练会话均要求登录并完成邮箱验证。
- 新训练会话通过 `training_sessions.user_id` 绑定学员；该字段保持 nullable 以兼容历史匿名记录。
- `TrainingSessionPolicy` 是会话所有权授权的统一入口。历史匿名记录只允许管理员查看，不会自动转移给学员。
- 学员可在 `/training/sessions` 查看历史、继续未完成训练、查看报告或删除记录。

当前会话状态：

- 交互中：`selecting_concern`、`selecting_goal`、`training`
- 处理中：`generating_goals`、`safety_processing`、`round_processing`、`report_processing`
- 终止：`completed`、`failed`、`safety_hold`

轮次存储在独立的 `training_rounds` 记录中。学员消息提交后先创建 `safety_processing` 轮次，由 `ClassifyTrainingRoundSafety` 在 `training` 队列异步分类；正常或需关注内容再投递角色扮演生成，紧急内容进入 `safety_hold`。分类与生成任务均在持久化前重新校验状态。处理中状态具备过期恢复，失败目标或报告可重试，失败安全分类或轮次生成会将会话恢复为可交互状态。

### 队列与 Horizon

- 训练目标、轮次和报告任务使用 Redis `training` 队列。
- Prompt 评估案例使用独立 Redis `evaluations` 队列。
- Horizon 提供队列监控、失败任务详情和重试工具。
- 仪表盘通过 `auth`、`verified`、`can:access-admin` 和 `viewHorizon` Gate 保护。
- Sail 包含专用 Horizon 服务。
- 所有真实 LLM 队列任务按当前 Provider 共享每分钟请求限额和分布式并发槽位；限流释放的任务最多尝试十次。

### LLM 提供商

- 支持 OpenAI 兼容协议和 Anthropic Messages API。
- 后台可管理提供商、模型和默认提供商。
- 已保存配置可执行限流的连接测试。
- 生成失败或结构化输出无效时使用确定性本地生成器兜底。
- `llm_usage_ledgers` 是生产 LLM 调用的统一诊断与预算事实表。任务入队前预留估算 Token，并记录用户、训练会话、训练轮次、操作类型、脱敏 IP、幂等预留键、Provider、模型、Prompt 版本、耗时、错误类型、HTTP 状态、重试次数、兜底类型、模型价格快照和估算金额；完成后按实际用量修正。
- 安全分类也纳入统一台账：LLM 分类成功、失败后 DB 关键词兜底、硬编码兜底均可区分。
- 调用状态区分 `reserved`、`succeeded`、`failed`、`retrying`、`fallback`、`released`。
- `llm_budget_alerts` 记录全站日/月预算达到 50%、80%、100% 的阈值告警，按周期和阈值去重。
- 用户日/月额度和全站日/月预算均在真实 LLM 请求前检查。后台可在 `/admin/usage-controls` 一键停止真实 LLM 并释放尚未执行的预留。
- 每个 Provider 可独立配置每分钟请求数、最大并发数和输入/输出 Token 单价。
- 后台 `/admin/llm-usage` 可按日期、用户、模型和功能汇总 LLM 用量、估算金额、失败、重试、兜底和预算告警；训练会话详情页的 LLM 调用记录已改用统一 ledger 数据源。

### Prompt 模板与版本工作流

Prompt 模板已从硬编码日常配置迁移到数据库 `prompt_templates`：

- 类型为 `goals`、`round`、`report`、`safety`、`safety_seed`。
- 数据库激活模板优先；`TrainingConversationPromptBuilder::FALLBACKS` 仅作灾难回退。
- 编辑保存会自动创建下一修订草稿，不覆盖历史版本。
- `user_prompt_template` 必须包含 `{context}`。
- 草稿可运行本地结构基线或真实 LLM 评估。
- 真实 LLM 评估完整通过后可激活，同类型只保留一个激活版本。
- 模板可归档、恢复或在满足安全条件时永久删除。
- 未被训练引用、没有后续版本且没有运行中评估的草稿可以删除；若存在已完成评估历史，会同步清理评估批次和运行记录。

后台路由：

- `GET /admin/prompt-templates`
- `GET /admin/prompt-templates/{promptTemplate}`
- `PATCH /admin/prompt-templates/{promptTemplate}`
- `POST /admin/prompt-templates/{promptTemplate}/evaluations`
- `POST /admin/prompt-templates/{promptTemplate}/activate`
- `POST /admin/prompt-templates/{promptTemplate}/archive`
- `POST /admin/prompt-templates/{promptTemplate}/restore`
- `DELETE /admin/prompt-templates/{promptTemplate}`

### Prompt 评估

- 35 个初始案例覆盖正常、攻击性、危机、模糊、操控性和情绪化输入。
- 类型覆盖目标生成、对话轮次、报告生成、安全分类和安全关键词生成。
- 支持 Fake 基线、真实 LLM、类型筛选、回归案例和重复运行。
- 评估运行记录 Prompt 版本、提供商、模型、耗时、输出和验证结果。
- `prompt_evaluation_batches` 记录版本绑定的批次模式、范围、进度和结果统计。
- 后台评估页支持按模板版本筛选并查看最近批次。
- 真实 LLM 模式若回退到本地生成器，运行会记为 `error`。
- `PromptType` Enum 统一维护类型值、中文标签和版本前缀，不再保留 `PromptTemplate::TYPE_*` 或 `PromptTestCase::TYPE_*` 兼容常量。
- 每种类型由独立 `PromptTypeEvaluator` 实现生成和验证逻辑，`PromptTypeEvaluatorRegistry` 负责解析并检查注册完整性。
- `PromptEvaluationRunner` 同时服务 Artisan Command 和 Horizon Job；队列任务不再通过 `Artisan::call()` 间接执行评估。
- `safety` 与 `safety_seed` 的真实评估复用生产服务，确定性本地基线不调用 LLM；批次案例重试具备幂等保护。

命令入口：

```bash
sail artisan prompt:evaluate
sail artisan prompt:evaluate --type=round
sail artisan prompt:evaluate --regression
sail artisan prompt:evaluate --repeat=5 --type=round --output=json
sail artisan prompt:evaluate --live --type=round
```

### 安全分类器

安全分类器已从简单的 8 关键词匹配升级为三层架构：

1. **LLM 分类（主路径）**：通过 `LlmSafetyClassifier` 调用 LLM 进行语义级别的安全判断，能区分上下文（如"想买紫砂壶" vs "我想紫砂"）。安全分类 Prompt 作为 `safety` 类型纳入 `prompt_templates` 体系统一管理。
2. **DB 关键词匹配（兜底）**：`safety_keywords` 表存储 AI 生成的关键词词典，带 30 分钟缓存。LLM 不可用时自动降级。
3. **硬编码常量（最终兜底）**：自我伤害模式归为 `urgent`，他人指向暴力威胁模式归为 `flagged`，作为数据库也不可用时的最后防线。

分类结果三态：
- `normal`：正常训练
- `flagged`：标记继续（前端温和提示，后台记录，LLM 正常调用）
- `urgent`：立即 `safety_hold` 终止，不消耗轮次

`urgent` 输入会额外持久化一条状态为 `safety_hold` 的 `training_rounds` 记录，保留用户原始消息供后台审查，但不计入完成轮数。

关键词词典管理：
- 后台 CRUD 页面（`/admin/safety-keywords`）支持分页、筛选、手动增删改
- `sail artisan safety:seed-keywords` 命令调用 LLM 批量生成种子关键词
- 后台"AI 重新生成"按钮通过 `RegenerateSafetyKeywords` Job 异步投递到 `evaluations` 队列
- 关键词生成 Prompt 作为 `safety_seed` 类型纳入 `prompt_templates` 体系
- 命令、后台 Job 和 Prompt Evaluator 统一复用 `SafetyKeywordGenerator`

命令入口：
```bash
sail artisan safety:seed-keywords
sail artisan safety:seed-keywords --category=suicide --dry-run
```

### 后台管理

当前后台包含：

- Dashboard
- 学员邀请与管理
- 训练会话列表和详情
- LLM Providers
- 训练设置
- 配额与预算
- Prompt 模板
- Prompt 评估
- Horizon 队列监控
- LLM 用量分析

公开注册已开放，但不会授予管理员权限。后台统一使用 `User::isAdministrator()` 与 `access-admin` Gate；所有后台路由同时经过 `auth`、`verified`、`can:access-admin` 和 `AuditAdminRequest`。Horizon 的 `viewHorizon` Gate 委托相同能力。

学员管理支持创建账号、发送或重发密码设置与邮箱验证邀请、管理员标记邮箱已验证。相关操作写入 `admin_audit_logs`。

管理员通过以下命令授予或撤销：

```bash
sail artisan user:create-admin user@example.com --name="管理员"
sail artisan user:grant-admin user@example.com
sail artisan user:grant-admin user@example.com --revoke
```

敏感后台行为写入 `admin_audit_logs`，当前覆盖训练数据查看、Prompt 查看与生命周期操作、Prompt 评估、安全关键词、LLM Provider 和 API Key 变更、训练设置及 Horizon 入口。审计只保存动作、操作者、目标、路由、IP、User-Agent 和脱敏元数据。

## 当前实现关键文件

### 训练

- `app/Models/TrainingSession.php`
- `app/Models/TrainingRound.php`
- `app/Actions/Training/RecoverStaleTrainingSession.php`
- `app/Jobs/GenerateTrainingGoals.php`
- `app/Jobs/ClassifyTrainingRoundSafety.php`
- `app/Jobs/GenerateTrainingRound.php`
- `app/Jobs/GenerateTrainingReport.php`
- `app/Services/Training/LlmTrainingConversationGenerator.php`
- `app/Services/Training/FakeTrainingConversationGenerator.php`
- `app/Services/Training/TrainingConversationPromptBuilder.php`
- `app/Services/Training/TrainingUsageGuard.php`
- `app/Services/Training/TrainingUsageSummary.php`
- `app/Services/Training/TrainingLlmUsageManager.php`
- `app/Services/Llm/LlmBudgetGuard.php`
- `app/Services/Llm/LlmBudgetAlertRecorder.php`
- `app/Services/Llm/LlmUsageReservationManager.php`
- `app/Models/LlmBudgetAlert.php`
- `app/Jobs/Middleware/ProviderConcurrencyLimited.php`
- `resources/js/pages/training/Index.vue`
- `resources/js/pages/training/Sessions.vue`
- `resources/js/pages/training/Show.vue`
- `resources/js/pages/admin/usage-controls/Edit.vue`
- `app/Http/Controllers/Admin/LlmUsageController.php`
- `resources/js/pages/admin/llm-usage/Index.vue`

### Prompt 工程化

- `app/PromptType.php`
- `app/Contracts/PromptTypeEvaluator.php`
- `app/Models/PromptTemplate.php`
- `app/Models/PromptTestCase.php`
- `app/Models/PromptEvaluationBatch.php`
- `app/Models/PromptEvaluationRun.php`
- `app/Services/Prompt/PromptTypeEvaluatorRegistry.php`
- `app/Services/Prompt/PromptEvaluationRunner.php`
- `app/Services/Prompt/GoalsEvaluator.php`
- `app/Services/Prompt/RoundEvaluator.php`
- `app/Services/Prompt/ReportEvaluator.php`
- `app/Services/Prompt/SafetyEvaluator.php`
- `app/Services/Prompt/SafetySeedEvaluator.php`
- `app/Console/Commands/PromptEvaluateCommand.php`
- `app/Jobs/RunPromptEvaluationCase.php`
- `app/Http/Controllers/Admin/PromptTemplateController.php`
- `app/Http/Controllers/Admin/PromptEvaluationController.php`
- `resources/js/pages/admin/prompt-templates/Index.vue`
- `resources/js/pages/admin/prompt-templates/Edit.vue`
- `resources/js/pages/admin/prompt-evaluations/Index.vue`
- `resources/js/pages/admin/prompt-evaluations/Show.vue`

### 安全分类器

- `app/Services/Training/TrainingSafetyClassifier.php`
- `app/Services/Training/LlmSafetyClassifier.php`
- `app/Services/Training/SafetyKeywordGenerator.php`
- `app/Data/Training/SafetyClassificationResult.php`
- `app/Data/Training/SafetyKeywordGenerationResult.php`
- `app/Models/SafetyKeyword.php`
- `app/Jobs/RegenerateSafetyKeywords.php`
- `app/Console/Commands/SafetySeedKeywordsCommand.php`
- `app/Http/Controllers/Admin/SafetyKeywordController.php`
- `app/Http/Controllers/Admin/RegenerateSafetyKeywordsController.php`
- `app/Http/Requests/Admin/StoreSafetyKeywordRequest.php`
- `app/Http/Requests/Admin/UpdateSafetyKeywordRequest.php`
- `resources/js/pages/admin/safety-keywords/Index.vue`
- `resources/js/pages/admin/safety-keywords/Edit.vue`

### 队列与设置

- `config/horizon.php`
- `config/queue.php`
- `app/Providers/HorizonServiceProvider.php`
- `app/Http/Controllers/QueueMonitorController.php`
- `compose.yaml`

### 后台授权与审计

- `app/Actions/Admin/RecordAdminAudit.php`
- `app/Console/Commands/CreateAdministratorCommand.php`
- `app/Console/Commands/GrantAdministratorCommand.php`
- `app/Http/Middleware/AuditAdminRequest.php`
- `app/Http/Requests/AdminFormRequest.php`
- `app/Models/AdminAuditLog.php`
- `app/Models/User.php`
- `tests/Feature/AdminAuthorizationTest.php`
- `tests/Feature/AdminAuditLogTest.php`

### 邀请制学员

- `app/Actions/Admin/CreateLearner.php`
- `app/Actions/Admin/SendLearnerInvitation.php`
- `app/Http/Controllers/Admin/LearnerController.php`
- `app/Http/Controllers/Admin/InviteLearnerController.php`
- `app/Http/Controllers/Admin/VerifyLearnerEmailController.php`
- `app/Policies/TrainingSessionPolicy.php`
- `app/Http/Responses/LoginResponse.php`
- `app/Http/Responses/VerifyEmailResponse.php`
- `resources/js/pages/admin/learners/Index.vue`
- `resources/js/pages/training/Sessions.vue`
- `tests/Feature/LearnerInvitationTest.php`
- `tests/Feature/LearnerTrainingSessionTest.php`

### 公开注册、配额与产品分析

- `app/Actions/Fortify/CreateNewUser.php`
- `app/Http/Middleware/ThrottlePublicRegistration.php`
- `app/Http/Middleware/CaptureAcquisition.php`
- `app/Services/Auth/TurnstileVerifier.php`
- `app/Services/Auth/RegistrationEmailPolicy.php`
- `app/Services/Training/TrainingUsageGuard.php`
- `app/Services/Llm/LlmBudgetGuard.php`
- `app/Models/LlmUsageLedger.php`
- `app/Models/ProductEvent.php`
- `resources/js/pages/auth/Register.vue`
- `resources/js/pages/legal/Terms.vue`
- `resources/js/pages/legal/Privacy.vue`
- `tests/Feature/Auth/RegistrationTest.php`
- `tests/Feature/RegistrationProtectionTest.php`
- `tests/Feature/TrainingQuotaTest.php`
- `tests/Feature/LlmBudgetTest.php`
- `tests/Feature/ProductAnalyticsTest.php`

## 本阶段数据库变更

- `2026_06_19_110336_create_training_rounds_table.php`
- `2026_06_19_110336_create_training_settings_table.php`
- `2026_06_19_110337_add_multi_round_fields_to_training_sessions_table.php`
- `2026_06_20_032501_create_prompt_test_cases_table.php`
- `2026_06_20_032514_create_prompt_evaluation_runs_table.php`
- `2026_06_20_074433_create_prompt_templates_table.php`
- `2026_06_20_083220_add_versioning_to_prompt_templates_table.php`
- `2026_06_20_083220_create_prompt_evaluation_batches_table.php`
- `2026_06_20_083220_link_prompt_evaluation_runs_to_templates_and_batches.php`
- `2026_06_20_085656_add_archived_at_to_prompt_templates_table.php`
- `2026_06_20_100803_create_safety_keywords_table.php`
- `2026_06_21_093615_add_is_admin_to_users_table.php`
- `2026_06_21_093615_create_admin_audit_logs_table.php`
- `2026_06_21_100737_change_admin_audit_log_subject_id_to_ulid.php`
- `2026_06_22_021639_add_user_id_to_training_sessions_table.php`
- `2026_06_22_021640_add_invitation_fields_to_users_table.php`
- `2026_06_22_024257_add_registration_metadata_to_users_table.php`
- `2026_06_22_024257_create_llm_usage_ledgers_table.php`
- `2026_06_22_024257_create_product_events_table.php`
- `2026_06_22_025222_backfill_registration_source_for_existing_users.php`
- `2026_06_22_091042_add_quota_controls_to_training_settings_table.php`
- `2026_06_22_091043_add_attribution_to_llm_usage_ledgers_table.php`
- `2026_06_22_091047_add_rate_limits_to_llm_providers_table.php`
- `2026_06_24_022415_add_diagnostics_to_llm_usage_ledgers_table.php`
- `2026_06_24_022415_add_pricing_to_llm_providers_table.php`
- `2026_06_24_022415_create_llm_budget_alerts_table.php`

截至 2026-06-22 的迁移已在 Sail MySQL 执行。本分支新增迁移已通过 SQLite 测试数据库验证，尚未单独在本地 Sail MySQL 执行。

## 最新验证结果

- Pest：247 通过，4 跳过，1333 断言
- Larastan：0 错误
- Laravel Pint：通过
- 全量 Vue/TypeScript 类型检查、ESLint 通过
- `git diff --check`：通过
- Wayfinder 已在 Sail 内重新生成，包含 LLM 用量后台路由
- Sail 前端生产构建通过；保留已知 Rolldown `INVALID_ANNOTATION` 警告
- Vite 生产构建跳过 Wayfinder 插件自动生成；路由变更后继续按规则显式运行 `sail artisan wayfinder:generate --with-form --no-interaction`。

配额设置、用量归属和 Provider 限流迁移已在本地 Sail MySQL 执行。

本地 MySQL 已执行管理员与审计迁移，审计目标 ID 已修正为 ULID 兼容类型。迁移不会自动提升历史账号；当前本地数据库有 1 个管理员账号。

已知构建警告：Rolldown 的 `INVALID_ANNOTATION` 来自 `node_modules/reka-ui/node_modules/@vueuse/core`。

## 已知问题与后续工作

- 安全分类器：LLM 主路径默认开启，需在生产环境配置 `LlmSafetyClassifier` 的降级监控。
- 在后台重新运行 `safety-v2` 与 `safety-seed-v2` 的完整真实 LLM 评估，确认通过后再激活。
- `safety_keywords` 词典当前通过命令和后台手动管理，后续可接入自动学习闭环（LLM 分类时自动建议新词）。
- 配置生产环境 Horizon 进程监控和告警。
- 审查并处理当前 Guzzle 安全公告。
- 添加过期训练会话、轮次、评估和 LLM 调用记录的保留清理。

## 新对话交接步骤

先确认当前工作树：

```bash
git status --short
git log --oneline -5
php artisan route:list --except-vendor
```

然后阅读：

- `AGENTS.md`：规则与约束
- `PROJECT-CONTEXT.md`：当前状态与后续工作

不要仅依据本文件判断当前实现是否存在或验证是否仍通过。
