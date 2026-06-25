# PsyScenario

AI 辅助心理沟通技能训练平台。学员通过多轮角色扮演模拟真实沟通场景，系统提供逐轮教练反馈与最终训练报告，帮助提升心理沟通能力。

## 技术栈

| 类别     | 技术                                          |
| -------- | --------------------------------------------- |
| 后端     | PHP 8.5、Laravel 13                            |
| 前端     | Inertia Laravel v3、Vue 3、Tailwind CSS v4     |
| 认证     | Laravel Fortify                               |
| 队列     | Redis + Laravel Horizon v5                     |
| 数据库   | MySQL（开发/生产）、SQLite in-memory（测试）    |
| 测试     | Pest 4                                        |
| 本地环境 | Laravel Sail                                  |

## 项目演进

项目自 2026 年 6 月 13 日初始化，历经 8 个功能分支，共 81 次提交，按以下里程碑推进：

| 时间     | 分支                              | 里程碑                           |
| -------- | --------------------------------- | -------------------------------- |
| 06-13    | —                                 | 项目初始化，Laravel + Inertia 骨架 |
| 06-16    | —                                 | 匿名训练、LLM 提供商配置、场景目录 |
| 06-19    | `multi-round-training`            | 多轮角色扮演、异步 AI 反馈、Horizon 队列 |
| 06-20    | `prompt-engineering`              | Prompt 模板数据库化、版本评估系统、35 个测试案例 |
| 06-20    | `safety-classifier-v2`            | 三层安全分类架构、关键词管理后台 |
| 06-21    | —                                 | 管理员授权与审计、异步安全分类 |
| 06-22    | `invited-learners`                | 邀请制学员、公开注册、配额与 Token 预算 |
| 06-22    | `quota-budget-controls`           | LLM 用量台账、Provider 限流、紧急熔断开关 |
| 06-24    | `llm-diagnostics-analytics`       | LLM 诊断路径统一、预算阈值告警、用量分析 |
| 06-24    | `privacy-data-lifecycle`          | 训练数据导出/删除、过期清理、同意版本、内容审查权限 |
| 06-25    | `domestic-risk-controls`          | 本地算术验证码、IP/邮箱限流、风控观察、账号冻结 |
| 06-25    | `safety-hold-enhancement`         | 紧急联系方式、安全审查流程、学员申诉、地区配置 |

## 功能概览

### 多轮训练

学员通过完整的对话式流程完成一次训练：

1. **选择场景** — 浏览训练场景目录，选择感兴趣的沟通场景。
2. **选择关切** — 选择当前希望聚焦的心理关切主题。
3. **生成目标** — AI 异步生成情境化的沟通目标，学员从中选择一个继续。
4. **多轮角色扮演** — 与 AI 扮演的角色进行多轮对话，学员可随时主动停止。
5. **每轮反馈** — 每轮展示独立的角色扮演回复和教练反馈（综合分、维度分、优势、改进点、下一步提示），二者在视觉和结构上分离。
6. **最终报告** — 达到轮次上限或学员主动停止后，异步生成综合训练报告。

会话状态流转：

```
selecting_concern → selecting_goal → training → completed
                                           ↓ (紧急内容)
                                      safety_hold
```

处理中状态（`generating_goals`、`safety_processing`、`round_processing`、`report_processing`）具备过期恢复机制，前端在到达终止状态后自动停止轮询。

### 安全分类器

三层安全防护架构，保障训练过程安全：

| 层级 | 机制               | 说明                                           |
| ---- | ------------------ | ---------------------------------------------- |
| 1    | LLM 语义分类       | 主路径，语义级安全判断，能区分上下文（如"想买紫砂壶" vs "我想紫砂"） |
| 2    | 数据库关键词匹配   | LLM 不可用时的兜底方案，带 30 分钟缓存         |
| 3    | 硬编码模式常量     | `TrainingSafetyClassifier::URGENT_PATTERNS`，数据库不可用时的最终防线 |

分类结果：

- `normal` — 正常训练，消息送入 LLM 生成角色扮演和反馈。
- `flagged` — 标记提醒，训练继续但在前端显示温和提示、后台记录标记。
- `urgent` — 紧急终止，持久化 `safety_hold` 轮次记录（不计入完成轮数），创建安全审查记录。

安全关键词词典通过后台 CRUD 页面管理，支持 `sail artisan safety:seed-keywords` 命令和后台"AI 重新生成"按钮批量生成。

### 安全审查与申诉

- 紧急判定时由 `ClassifyTrainingRoundSafety` 在事务中自动创建 `SafetyReview`（`pending_review` 状态），`training_session_id` 唯一。
- 审查状态流转：`pending_review` → `in_review` → `resolved`（已解决）或 `escalated`（已升级）。
- 学员可提交误判申诉，需满足：会话归属、`safety_hold` 状态、未重复申诉、理由不少于 10 字。
- 管理员批准申诉时：`lockForUpdate()` 防竞态、恢复会话为 `training` 状态、清空 `end_reason`/`feedback_error`、降级 `safety_level` 为 `flagged`、审查记录标记 `resolved` + `appeal_approved`。
- 驳回申诉必须填写审查备注。

### 紧急联系方式

- 训练页面（含 `safety_hold` 状态）按地区分组展示紧急联系方式。
- 默认提供中国大陆地区完整数据，覆盖六个分组：

| 分组       | 示例                                 |
| ---------- | ------------------------------------ |
| 全国热线   | 12320 公共卫生热线、12338 妇女维权   |
| 心理援助   | 400-161-9995 希望 24 热线            |
| 省级热线   | 各省市心理援助中心                   |
| 本地资源   | 当地精神卫生中心                     |
| 法律援助   | 12348 法律咨询热线                   |
| 社会服务   | 12385 残疾人服务热线                 |

- 地区检测优先级：`emergency_region` Cookie → `EMERGENCY_DEFAULT_REGION` 环境变量（默认 `cn`）→ `config/emergency.default_region`。
- 通过 `EmergencyContactProvider` 接口和 `region_configs` 表支持新增其他国家/地区，无需改动核心逻辑。

### Prompt 模板管理

Prompt 模板以数据库 `prompt_templates` 表为准，`TrainingConversationPromptBuilder::FALLBACKS` 常量仅作灾难回退。

| 类型          | 说明             |
| ------------- | ---------------- |
| `goals`       | 训练目标生成     |
| `round`       | 对话轮次生成     |
| `report`      | 训练报告生成     |
| `safety`      | 安全分类         |
| `safety_seed`  | 安全关键词生成   |

模板生命周期：

```
创建/编辑草稿 → 本地结构基线评估 → 真实 LLM 评估 → 激活 → 归档（可恢复）→ 删除
```

- 编辑保存自动创建新草稿版本，不覆盖原版本。
- 同类型同时只有一个激活模板（`is_active = true`）。
- 草稿必须通过至少一个真实 LLM 评估批次后才能激活。
- 已归档模板保持只读，可恢复；未被训练引用且无后续版本的模板可永久删除。

### 后台管理

所有后台路由统一通过 `auth`、`verified`、`can:access-admin` 和 `AuditAdminRequest` 中间件保护。训练内容正文查看需额外 `review-training-content` Gate。

| 模块         | 路由前缀                      | 功能                                         |
| ------------ | ----------------------------- | -------------------------------------------- |
| 仪表盘       | `/dashboard`                  | 系统概览                                     |
| 学员管理     | `/admin/learners`             | 创建、邀请、邮箱验证、冻结/解冻              |
| 训练会话     | `/admin/training-sessions`    | 查看全部会话列表和详情（含内容权限控制）      |
| Prompt 模板  | `/admin/prompt-templates`     | 编辑、评估、激活、归档、恢复、删除            |
| Prompt 评估  | `/admin/prompt-evaluations`    | 查看评估批次和运行记录                        |
| 安全关键词   | `/admin/safety-keywords`      | CRUD、AI 批量重新生成                         |
| 安全审查     | `/admin/safety-reviews`       | 审查安全触发会话、处理申诉                    |
| 紧急联系方式 | `/admin/emergency-contacts`   | CRUD 管理                                    |
| LLM 提供商   | `/llm-providers`              | 提供商/模型管理、连接测试、设为默认           |
| 训练设置     | `/training-settings`          | 配额、轮次上限、LLM 模式                      |
| 用量控制     | `/admin/usage-controls`       | LLM 模式一键切换、释放未执行预留               |
| LLM 用量     | `/admin/llm-usage`            | 按日期/用户/模型/功能汇总用量与估算费用        |
| 风控观察     | `/admin/risk-controls`        | 高消耗用户、异常 IP 哈希、批量账户、风险事件   |
| Horizon      | `/horizon`                    | 队列监控仪表盘                                |

### 用户系统

**公开注册** — 开放注册，需完成邮箱验证，注册时同意用户协议、隐私政策、AI 使用说明和训练数据使用告知，并快照同意版本。

安全防护措施：

- 本地算术验证码（适配国内网络环境，不依赖外部 CAPTCHA 服务）
- 专用 IP/邮箱限流（注册、登录、验证码分别限流）
- 高风险一次性邮箱域名阻断
- 请求体长度限制（16KB）
- 训练消息重复内容限制
- 风险设备 Cookie 与同设备批量账户检测
- 注册来源与 UTM 追踪（不含训练内容正文）

**管理员命令：**

```bash
# 创建管理员
sail artisan user:create-admin admin@example.com --name="管理员"

# 创建含训练内容审查权限的管理员
sail artisan user:create-admin admin@example.com --name="管理员" --review-training-content

# 授予/撤销管理员
sail artisan user:grant-admin user@example.com
sail artisan user:grant-admin user@example.com --review-training-content
sail artisan user:grant-admin user@example.com --revoke
```

### LLM 用量管理

全站统一的 LLM 用量管控体系：

- **用量台账** — `llm_usage_ledgers` 记录每次调用的预估与实耗 Token、Provider、模型、耗时、错误类型、兜底类型、模型价格快照和估算金额。
- **预算体系** — 全站日/月预算 + 用户日/月额度 + 用户小时/日/月训练次数 + 最大处理中会话数。
- **阈值告警** — `llm_budget_alerts` 记录全站日/月预算 50%、80%、100% 阈值告警，按周期和阈值去重。
- **紧急开关** — 后台 `/admin/usage-controls` 一键停止真实 LLM 并释放未执行预留。
- **Provider 限流** — 每个 Provider 独立配置每分钟请求数、最大并发数，通过 `ProviderConcurrencyLimited` 任务中间件统一执行。
- **兜底保障** — LLM 调用失败或结构化输出验证失败时自动降级到确定性本地生成器。

## Artisan 命令

| 命令                                              | 用途                               |
| ------------------------------------------------- | ---------------------------------- |
| `sail artisan user:create-admin <邮箱> --name=<姓名>` | 创建管理员账号                     |
| `sail artisan user:grant-admin <邮箱> [--revoke] [--review-training-content]` | 授予/撤销管理员权限                |
| `sail artisan safety:seed-keywords [--category=] [--dry-run]` | 调用 LLM 批量生成安全关键词        |
| `sail artisan prompt:evaluate [--type=] [--live] [--regression] [--repeat=N] [--output=json]` | 运行 Prompt 评估                   |
| `sail artisan training:prune-expired`             | 清理过期训练数据（每日自动调度）   |
| `sail artisan horizon:terminate`                  | 终止 Horizon Worker（部署后执行） |

## 快速开始

### 环境要求

- [Docker](https://www.docker.com/) 或 Docker Desktop
- [Laravel Sail](https://laravel.com/docs/sail)（通过 Composer 安装）

### 安装

```bash
# 克隆项目
git clone <repo-url> psy-scenario
cd psy-scenario

# 安装 PHP 依赖
composer install

# 配置环境
cp .env.example .env
php artisan key:generate

# 启动 Sail 环境
./vendor/bin/sail up -d

# 运行数据库迁移与种子数据
sail artisan migrate --seed

# 安装前端依赖并构建
sail npm install
sail npm run build

# 创建管理员账号
sail artisan user:create-admin admin@example.com --name="管理员"
```

### 本地开发

```bash
# 一键启动开发环境（应用服务器 + Horizon + Pail + Vite）
composer run dev

# 或分别启动
sail up -d            # Docker 服务
sail npm run dev      # Vite 开发服务器
```

### 运行测试

```bash
# 运行全部测试（337 通过，4 跳过，1889 断言）
sail artisan test --compact

# 按文件名过滤
sail artisan test --compact --filter=TrainingFlowTest

# 运行 Pint 代码格式化
./vendor/bin/pint --dirty --format agent
```

## 项目结构

```
app/
├── Actions/           # 业务动作（创建学员、记录审计、恢复会话等）
├── Console/Commands/  # Artisan 命令
├── Contracts/         # 接口定义（EmergencyContactProvider、PromptTypeEvaluator 等）
├── Data/              # 数据对象（安全分类结果、关键词生成结果等）
├── Enums/             # 枚举（PromptType、LlmOperation）
├── Http/
│   ├── Controllers/   # 控制器（Admin/ 21 个、Training/ 9 个、Settings/ 3 个）
│   ├── Middleware/    # 中间件（审计、限流、采集、风控）
│   ├── Requests/      # 表单请求验证（Admin/ 子目录）
│   └── Responses/     # 自定义响应（登录、邮箱验证重定向）
├── Jobs/              # 队列任务（7 个）
│   └── Middleware/    # 任务中间件（Provider 并发限制）
├── Models/            # Eloquent 模型（22 个）
├── Policies/          # 授权策略（TrainingSessionPolicy）
├── Providers/         # 服务提供者（App、Horizon、Fortify）
└── Services/          # 服务层
    ├── Auth/          # 认证（算术验证码、注册邮箱策略）
    ├── EmergencyContact/  # 紧急联系方式（CN 实现 + 服务）
    ├── Llm/           # LLM 客户端与预算管理（6 个）
    ├── Prompt/        # Prompt 评估（5 个 Evaluator + Runner + Registry）
    ├── Risk/          # 风控
    ├── Region/        # 地区检测与查询
    └── Training/      # 训练核心逻辑（13 个）

config/
├── emergency.php      # 紧急联系方式配置（默认地区、缓存 TTL、展示分组）
├── horizon.php        # Horizon 队列配置（两个 Supervisor、超时链）
├── llm.php            # LLM 配置（超时、Token 上限、月预算）
├── training.php       # 训练配额配置（轮次、频率、额度）
├── registration.php   # 注册安全配置（限流、域名拦截、验证码）
└── risk.php           # 风控配置（设备 Cookie、请求限制）

resources/js/
├── Components/        # Vue 组件（80+ UI 组件、22 个布局组件）
├── Pages/             # Inertia 页面
│   ├── admin/         # 后台管理（11 个子目录）
│   ├── auth/          # 认证（登录、注册、忘记密码、邮箱验证等 6 个）
│   ├── training/      # 训练（场景浏览、会话列表、训练界面）
│   ├── legal/         # 法律文档（用户协议、隐私政策、AI 使用说明）
│   └── settings/      # 用户设置（资料、安全、数据管理）
├── composables/       # Vue 组合式函数
├── lib/               # 工具函数
├── actions/           # Wayfinder 生成的控制器导入
└── routes/            # Wayfinder 生成的命名路由导入

tests/
├── Feature/           # 功能测试（42 个文件，覆盖训练、安全、管理、LLM 等）
└── Unit/              # 单元测试（2 个文件）

database/
├── migrations/        # 数据库迁移（38 个）
├── factories/         # 模型工厂（9 个）
└── seeders/           # 数据填充（4 个，含 200+ 紧急联系方式、35 个评估案例）
```

## 架构要点

### 队列与 Horizon

```
training 队列 (训练任务)          evaluations 队列 (评估任务)
├─ GenerateTrainingGoals          ├─ RunPromptEvaluationCase
├─ ClassifyTrainingRoundSafety    └─ RegenerateSafetyKeywords
├─ GenerateTrainingRound
└─ GenerateTrainingReport
```

- 任务超时链：**45s 任务超时** → **60s Horizon Supervisor 超时** → **90s Redis `retry_after`**。
- 已完成轮次仅在角色扮演回复和教练反馈都成功持久化后才计数。
- 失败或重试的轮次不消耗配置的轮次上限。
- `training_sessions.max_rounds` 在会话创建时快照，后续全局设置变更不影响已有会话。
- 调度任务：`horizon:snapshot`（每 5 分钟）、`queue:prune-failed`（每日，168h 保留）、`training:prune-expired`（每日，`withoutOverlapping()`）。

### 安全分类流程

```
用户提交消息
    ↓
持久化 safety_processing 轮次
    ↓
ClassifyTrainingRoundSafety（队列任务，重新校验会话与轮次状态）
    ↓
┌─ LLM 语义分类（LlmSafetyClassifier，主路径）
│   └─ 失败 ↓
├─ 数据库关键词匹配（SafetyKeyword::getActivePatterns()，30 分钟缓存）
│   └─ 失败 ↓
└─ 硬编码模式常量（TrainingSafetyClassifier::URGENT_PATTERNS，最终兜底）
    ↓
分类结果三态：
├─ normal  → 继续训练，送入 LLM 生成角色扮演和反馈
├─ flagged → 继续训练，前端温和提示，后台标记
└─ urgent  → safety_hold 终止，创建 SafetyReview 审查记录，不消耗轮次
```

安全分类任务在提交前后重新校验会话和轮次状态，过期结果不得覆盖已变化状态。

### LLM 调用全链路

```
请求入队前：预留估算 Token（LlmUsageReservationManager）
    ↓
Provider 级别并发限制（ProviderConcurrencyLimited 中间件）
    ↓
全站/用户日额度与全站月预算检查（LlmBudgetGuard）
    ↓
真实 LLM 调用（OpenAiCompatibleClient / AnthropicClient）
    ↓
成功 → 按实际用量修正台账  失败 → 自动降级确定性本地生成器
    ↓
写入 llm_usage_ledgers（状态：succeeded / failed / fallback / retrying）
```

- 支持 OpenAI 兼容协议和 Anthropic Messages API。
- 安全分类也纳入统一台账，LLM 分类、DB 关键词兜底、硬编码兜底均可区分。
- 连接测试保持独立路径，不创建常规诊断记录，响应始终包含脱敏错误代码。

### 管理员授权与审计

```
User::isAdministrator()
    ↓
access-admin Gate（唯一管理权限判断入口）
    ↓
auth + verified + can:access-admin + AuditAdminRequest（所有后台路由）
    ↓
viewHorizon Gate（委托 access-admin，不维护第二套管理员判断）
    ↓
review-training-content Gate（额外训练内容审查权限）
    ↓
admin_audit_logs（敏感操作审计，不含 API Key、Prompt 正文、学员消息）
```

### 地区可扩展性

```
RegionConfigService（地区检测与查询统一入口）
    ↓
emergency_region Cookie → EMERGENCY_DEFAULT_REGION 环境变量 → config/emergency.default_region
    ↓
EmergencyContactProvider 接口（容器绑定解析）
    ↓
ChinaEmergencyContactProvider（当前实现）
    ↓
未来新增地区：插入 region_configs → 实现 Provider → 绑定 → 插入 emergency_contacts
```

### 关键设计决策

- **功能切片提交** — 按需求/功能切分提交，不按代码分层。每个提交可独立测试、合入，不破坏项目。
- **以中国国内市场为基准** — 默认功能以中文地区需求设计，数据模型保留世界其他区域的可扩展性（`region` 字段、Provider 接口、config 配置）。
- **队列驱动训练** — 训练目标生成、安全分类、角色扮演/反馈生成和报告生成均为队列驱动。HTTP 请求路径保持快速，仅在数据库事务提交后分发任务。
- **轮次独立持久化** — 每条消息独立存储为 `training_rounds` 记录，不将对话历史合并到 `training_sessions` 的单个 JSON 列中。
- **安全分类统一路径** — 所有安全分类统一通过 `ClassifyTrainingRoundSafety` 队列任务完成，不在反馈生成器中实现第二套安全判断。
- **Prompt 模板数据库化** — Prompt 模板以数据库为准，硬编码 `FALLBACKS` 仅作灾难回退。`PromptType` Enum 是类型值和标签的唯一真相源。
- **统一用量台账** — `llm_usage_ledgers` 是所有生产 LLM 调用的诊断与预算唯一事实表。

## 部署

项目可通过 [Laravel Cloud](https://cloud.laravel.com/) 部署。生产环境注意事项：

- 在持久进程管理器下运行 `php artisan horizon`。
- 每次部署或代码更新后执行 `php artisan horizon:terminate` 重启 Worker。
- 配置反向代理/WAF 层为注册、登录、验证码、训练创建和训练消息接口配置独立限流。
- 确保 LLM 安全分类器降级监控已就绪。
- 生产环境部署前审查并处理 Guzzle 安全公告。

## 开发规范

- 所有 `.md` 文档和 Git 提交消息使用中文。
- PHP 代码使用 Laravel Pint 格式化：`vendor/bin/pint --dirty --format agent`。
- Artisan 命令必须在 Sail 容器内执行（`sail artisan` 而非 `php artisan`）。
- 前端生产构建必须在 Sail 容器内执行（`sail npm run build`）。
- 每个变更必须有测试覆盖，运行 `sail artisan test --compact` 验证。
- AI 工具不得自行执行 `git commit` 或 `git push`，阶段文件（`git add`）可以，commit 必须由用户主动发起。
- 更多规范见 [AGENTS.md](AGENTS.md)，当前项目状态见 [PROJECT-CONTEXT.md](PROJECT-CONTEXT.md)。

## License

[GNU AGPL-3.0](LICENSE)
