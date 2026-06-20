# PsyScenario 项目上下文

最后更新：2026-06-20
当前分支：`prompt-engineering`
本功能基线提交：`ed03db5 feat: 增加 LLM 提供商连接测试`

---

## 本次对话变更

### Prompt 模板数据库化：从硬编码迁移到 DB 管理

**背景**：此前三个训练阶段的 Prompt（目标生成 `dorm-goals-v1`、角色扮演 `dorm-roleplay-v1`、报告生成 `dorm-report-v1`）以 PHP HEREDOC 字符串硬编码在 `TrainingConversationPromptBuilder` 中，修改 Prompt 需要改代码、跑测试，且无法在运行时切换版本。

**实现**：

- **`prompt_templates` 表**（`database/migrations/2026_06_20_074433_create_prompt_templates_table.php`）：ULID 主键、`version`（唯一版本标识）、`type`（goals/round/report 枚举）、`system_prompt`、`user_prompt_template`（含 `{context}` 占位符）、`is_active`、时间戳。复合索引 `(type, is_active)` 加速激活模板查询
- **`PromptTemplate` 模型**（`app/Models/PromptTemplate.php`）：`activeFor($type)` 查询激活模板、`activeVersion($type)` 获取激活版本号（DB 优先 → 硬编码回退）、`fallbackVersion($type)` 返回硬编码回退版本、`buildUserPrompt(array $context)` 以 JSON 编码的上下文替换 `{context}` 占位符、`markAsActive()` 事务性地将同类型其他模板设为未激活
- **`TrainingConversationPromptBuilder` 重构**：移除 `GOALS_VERSION`/`ROUND_VERSION`/`REPORT_VERSION` 三个版本常量及内联 HEREDOC。新增 `FALLBACKS` 私有常量保存原有 Prompt 文本作为灾难回退。新增 `resolveTemplate($type)` 方法实现 DB 优先 → 硬编码回退的解析链。所有返回类型从直接调用 `new LlmChatRequest(...)` 改为先 `resolveTemplate()` 再构造，注入 `promptVersion`
- **`LlmChatRequest`** 新增 `promptVersion` 参数（`string $promptVersion = ''`），所有 LLM 调用链路记录使用的 Prompt 版本
- **`LlmTrainingConversationGenerator`** 和 **`FakeTrainingConversationGenerator`**：所有版本引用从 `TrainingConversationPromptBuilder::XXX_VERSION` 改为 `$request->promptVersion` / `PromptTemplate::activeVersion()`

**后台管理页面**：

- `GET /admin/prompt-templates` — 列表页，按类型（goals/round/report）分组展示，每行显示版本、System Prompt 预览、启用/未启用状态徽章、编辑按钮
- `GET /admin/prompt-templates/{promptTemplate}` — 编辑页，可修改版本标识、System Prompt、User Prompt 模板和启用状态。启用某模板时自动停用同类型其他模板
- `PATCH /admin/prompt-templates/{promptTemplate}` — 保存更新，通过 `UpdatePromptTemplateRequest` 验证（version 唯一、长度限制、类型约束）
- 侧边栏新增「Prompt 模板」导航项（FileText 图标），位于「训练设置」与「Prompt 评估」之间
- 使用 Wayfinder 路由函数，原生 `<textarea>` 替代不存在的 UI textarea 组件

**回退机制**：当 DB 中某类型无激活模板时（如首次部署、数据丢失），`resolveTemplate()` 回退到 `FALLBACKS` 常量中的硬编码 Prompt，版本号标记为 `dorm-*-v1`。确保系统在无 DB 数据时仍可正常运行。

**新文件**：

- `app/Models/PromptTemplate.php`
- `app/Http/Controllers/Admin/PromptTemplateController.php`
- `app/Http/Requests/Admin/UpdatePromptTemplateRequest.php`
- `database/migrations/2026_06_20_074433_create_prompt_templates_table.php`
- `database/seeders/PromptTemplateSeeder.php`
- `database/factories/PromptTemplateFactory.php`
- `resources/js/pages/admin/prompt-templates/Index.vue`
- `resources/js/pages/admin/prompt-templates/Edit.vue`
- `tests/Feature/PromptTemplateAdminTest.php`（6 个测试，覆盖 guests 拦截、index 渲染、edit 渲染、update 保存、激活互斥、回退版本）

### `--live` 模式修复：真实 LLM 评估现已可用

**问题**：`sail artisan prompt:evaluate --live --type=round` 虽然传了 `--live` 标志，但实际上从未调用真实 LLM。原因链：

1. `buildFakeTrainingSession()` 构建的会话对象缺少 `scenario` 关联
2. `PromptBuilder::round()` 尝试访问 `$session->scenario->title` → `ErrorException`（访问 null 属性）
3. `LlmTrainingConversationGenerator::round()` 的 `catch (Throwable)` 静默吞掉异常，回退到 Fake 生成器
4. 评估结果显示 PASS，耗时约 50ms，但实际跑的是 Fake 规则引擎

**修复**：`app/Console/Commands/PromptEvaluateCommand.php` 的 `buildFakeTrainingSession()` 现在：

- 从测试案例 `input.scenario_title` 和 `input.situation_prompt` 构建 `TrainingScenario` 对象，通过 `setRelation('scenario', ...)` 挂载到会话
- 从测试案例 `input.previous_rounds` 构建历史轮次集合，通过 `setRelation('rounds', ...)` 挂载，使多轮案例能携带对话上下文

**验证结果**：修复后 `--live` 模式成功调用 DeepSeek API，单案例耗时 6855ms（vs 修复前 50ms），LLM 调用诊断记录显示 `status: succeeded`，449 input / 506 output tokens。

### 之前的变更

新增了 Prompt 评估后台管理页面，并将 `.codex/project-context.md` 移至项目根目录 `PROJECT-CONTEXT.md`，实现跨工具兼容。

#### Prompt 评估管理页面

- `GET /admin/prompt-evaluations` — 测试案例列表页，按类别/Prompt 类型筛选，五个统计卡片（总案例、回归案例、通过、失败、错误），分页表格，状态徽章
- `GET /admin/prompt-evaluations/{promptTestCase}` — 案例详情页，元数据网格、输入/期望行为 JSON 展示、运行历史表格（含验证结果详情）
- 侧边栏新增「Prompt 评估」导航项（FlaskConical 图标），位于「训练设置」与「队列监控」之间
- 页面只读，无编辑/删除操作

关键文件：

- `app/Http/Controllers/Admin/PromptEvaluationController.php`
- `app/Http/Requests/Admin/IndexPromptEvaluationRequest.php`
- `resources/js/pages/admin/prompt-evaluations/Index.vue`
- `resources/js/pages/admin/prompt-evaluations/Show.vue`
- `resources/js/routes/admin/prompt-evaluations/index.ts`（Wayfinder 自动生成）

#### 构建环境重要说明

**前端生产构建必须在 Sail 容器内执行：** `sail npm run build`

原因：

1. Wayfinder 插件在构建时运行 `php artisan wayfinder:generate`，原生宿主机的 PHP 无法解析 `.env` 中的 `DB_HOST=mysql`（Sail 容器名），会导致构建永久挂起
2. Sail 容器是 ARM64 Linux，需要 `@rolldown/binding-linux-arm64-gnu` 原生绑定（已添加至 optionalDependencies）
3. 如果必须在宿主机运行 Wayfinder，使用 SQLite 绕过：

```bash
DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction
```

---

## 项目目标

PsyScenario 是一个 Laravel 13 + Inertia Vue 3 应用，用于 AI 辅助的心理沟通技能训练。

当前产品形态为对话式训练 MVP：匿名学员选择场景和心理关切，AI 生成情境化目标，学员完成有界多轮角色扮演，系统提供每轮教练指导和最终报告。

---

## 当前交接快照

### 多轮训练流程（本次对话实现）

本次对话将原来的表单式单次反馈流程替换为类 ChatGPT 的多轮训练流程：

- 系统首先展示场景选项
- 选择场景后，学员选择心理关切
- AI 生成情境化沟通目标选项
- 选择目标后，AI 总结场景、关切和目标，开始角色扮演
- 学员每条消息都会收到室友角色回复 + 独立的结构化教练反馈
- 每轮完成后包含 0–10 综合分、五个维度评分、优势、改进点和下一步提示
- 学员可主动停止；达到会话创建时快照的最大轮数后自动结束训练
- 最终报告根据完整的对话历史异步生成
- 认证后台用户可配置默认最大轮数并查看完整对话

### 生产卡处理事件诊断与修复

- 一个长期运行的队列 Worker 在代码变更后保留了旧版 `TrainingSession` 类
- `GenerateTrainingGoals` 引用了旧 Worker 中不存在的新状态常量
- 其失败回调触发了同样的过期常量，导致会话永远无法进入终止状态，前端无限轮询
- 处理中状态现在有过期机制，可变为可重试或可交互状态
- 每次部署或代码更新后必须终止并重启 Horizon Worker

### Laravel Horizon 队列层

- 队列处理从数据库驱动迁移到 Redis
- 目标生成、轮次处理和报告生成任务使用专用的 `training` 队列
- 每个任务暴露 Horizon 标签（包含训练会话/轮次 ID 和操作类型）
- Horizon 仪表盘提供吞吐量、运行时间、待处理任务和失败任务可见性
- Horizon 内置的失败任务工具提供详情查看、重试、批量重试和删除操作
- 仪表盘仅对已认证、已验证的后台用户开放
- 后台侧边栏包含队列监控入口，通过 Inertia 全页跳转至 Horizon
- Sail 启动专用的、可重启的 Horizon 容器
- 每五分钟快照一次指标，每天清理超过七天的数据库失败任务记录

### LLM 提供商连接测试

- 已认证、已验证的后台用户可测试已保存的 API Key、Base URL 和活跃模型，无需将凭证重新提交至浏览器
- 端点复用现有提供商客户端管理器，支持 OpenAI 兼容和 Anthropic 传输协议，限流为每分钟 10 次请求
- 健康检查使用固定的非敏感提示词，输出预算 128 token（确保 DeepSeek 等推理模型能返回可见的最终内容）
- 成功响应显示提供商、模型和耗时。失败仅返回安全的本地化消息和经过脱敏的错误分类
- 连接测试不创建常规 `llm_calls` 诊断记录，且绝不记录 API Key、上游响应体、提示词或原始模型输出
- 已保存的 API Key 绝不会出现在前端 props 和输入框值中。UI 仅显示脱敏预览，替换密钥需要输入新值
- Inertia 独立 HTTP 错误载荷已标准化处理（包括 JSON 字符串格式的错误响应），拒绝的提交被捕获，页面不再渲染空白错误提示或抛出未处理的 Promise 异常

---

## 技术栈

| 类别 | 技术 |
|------|------|
| 后端语言 | PHP 8.5 |
| 框架 | Laravel 13 |
| 前后端桥接 | Inertia Laravel v3 |
| 前端框架 | Vue 3 |
| CSS 框架 | Tailwind CSS v4 |
| 认证 | Laravel Fortify |
| 路由类型生成 | Laravel Wayfinder |
| 队列管理 | Laravel Horizon v5 |
| 测试框架 | Pest 4 |
| 本地运行环境 | Laravel Sail / MySQL |
| 测试数据库 | SQLite in-memory |

修改 Laravel 生态代码前，必须使用 Laravel Boost 文档搜索，详见 `AGENTS.md`。

---

## 项目决策（持久规则）

### 数据与标识

- 应用数据使用 Laravel 原生 ULID，而非自增 ID
- 对话轮次存储为独立的 `training_rounds` 记录，不使用单个 JSON 字段

### 路由与前端

- 匿名训练页面不使用后台 `AppLayout`
- 后台路由当前仅使用 `auth` 和 `verified` 边界，没有角色或权限模型
- Vue 路由调用使用 Wayfinder 导入，路径为 `@/actions` 或 `@/routes`

### LLM 集成

- LLM 提供商保持可配置，不得硬编码为单一厂商
- LLM API Key 使用加密字段类型，绝不完整展示
- LLM 诊断仅存储：提供商、模型、状态、延迟、token 计数和脱敏错误分类
- 提示词、学员回复、API Key 和原始模型输出不得写入诊断日志
- 目标、轮次和报告生成均为队列驱动，在数据库事务提交后分发
- 配置缺失、传输错误或结构化输出验证失败时，确定性本地生成器作为兜底方案
- 已保存的 LLM API Key 对浏览器只写不读；设置页面仅暴露脱敏预览
- 提供商连接测试仅基于已持久化的配置运行，使用脱敏的结构化响应，不写入常规 LLM 调用诊断

### 训练会话

- 每个会话创建时快照 `max_rounds`，后续设置变更不影响已有会话
- 一轮对话仅在角色扮演回复和教练反馈都成功持久化后才计数
- 紧急安全内容立即停止角色扮演，不消耗轮次
- 处理中状态在 `TRAINING_PROCESSING_TIMEOUT` 后过期（默认 120 秒）

### Horizon 运维

- Horizon Worker 是长生命周期进程，每次部署后必须通过 `php artisan horizon:terminate` 终止
- Laravel Horizon 监控 Redis 支持的 `training` 队列，暴露认证的失败任务重试工具并记录队列指标
- Horizon 指标每五分钟快照一次，超过七天的数据库失败任务记录每天清理

---

## 多轮训练流程

### 路由

- `GET /training`
- `POST /training/sessions`
- `GET /training/sessions/{trainingSession}`
- `PATCH /training/sessions/{trainingSession}/concern`
- `PATCH /training/sessions/{trainingSession}/goal`
- `POST /training/sessions/{trainingSession}/rounds`
- `POST /training/sessions/{trainingSession}/stop`
- `POST /training/sessions/{trainingSession}/retry`

### 会话状态

**交互中：**

- `selecting_concern` — 选择关心中
- `selecting_goal` — 选择目标中
- `training` — 训练中

**处理中：**

- `generating_goals` — 生成目标中
- `round_processing` — 轮次处理中
- `report_processing` — 报告生成中

**终止：**

- `completed` — 已完成
- `failed` — 失败
- `safety_hold` — 安全暂停

### 结束原因

- `user_stopped` — 用户主动停止
- `round_limit` — 达到轮次上限
- `safety_hold` — 安全暂停

### 后端关键文件

- `app/Models/TrainingSession.php`
- `app/Models/TrainingRound.php`
- `app/Models/TrainingSetting.php`
- `app/Models/PromptTemplate.php`
- `app/Http/Controllers/Training/TrainingSessionController.php`
- `app/Http/Controllers/Training/TrainingSessionConcernController.php`
- `app/Http/Controllers/Training/TrainingSessionGoalController.php`
- `app/Http/Controllers/Training/TrainingRoundController.php`
- `app/Http/Controllers/Training/StopTrainingSessionController.php`
- `app/Http/Controllers/Training/RetryTrainingSessionController.php`
- `app/Http/Controllers/Admin/PromptTemplateController.php`
- `app/Actions/Training/RecoverStaleTrainingSession.php`
- `app/Jobs/GenerateTrainingGoals.php`
- `app/Jobs/GenerateTrainingRound.php`
- `app/Jobs/GenerateTrainingReport.php`
- `app/Services/Training/LlmTrainingConversationGenerator.php`
- `app/Services/Training/FakeTrainingConversationGenerator.php`
- `app/Services/Training/TrainingConversationPromptBuilder.php`
- `app/Services/Training/TrainingSafetyClassifier.php`

### 前端关键文件

- `resources/js/pages/training/Index.vue`
- `resources/js/pages/training/Show.vue`

### Prompt 版本

版本由 `prompt_templates` 表管理，DB 优先、硬编码回退：

- 目标生成：`dorm-goals-v1`（默认） → 可在后台激活新版本
- 角色扮演和轮次反馈：`dorm-roleplay-v1`（默认） → 可在后台激活新版本
- 最终报告：`dorm-report-v1`（默认） → 可在后台激活新版本

每次 LLM 调用通过 `LlmChatRequest::$promptVersion` 记录使用的版本，可在评估记录中追溯。

---

## 过期处理恢复

`app/Actions/Training/RecoverStaleTrainingSession.php` 在学员查看或轮询会话时运行。

- 过期的 `generating_goals` 变为 `failed`，提供重试选项
- 过期的 `report_processing` 变为 `failed`，提供重试选项
- 过期的 `round_processing` 将处理中轮次标记为失败，将会话恢复为 `training`
- `POST /training/sessions/{trainingSession}/retry` 仅重新分发有效的失败目标或报告任务
- 失败或重试的轮次不消耗轮次配额

---

## 队列监控与失败任务

Horizon 管理 Redis 支持的 `training` 队列。

关键文件：

- `config/horizon.php`
- `config/queue.php`
- `app/Providers/HorizonServiceProvider.php`
- `app/Http/Controllers/QueueMonitorController.php`
- `compose.yaml`
- `routes/console.php`
- `tests/Feature/HorizonAccessTest.php`

行为：

- `GET /queue-monitor` 是已认证、已验证的应用级跳转，目标为 `/horizon`
- Inertia 使用 `Inertia::location()` 实现全浏览器加载，进入 Horizon 的非 Inertia 仪表盘
- Horizon 路由本身使用 `web`、`auth`、`verified` 中间件，外加 `viewHorizon` Gate
- `training` Supervisor 使用 Redis、自动均衡、2 次重试、60 秒 Worker 超时，退避延迟为 1 秒和 5 秒
- 生产环境可将 training Supervisor 扩展至 5 个进程；本地 Sail 可扩展至 3 个
- 训练任务保持独立的 2 次重试、45 秒超时和唯一任务行为
- Redis `retry_after` 保持 90 秒，安全高于 Horizon 超时
- `horizon:snapshot` 每五分钟运行一次
- `queue:prune-failed --hours=168` 每天运行，防止重叠
- Sail `horizon` 服务等待 MySQL 和 Redis 健康后启动，除非手动停止否则自动重启
- Redis 迁移前的一个历史数据库队列失败任务仍然存在，有意未进行自动重试或删除

运维命令：

```bash
./vendor/bin/sail artisan horizon:status
./vendor/bin/sail artisan queue:failed
./vendor/bin/sail artisan horizon:forget <失败任务ID>
./vendor/bin/sail exec horizon php artisan horizon:terminate
```

---

## 训练设置

路由：

- `GET /training-settings`
- `PATCH /training-settings`

关键文件：

- `app/Http/Controllers/TrainingSettingController.php`
- `app/Http/Requests/UpdateTrainingSettingRequest.php`
- `app/Models/TrainingSetting.php`
- `resources/js/pages/training-settings/Edit.vue`
- `config/training.php`

行为：

- 已认证、已验证用户可配置默认最大轮数（范围 1 至 20）
- 默认值为 5 轮
- 每个新会话将当前值复制到 `training_sessions.max_rounds`

---

## LLM 集成

- OpenAI、Gemini、Qwen、DeepSeek、Doubao 及自定义提供商使用 OpenAI 兼容的 Chat Completions
- Anthropic 使用 Messages API
- 结构化输出针对目标、轮次和报告分别进行 Schema 验证
- 无效输出或提供商失败时回退到确定性本地对话生成器
- LLM 调用日志保持隐私安全

### 提供商连接测试

路由：

- `POST /llm-providers/{llmProvider}/test-connection`

关键文件：

- `app/Actions/Llm/TestLlmProviderConnection.php`
- `app/Data/Llm/LlmConnectionTestResult.php`
- `app/Http/Controllers/TestLlmProviderConnectionController.php`
- `resources/js/pages/llm-providers/Index.vue`
- `tests/Feature/LlmProviderSettingsTest.php`

行为：

- 路由位于现有 `auth` 和 `verified` 组内，带有 `throttle:10,1` 中间件
- 测试在发送上游请求前会拒绝缺少已保存 API Key、Base URL 或模型的请求
- 健康检查通过现有 `LlmClientManager` 发送固定的 `Reply with OK only.` 请求
- 配置错误返回 HTTP 400。脱敏后的提供商或传输失败返回 HTTP 502
- 失败分类包括：认证失败、端点或模型缺失、限流、提供商故障、连接失败和无效响应
- 提供商编辑未保存时，前端阻止测试并提示用户先保存
- API Key 输入框在保存后刻意保持为空。其占位符显示已保存密钥的脱敏预览，旁边的徽章仅报告是否已保存密钥

---

## 后台管理

路由：

- `GET /admin/training-sessions`
- `GET /admin/training-sessions/{trainingSession}`
- `GET /admin/prompt-evaluations`
- `GET /admin/prompt-evaluations/{promptTestCase}`
- `GET /admin/prompt-templates`
- `GET /admin/prompt-templates/{promptTemplate}`
- `PATCH /admin/prompt-templates/{promptTemplate}`

后台列表支持按状态、场景和 ID 前缀筛选。详情页展示：

- 场景、关切和已选目标
- 已完成和最大轮数
- 完整学员和室友角色对话
- 每轮教练评分和反馈
- 最终报告
- 隐私安全的 LLM 调用诊断

Prompt 模板管理页按类型分组展示所有模板版本，支持编辑 System Prompt、User Prompt 模板和启用状态，同一类型同时只有一个启用版本。

仪表盘使用当前多轮状态集来展示处理中的计数和标签。

---

## Prompt 工程化

Prompt 质量评估已添加，用于系统化测试不同类别（正常、攻击性、危机、模糊、操控性、情绪化）和 Prompt 类型（目标生成、对话轮次、报告生成）的 Prompt 输出。

### 关键文件

- `app/Models/PromptTestCase.php` — 测试案例模型，包含类别、Prompt 类型、输入数据和期望行为
- `app/Models/PromptEvaluationRun.php` — 每次运行的评估记录，包含通过/失败状态、耗时和验证结果
- `app/Models/PromptTemplate.php` — Prompt 模板模型，DB 优先的版本管理，激活互斥
- `app/Console/Commands/PromptEvaluateCommand.php` — 批量评估的 Artisan 命令
- `app/Services/Training/TrainingConversationPromptBuilder.php` — Prompt 构建器，DB → FALLBACKS 双轨解析
- `app/Http/Controllers/Admin/PromptTemplateController.php` — 模板后台管理
- `database/seeders/PromptTestCaseSeeder.php` — 29 个初始测试案例，覆盖所有类别和 Prompt 类型
- `database/seeders/PromptTemplateSeeder.php` — 3 个初始模板（goals/round/report）
- `database/migrations/2026_06_20_074433_create_prompt_templates_table.php`
- `tests/Feature/PromptEvaluateCommandTest.php` — 6 个命令级测试
- `tests/Feature/Models/PromptTestCaseTest.php` — 4 个模型测试
- `tests/Feature/Models/PromptEvaluationRunTest.php` — 2 个模型测试
- `tests/Feature/PromptTemplateAdminTest.php` — 6 个模板管理测试

### 使用方式

```bash
# 使用假数据生成器评估所有活跃测试案例（基线）
sail artisan prompt:evaluate

# 按类型筛选
sail artisan prompt:evaluate --type=round

# 仅回归案例
sail artisan prompt:evaluate --regression

# 稳定性测试：每个案例运行 5 次
sail artisan prompt:evaluate --repeat=5 --type=round --output=json

# JSON 输出用于 CI
sail artisan prompt:evaluate --output=json > evaluation-report.json
```

### 架构

- 默认评估使用确定性 `FakeTrainingConversationGenerator` 作为零成本基线
- `--live` 标志切换为真实 LLM 评估，**前提**：已配置默认启用的 LLM 提供商（`is_default=true`、`is_enabled=true`、已填 API Key/Base URL/Model）。测试案例的 `input` 中必须包含 `scenario_title` 和 `situation_prompt` 字段
- 危机/安全类测试案例直接调用 `TrainingSafetyClassifier` 而非生成器
- 每次运行记录 `prompt_version`、`provider`、`model`、`duration_ms`、完整 `output` 和 `validation_results`
- `--repeat=N` 支持每个案例的稳定性测试，对同一输入运行 N 次后可分析分数方差
- `buildFakeTrainingSession()` 负责从测试案例 input 构建模拟会话（含 scenario 关联和历史轮次），同时服务于 Fake 和 Live 两种评估路径

---

## 数据库变更

- `database/migrations/2026_06_19_110336_create_training_rounds_table.php`
- `database/migrations/2026_06_19_110336_create_training_settings_table.php`
- `database/migrations/2026_06_19_110337_add_multi_round_fields_to_training_sessions_table.php`
- `database/migrations/2026_06_20_074433_create_prompt_templates_table.php` — Prompt 模板表，ULID 主键，version/type/system_prompt/user_prompt_template/is_active

迁移已通过 SQLite 完整验证。

---

## 测试

重要测试文件：

- `tests/Feature/TrainingFlowTest.php`
- `tests/Feature/MultiRoundTrainingFlowTest.php`
- `tests/Feature/TrainingSettingTest.php`
- `tests/Feature/LlmTrainingFeedbackTest.php`
- `tests/Feature/AdminTrainingSessionTest.php`
- `tests/Feature/DashboardTest.php`
- `tests/Feature/HorizonAccessTest.php`
- 已有认证和设置测试仍有效

最新验证结果：

- Pest：94 通过，4 跳过，441 断言
- Laravel Pint：通过
- ESLint：通过
- 前端生产构建：通过（sail npm run build，6.17s，3185 模块）
- 已知 Rolldown `INVALID_ANNOTATION` 警告仍源自 `node_modules/reka-ui/node_modules/@vueuse/core`
- Wayfinder 路由类型已通过 Sail 生成

`composer audit` 当前报告 3 个 Guzzle 包的中危安全公告（非本次变更引入）。

---

## 本地运行说明

`.env` 使用 Sail 风格的 MySQL 主机名：

- `DB_HOST=mysql`
- `DB_DATABASE=laravel`
- `DB_USERNAME=sail`
- `DB_PASSWORD=password`

启动 Sail：

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
```

Sail 栈自动启动专用的 Horizon 服务。`composer run dev` 启动 `horizon:listen` 用于代码感知的本地队列处理。

在 Sail 中修改队列代码后：

```bash
./vendor/bin/sail exec horizon php artisan horizon:terminate
```

生产环境：使用持久进程管理器运行 `php artisan horizon`，部署时运行 `php artisan horizon:terminate`。

Vue 使用的后端路由变更后：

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

---

## 建议后续工作

- 配置生产环境 Horizon 进程监控和告警通知
- 审查并解决当前 Guzzle 安全公告
- 添加 LLM 调用指标页面
- 在将后台数据视为仅管理员可访问之前，添加角色或权限授权
- ~~添加心理学或学生事务审核的 Prompt 评估用例~~（已完成：29 个案例）
- ~~添加后台 Prompt 评估管理页面~~（已完成：列表 + 详情页，只读）
- ~~Prompt 模板数据库化~~（已完成：DB 优先 + 硬编码回退 + 后台管理）
- 添加过期会话、轮次和 LLM 调用记录的保留清理

---

## 新对话检查清单

开始修改前：

```bash
git status --short
git log --oneline -5
php artisan route:list --except-vendor
```

然后阅读：

- `AGENTS.md`
- `PROJECT-CONTEXT.md`

将此文件视为交接摘要，在做出决策前确认当前工作树的状态。
