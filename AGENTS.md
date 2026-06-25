# 文档职责与项目交接

| 文件                 | 角色                                                               | 类比     |
| -------------------- | ------------------------------------------------------------------ | -------- |
| `AGENTS.md`          | **怎么做**：跨对话稳定生效的规则、约束和开发规范                   | 交通法规 |
| `PROJECT-CONTEXT.md` | **做了什么、当前在哪里、接下来做什么**：随工作演进的状态与交接摘要 | 行车日志 |

- 本文件是项目规则的唯一权威来源。稳定规则不得复制到 `PROJECT-CONTEXT.md` 中形成第二份定义。
- `PROJECT-CONTEXT.md` 可以列出理解当前状态所需的关键决策摘要，但必须引用本文件，不得扩写为另一套规范。
- 若两份文件出现冲突：规则和约束以 `AGENTS.md` 为准；当前实现状态以工作树、路由和测试结果为准；`PROJECT-CONTEXT.md` 仅作交接线索。
- 在进行产品或架构决策之前，先阅读 `PROJECT-CONTEXT.md` 了解项目特定上下文。
- 将 `PROJECT-CONTEXT.md` 视为交接摘要，而非当前工作树的真相来源。在编辑前务必通过 `git status --short`、`git log --oneline -5` 和相关路由/测试命令确认当前状态。
- 在有意义的功能提交后，在同一提交或后续文档提交中更新 `PROJECT-CONTEXT.md`，使新对话能基于最新项目上下文继续。
- 更新 `AGENTS.md` 的时机是项目规范、核心架构约束或技术栈发生稳定变化；不要把阶段进度、测试快照或临时待办写入本文件。
- 不要仅因对话即将结束而机械更新交接文档。只有当前实现、验证结果、项目决策、已知问题或后续步骤发生实质变化时，才更新 `PROJECT-CONTEXT.md`。
- 不要为“完成交接”创建空提交。新对话应直接遵循本文件中的核对流程；用户无需重复粘贴完整命令清单，但可以用一句话要求先只读核对并简短确认理解。

---

# Git 提交规则（最高优先级）

- **AI 工具（包括但不限于 Claude Code、Codex、Cursor 等）不得自行执行 `git commit` 或 `git push`。**
- 只有在用户明确说「提交」「commit」「帮我提交一下」等包含明确提交意图的指令时，才可以执行提交操作。
- 用户可以要求工具 stage 文件（`git add`），但最终的 commit 必须由用户主动发起。
- 此规则的优先级高于所有其他规则和约定。

---

# 功能规划与提交拆分

- 做大模块计划时，按**需求/功能**将工作切分为多个提交，**不得按项目代码分层**（如"Models 层提交"、"Controllers 层提交"、"前端提交"等）。每个提交是一个完整的功能切片。
- 每个提交必须满足以下四个条件，缺一不可：
    1. **可测试**——能编写针对该功能切片的测试。
    2. **测试通过**——运行测试不失败。
    3. **不破坏项目**——不影响整个项目的正常构建和运行。
    4. **可单独合入**——提交可以独立合入主分支，不依赖后续提交才能正常工作。
- 计划阶段必须明确每个提交的功能边界、涉及文件和验证方式，写入计划文件。

---

# 项目开发规则

## 架构与市场定位

- 以中国国内为主要客户市场，所有功能默认以中文地区需求为基准设计和实现。
- 数据模型、配置和代码结构必须保留世界其他区域的可扩展性（如通过 `region` 字段、Provider 接口、config 配置等方式），新增地区只需添加配置和数据，无需改动核心逻辑。
- 紧急联系方式、帮助资源等地域相关内容按 `region` 分组存储，默认地区通过配置项（如 `emergency.default_region`）指定。

## 训练处理任务

- 训练目标生成、每轮安全分类、角色扮演/反馈生成和最终报告生成均为队列驱动。保持 HTTP 请求路径快速，仅在相关数据库事务提交后分发任务。
- 训练处理任务运行在由 Laravel Horizon 管理的 Redis 支持的 `training` 队列上。在 Horizon 仍作为 Worker 和监控层期间，不得将这些任务移回数据库队列。
- 队列任务必须幂等或在适当时唯一，定义有限的重试次数和超时时间，并持久化前端可渲染的显式终止失败状态。
- 每个训练任务的超时时间必须低于 Horizon Supervisor 超时，Horizon 超时低于 Redis `retry_after` 值。当前链路为：45 秒任务超时 → 60 秒 Horizon 超时 → 90 秒 Redis 重试窗口。
- 任何等待队列任务的前端必须提供处理中、成功和失败状态，并在到达终止状态后停止轮询。
- 当 Worker 被停止或运行过期代码时，处理中状态不得永久保留。为目标和报告生成提供服务端过期状态恢复和用户可见的重试控件；失败的轮次生成必须将会话恢复到可交互状态。
- 完成的训练轮次仅在角色扮演回复和结构化教练反馈都成功持久化后才计数。失败或重试的轮次不消耗配置的轮次上限。
- 每个训练会话在创建时快照 `max_rounds`。后续后台设置变更不得更改已有会话的上限。
- `composer run dev` 同时启动应用服务器、Horizon listener、Pail 和 Vite。Sail 栈包含专用的 `horizon` 服务用于异步反馈。
- 使用异步反馈的生产环境部署必须在持久进程管理器下运行 `php artisan horizon`。
- Horizon Worker 是长生命周期进程。每次部署或代码更新后使用 `php artisan horizon:terminate` 终止它们；进程管理器随后必须用新代码重启 Horizon。
- 对于专用 Sail 服务，运行 `./vendor/bin/sail exec horizon php artisan horizon:terminate` 使终止信号瞄准 Horizon 容器。
- Horizon 仪表盘和 API 路由保持在 `auth`、`verified`、`can:access-admin` 中间件边界和 `viewHorizon` Gate 之后。`viewHorizon` 必须委托统一的 `access-admin` Gate，不得维护第二套管理员判断。
- 使用 Horizon 内置的失败任务详情、重试、批量重试和删除操作，不要创建第二个失败任务管理实现。
- `horizon:snapshot` 每五分钟调度一次，超过七天的数据库失败任务记录每日清理。未经检查持久化训练状态是否仍允许安全重新执行的情况下，绝不自动重试或删除单个失败任务。

## 多轮训练

- 学员流程是对话式的：场景选择 → 关切选择 → AI 生成目标选择 → 多轮角色扮演 → 最终报告。
- 匿名访客只能浏览训练主题和场景。创建、查看、继续、停止、重试或删除训练会话必须通过已登录且邮箱已验证的学员账号。
- 公开注册保持开放，但新用户必须完成邮箱验证后才能创建或操作训练会话。公开注册用户永远不得获得管理员权限；管理员账号只能由受信任的运维命令或既有管理员授权。
- 管理员仍可创建学员并按需发送密码设置和邮箱验证邀请；管理员仅在已线下确认邮箱归属时直接标记为已验证。
- `training_sessions.user_id` 可为空以兼容历史匿名数据；新会话必须绑定当前用户。历史匿名会话不得自动归属给后续注册或受邀用户。
- 所有学员会话操作必须通过 `TrainingSessionPolicy` 校验所有权；不得恢复 Cookie、请求参数或仅凭会话 ULID 的第二套授权逻辑。管理员通过同一 Policy 的管理员前置判断查看全部会话。
- 公网注册必须同时启用专用 IP/邮箱限流、Turnstile 或同等级 CAPTCHA、一次性或高风险邮箱域名控制、注册及验证邮件频率限制、每账户每日训练额度和全站 Token 预算熔断。CAPTCHA、账户额度或 Token 熔断缺失时不得部署为公开注册服务。
- 注册必须记录用户明确同意的用户协议和隐私政策版本；协议或政策版本变化时不得静默覆盖历史同意记录。
- 注册来源、首触 UTM 和关键转化事件可以用于产品分析，但不得在分析事件中记录学员消息、完整 Prompt、模型原始输出、凭证或其他敏感正文。
- 学员控制何时停止，同时达到会话配置的最大完成轮数后自动结束训练并生成报告。
- 角色扮演回复和教练反馈在视觉和结构上分离。每完成一轮存储学员消息、角色扮演回复、综合分、维度分、优势、改进点和下一步提示。
- 每条学员消息运行安全分类。紧急内容立即停止角色扮演并进入显式的 `safety_hold` 终止状态，不消耗轮次。
- 学员提交消息后先持久化 `safety_processing` 轮次并异步分类；分类通过后才进入角色扮演/反馈生成。安全分类任务必须在提交前后重新校验会话和轮次状态，过期结果不得覆盖已变化状态。
- 轮次独立持久化为 `training_rounds` 记录。不要将对话历史合并到 `training_sessions` 的单个 JSON 列中。

## 安全分类器

- 安全分类采用三层架构：LLM 语义分类（主路径）→ `safety_keywords` 表关键词匹配（兜底）→ `TrainingSafetyClassifier::URGENT_PATTERNS` 硬编码常量（最终兜底）。
- LLM 安全分类通过 `LlmSafetyClassifier` 调用，其 Prompt 模板以 `safety` 类型存储在 `prompt_templates` 表中，走统一的生命周期管理。
- 分类结果三态：`normal`（正常）、`flagged`（标记继续，不停止训练）、`urgent`（立即 `safety_hold` 终止）。
- `flagged` 消息正常送入 LLM 生成角色扮演和反馈，但会在前端显示温和提示，并在后台会话详情中标记。
- `urgent` 消息必须持久化为状态为 `safety_hold` 的 `training_rounds` 记录，用于后台审查；该记录不计入完成轮数。
- `safety_keywords` 表存储关键词词典，`SafetyKeyword::getActivePatterns()` 带 30 分钟缓存。缓存更新后必须调用 `Cache::forget('safety_keywords:active')`。
- 关键词可通过后台 `/admin/safety-keywords` CRUD 管理，也可通过 `sail artisan safety:seed-keywords` 命令或后台"AI 重新生成"按钮批量生成。
- AI 关键词生成通过 `RegenerateSafetyKeywords` Job 异步投递到 `evaluations` 队列，其 Prompt 模板以 `safety_seed` 类型存储在 `prompt_templates` 表中。
- 安全关键词的 LLM 调用、模板解析、JSON 解析和持久化统一通过 `SafetyKeywordGenerator` 完成。命令、队列任务和 Prompt 评估器不得各自实现第二套生成路径。
- `FakeTrainingFeedbackGenerator` 不再包含安全分类逻辑——安全分类统一由 `ClassifyTrainingRoundSafety` 队列任务完成，反馈生成时消息已通过安全审查。
- 不要在 `FakeTrainingFeedbackGenerator` 或 `LlmTrainingFeedbackGenerator::parseFeedback()` 中实现第二套安全判断。`parseFeedback()` 的 `safety_level` 始终为 `'normal'`。

## 安全审查与申诉

- `ClassifyTrainingRoundSafety` 判定 `urgent` 时必须在同一事务中通过 `SafetyReview::firstOrCreate()` 创建 `pending_review` 状态的审查记录，`training_session_id` 唯一。不得在 Controller 或 Listener 中另行创建审查记录。
- 安全审查有四个状态：`pending_review`（待审查）→ `in_review`（审查中）→ `resolved`（已解决）或 `escalated`（已升级）。
- 审查状态变更（开始审查、更新备注、解决、升级、批准申诉、驳回申诉）必须写入 `admin_audit_logs`，对应路由审计映射在 `AuditAdminRequest` 中统一维护。
- 学员申诉必须满足：会话属于当前用户、状态为 `safety_hold`、未重复申诉（`appealed_at` 为空）、申诉理由不少于 10 字。不满足任一条件立即拒绝。
- 管理员批准申诉时必须：使用 `lockForUpdate()` 防止竞态、恢复训练会话状态为 `training` 并清空 `end_reason`/`feedback_error`、将 `safety_level` 降为 `flagged`、审查记录标记为 `resolved` + `appeal_approved`。驳回申诉必须要求填写审查备注。
- 申诉操作使用独立的 `AppealSafetyHoldController`（学员端）和 `ResolveAppealController`（管理端），不得在 `SafetyReviewController` 或 `TrainingSessionController` 中混入申诉处理逻辑。
- `SafetyReview::isAppealed()` 是判断是否已申诉的唯一入口，基于 `appealed_at !== null`。不得在 Controller 或前端直接判断 `appealed_at` 字段。
- 恢复训练后会话进入正常 `training` 状态，学员可继续按原有流程进行角色扮演。会话的 `max_rounds` 使用创建时快照值，不受恢复操作影响。

## 紧急联系方式与地区配置

- 紧急联系方式按地区分组展示，分组定义由 `config/emergency.php` 的 `display_groups` 统一控制。前端按此顺序渲染，不得硬编码分组顺序。
- 地区检测优先级：`emergency_region` Cookie → `EMERGENCY_DEFAULT_REGION` 环境变量（默认 `cn`）→ `config/emergency.default_region`。后续可接入 IP 地理位置，但不得修改此优先级顺序。
- 地区配置数据以 `region_configs` 表为准，`code` 列对应 `emergency_contacts.region` 列。新增地区只需：在 `region_configs` 插入配置 → 实现 `EmergencyContactProvider` 接口 → 在 `AppServiceProvider` 绑定 → 插入对应 `emergency_contacts` 数据。不得在核心逻辑中按地区 `match`/`switch` 分支。
- `EmergencyContactProvider` 是获取地区联系方式的统一接口。`EmergencyContactService` 通过构造函数注入 Provider，不得直接查询 `EmergencyContact` 模型。未来扩展其他国家/地区只需新增 Provider 实现并更新容器绑定。
- `RegionConfigService` 是地区检测和查询的统一入口。Controller 不得直接查询 `RegionConfig` 模型或在请求中自行解析 Cookie。
- `config/emergency.php` 是紧急联系功能的唯一配置入口。缓存 TTL、默认地区、展示分组均从此文件读取，不得在 Service 或 Controller 中硬编码这些值。

## LLM 隐私

- 绝不在 LLM 诊断日志中存储或暴露 LLM API Key、完整提示词、学员回复或原始模型输出。
- LLM 调用诊断仅可包含：提供商、模型、状态、延迟、token 计数和脱敏错误分类。
- 所有生产 LLM 调用必须经过统一的全站 Token 预算守卫并写入不含提示词正文的用量台账。预算耗尽时停止上游调用并进入既有的确定性本地兜底路径。
- 当提供商配置、传输或结构化输出验证失败时，始终将确定性本地反馈生成器作为兜底方案。
- 绝不要将已保存的 LLM API Key 返回给前端。保存后凭证输入框保持为空，仅暴露安全的脱敏预览。
- 提供商连接测试必须使用最后保存的 API Key、Base URL 和模型。不得将未保存的凭证或配置修改作为测试请求的一部分发送。
- 提供商连接测试保持在 `auth`、`verified`、`can:access-admin` 中间件边界之后，对端点进行限流，并复用已配置的提供商客户端而非实现单独的传输路径。
- 连接测试响应必须始终包含非空、用户安全的消息和脱敏错误代码。不得暴露上游响应体、凭证或异常消息，不得为健康检查创建常规 `llm_calls` 诊断记录。
- 连接测试的 token 预算必须足够大，使推理模型能返回可见的最终内容；当前健康检查使用 128 输出 token。

## Prompt 模板管理

- Prompt 模板以数据库 `prompt_templates` 表为准。硬编码在 `TrainingConversationPromptBuilder::FALLBACKS` 中的常量仅作灾难回退（如首次部署、数据丢失），不得作为日常修改 Prompt 的途径。
- 当前类型：`goals` / `round` / `report` / `safety` / `safety_seed`。每个类型同时只有一个激活模板（`is_active = true`）。通过 `PromptTemplate::markAsActive()` 激活新版本时，同类型其他模板自动停用。
- `App\PromptType` Enum 是 Prompt 类型值、中文标签和版本前缀的唯一真相源。不得在 `PromptTemplate`、`PromptTestCase`、Controller 或其他类中重新声明 `TYPE_*` 兼容常量、类型数组或标签映射。
- 类型相关领域方法优先接收 `PromptType`，只在写入数据库字符串字段、查询字段或序列化边界时使用 `$promptType->value`。
- Prompt 模板版本不可原地覆盖。编辑保存必须创建自动递增的新草稿版本，原版本保持不变。
- 草稿必须完整通过至少一个真实 LLM 评估批次后才能激活。本地生成器评估仅用于结构和规则基线，不得解锁激活。
- 模板评估必须绑定明确的 `prompt_template_id`，不得通过临时切换全局激活模板来测试草稿。
- Prompt 评估任务运行在 Horizon 管理的 Redis `evaluations` 队列，避免占用用户训练的 `training` Worker。
- 每种 Prompt 类型通过一个实现 `PromptTypeEvaluator` 的 Evaluator 定义生成与验证逻辑，并通过 `PromptTypeEvaluatorRegistry` 解析。新增类型时必须新增 Enum case、Evaluator、注册项和测试案例；不得在 Command 或 Runner 中恢复按类型分支的 `match`。
- `PromptEvaluationRunner` 是命令行和队列任务执行、验证、持久化评估结果及更新批次统计的共同入口。`RunPromptEvaluationCase` 不得通过 `Artisan::call()` 间接调用 `prompt:evaluate`。
- 真实评估必须复用对应生产服务并显式传入待评估草稿模板；不得在 Evaluator 中复制 LLM 传输、模板解析或 JSON 解析逻辑。确定性本地基线不得调用 LLM，也不得写入生产业务表。
- 同一评估批次、测试案例和 `run_index` 的执行必须幂等，队列重试不得重复创建运行记录或累计批次计数。
- 激活模板不得归档或删除。已被训练会话或训练轮次引用、或已有后续派生版本的模板只能归档。
- 未被训练引用、没有后续版本且没有处理中评估批次的非激活模板可以永久删除；若存在已完成评估历史，删除时必须同步清理关联评估批次和运行记录，并在 UI 中明确提示清理数量。
- 仍有处理中评估批次的模板不得删除。已归档模板保持只读，不得创建新版本、运行评估或激活；恢复后方可继续操作。
- 修改 Prompt 应在后台管理页面（`/admin/prompt-templates`）进行。不要在 `FALLBACKS` 常量中编辑 Prompt 文本，除非需要更新灾难回退基线。
- 删除 `FALLBACKS` 中的条目前，必须确认数据库中存在对应类型的激活模板，否则系统会因 `match()` 未覆盖而崩溃。
- `user_prompt_template` 使用 `{context}` 占位符标记上下文注入点。运行时由 `PromptTemplate::buildUserPrompt()` 或 `TrainingConversationPromptBuilder::resolveTemplate()` 将 `{context}` 替换为 JSON 编码的训练上下文。
- 每次 LLM 调用通过 `LlmChatRequest::$promptVersion` 记录使用的 Prompt 版本，可在评估记录（`prompt_evaluation_runs`）中按版本筛选和分析效果。

## 后台授权

- `User::isAdministrator()` 和 `access-admin` Gate 是后台管理员权限的唯一判断入口。不得在 Controller、Middleware、Form Request 或 Horizon 中直接重复判断 `is_admin`。
- 所有后台管理路由必须同时使用 `auth`、`verified`、`can:access-admin` 和 `AuditAdminRequest`。个人资料与密码设置路由不属于后台管理路由。
- 所有后台写操作使用的 Form Request 必须继承 `AdminFormRequest`，不得仅判断用户是否已登录。
- 公开注册用户必须显式创建为非管理员。初始管理员由受信任的运维人员通过交互式 `sail artisan user:create-admin <邮箱> --name="<姓名>"` 创建；已有账号通过 `sail artisan user:grant-admin <邮箱>` 授予，可用 `--revoke` 撤销。
- Prompt 激活/版本操作、LLM 提供商及凭证变更、训练数据查看、Horizon 访问等后台敏感操作必须写入 `admin_audit_logs`。
- 审计日志不得保存 API Key、Prompt 完整内容、学员消息或其他敏感请求正文。凭证变更只记录是否发生修改。

## 验证

- 不要与渲染 Inertia 页面的功能测试并发运行前端生产构建。构建会覆写 Vite manifest，可能导致瞬时的手动缺失测试失败。
- 在 Vue 使用的路由变更后，运行前端类型检查之前必须重新生成 Wayfinder 输出。

## Sail 环境

- **前端生产构建必须在 Sail 容器内执行：`sail npm run build`。** 宿主机直接运行 `npm run build` 会导致 Wayfinder 插件挂起，因为 PHP 无法解析 `.env` 中的 `DB_HOST=mysql`。
- Wayfinder 路由生成同样必须在 Sail 容器内运行：`sail artisan wayfinder:generate --with-form --no-interaction`。如果必须在宿主机执行，需要绕过 MySQL 连接：`DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction`。
- Sail ARM64 容器需要 `@rolldown/binding-linux-arm64-gnu` 原生绑定（已安装至 optionalDependencies）。不要移除该依赖。
- `composer run dev` 同时启动应用服务器、Horizon listener、Pail 和 Vite；宿主机开发时使用此命令而非独立运行 `npm run dev`。
- **AI 工具（Claude Code、Codex 等）执行 Artisan 命令必须使用 `sail artisan` 而非 `php artisan`。** 应用依赖 Sail 容器内的 MySQL、Redis 等服务，宿主机直接运行 `php artisan` 可能因数据库连接或环境变量缺失而失败。

---

# 文档规范

- 项目以中文地区为主要客户，所有 `.md` 格式说明文件（包括 `AGENTS.md`、`PROJECT-CONTEXT.md`、`README.md` 及各模块说明文档）**必须以中文表述**。
- 代码注释优先使用中文；PHP DocBlock 摘要行使用中文，类型和参数描述可保留英文关键字。
- Git 提交消息使用中文。
- 仅在用户明确要求时创建文档文件。

---

# Laravel Boost 指南

以下指南由 Laravel 维护者专为本应用策划。在构建 Laravel 应用时应严格遵循这些指南，以确保最佳开发体验。

## 基础上下文

本应用是一个 Laravel 应用，以下是主要的 Laravel 生态包及版本。你需要精通所有这些包，并严格遵守对应的版本。

| 包名                           | 版本 |
| ------------------------------ | ---- |
| php                            | 8.5  |
| laravel/framework              | v13  |
| inertiajs/inertia-laravel      | v3   |
| laravel/fortify                | v1   |
| laravel/horizon                | v5   |
| laravel/prompts                | v0   |
| laravel/wayfinder              | v0   |
| larastan/larastan              | v3   |
| laravel/boost                  | v2   |
| laravel/mcp                    | v0   |
| laravel/pail                   | v1   |
| laravel/pint                   | v1   |
| laravel/sail                   | v1   |
| pestphp/pest                   | v4   |
| phpunit/phpunit                | v12  |
| @inertiajs/vue3                | v3   |
| tailwindcss                    | v4   |
| vue                            | v3   |
| @laravel/vite-plugin-wayfinder | v0   |
| eslint                         | v9   |
| prettier                       | v3   |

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

## 回复风格

- 回复简洁，聚焦重点，不必解释显而易见的细节。

---

# Laravel Boost 工具

- Laravel Boost 是一个 MCP 服务器，提供专为本应用设计的工具。优先使用 Boost 工具而非手动替代方案（如 shell 命令或文件读取）。
- 使用 `database-schema` 在编写迁移或模型之前检查表结构。
- **在本项目 Sail 环境中，始终使用以下两种方式执行只读 SQL 查询**，禁止使用 `database-query` MCP 工具（会超时）：
    ```bash
    ./vendor/bin/sail mysql <<< "SELECT * FROM users LIMIT 5;"
    echo "SELECT * FROM users LIMIT 5;" | ./vendor/bin/sail mysql
    ```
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

---

# PHP 规则

- 始终为控制结构使用花括号，即使是单行主体。
- 使用 PHP 8 构造函数属性提升：`public function __construct(public GitHub $github) { }`。除非构造函数是私有的，否则不要留空的零参数 `__construct()` 方法。
- 为所有方法参数使用显式返回类型声明和类型提示：`function isAccessible(User $user, ?string $path = null): bool`
- Enum 键使用 TitleCase：`FavoritePerson`、`BestLake`、`Monthly`。
- 优先使用 PHPDoc 块而非行内注释。仅在逻辑异常复杂时添加行内注释。
- 在 PHPDoc 块中使用数组形状类型定义。

---

# 部署

- Laravel 可通过 [Laravel Cloud](https://cloud.laravel.com/) 部署，这是部署和扩展生产 Laravel 应用的最快方式。

---

# 测试强制要求

- 每个变更必须有测试覆盖。编写新测试或更新已有测试，然后运行受影响的测试确保通过。
- 运行最少数量的测试以保证代码质量和速度。使用 `php artisan test --compact` 并指定文件名或过滤器。

---

# Inertia

- Inertia 创建全客户端渲染的 SPA，无现代 SPA 的复杂性，利用已有的服务端模式。
- 组件位于 `resources/js/pages`（除非 `vite.config.js` 另有指定）。使用 `Inertia::render()` 进行服务端路由，而非 Blade 视图。
- 必须使用 `search-docs` 获取版本特定的 Inertia 文档和最新的代码示例。
- **重要：处理 Inertia Vue 客户端模式时，激活 `inertia-vue-development` 技能。**

## Inertia v3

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

---

# 以 Laravel 的方式行事

- 使用 `php artisan make:` 命令创建新文件（如迁移、控制器、模型等）。使用 `php artisan list` 列出可用 Artisan 命令，`php artisan [command] --help` 查看参数。
- 创建通用 PHP 类时使用 `php artisan make:class`。
- 为所有 Artisan 命令传递 `--no-interaction` 以确保无需用户输入即可运行。同时传递正确的 `--options` 以确保正确行为。

## 模型创建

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

---

# Laravel Wayfinder

使用 Wayfinder 为 Laravel 路由生成 TypeScript 函数。从 `@/actions/`（控制器）或 `@/routes/`（命名路由）导入。

---

# Laravel Pint 代码格式化

- 修改任何 PHP 文件后，必须在最终确认变更前运行 `vendor/bin/pint --dirty --format agent`，确保代码符合项目期望的风格。
- 不要运行 `vendor/bin/pint --test --format agent`，直接运行 `vendor/bin/pint --format agent` 修复格式化问题。

---

# Pest

- 本项目使用 Pest 进行测试。创建测试：`php artisan make:test --pest {name}`。
- `{name}` 参数不应包含测试套件目录。使用 `php artisan make:test --pest SomeFeatureTest` 而非 `php artisan make:test --pest Feature/SomeFeatureTest`。
- 运行测试：`php artisan test --compact`，或过滤：`php artisan test --compact --filter=testName`。
- 未经批准不要删除测试。

---

# Inertia + Vue

- Vue 组件必须有单个根元素。
- **重要：处理 Inertia Vue 客户端模式时，激活 `inertia-vue-development` 技能。**
