# 项目交接

- 在进行产品或架构决策之前，先阅读 `project-context.md` 了解项目特定上下文。
- 将 `project-context.md` 视为交接摘要，而非当前工作树的真相来源。在编辑前务必通过 `git status --short`、`git log --oneline -5` 和相关路由/测试命令确认当前状态。
- 持久规则保留在本 `AGENTS.md` 文件中。阶段摘要、已完成模块、已知后续步骤和交接笔记保留在 `project-context.md`。
- 在有意义的功能提交后，在同一提交或后续文档提交中更新 `project-context.md`，使新对话能基于最新项目上下文继续。
- 详细框架规则（Laravel Boost 指南、PHP/Inertia/Vue 编码规范）参见 `CLAUDE.md`。

---

# 项目开发规则

## 训练处理任务

- 训练目标生成、每轮角色扮演/反馈生成和最终报告生成均为队列驱动。保持 HTTP 请求路径快速，仅在相关数据库事务提交后分发任务。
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
- Horizon 仪表盘和 API 路由保持在现有 `auth`、`verified` 中间件边界和 `viewHorizon` Gate 之后。应用目前没有角色或管理员权限模型。
- 使用 Horizon 内置的失败任务详情、重试、批量重试和删除操作，不要创建第二个失败任务管理实现。
- `horizon:snapshot` 每五分钟调度一次，超过七天的数据库失败任务记录每日清理。未经检查持久化训练状态是否仍允许安全重新执行的情况下，绝不自动重试或删除单个失败任务。

## 多轮训练

- 学员流程是对话式的：场景选择 → 关切选择 → AI 生成目标选择 → 多轮角色扮演 → 最终报告。
- 学员控制何时停止，同时达到会话配置的最大完成轮数后自动结束训练并生成报告。
- 角色扮演回复和教练反馈在视觉和结构上分离。每完成一轮存储学员消息、角色扮演回复、综合分、维度分、优势、改进点和下一步提示。
- 每条学员消息运行安全分类。紧急内容立即停止角色扮演并进入显式的 `safety_hold` 终止状态，不消耗轮次。
- 轮次独立持久化为 `training_rounds` 记录。不要将对话历史合并到 `training_sessions` 的单个 JSON 列中。

## LLM 隐私

- 绝不在 LLM 诊断日志中存储或暴露 LLM API Key、完整提示词、学员回复或原始模型输出。
- LLM 调用诊断仅可包含：提供商、模型、状态、延迟、token 计数和脱敏错误分类。
- 当提供商配置、传输或结构化输出验证失败时，始终将确定性本地反馈生成器作为兜底方案。
- 绝不要将已保存的 LLM API Key 返回给前端。保存后凭证输入框保持为空，仅暴露安全的脱敏预览。
- 提供商连接测试必须使用最后保存的 API Key、Base URL 和模型。不得将未保存的凭证或配置修改作为测试请求的一部分发送。
- 提供商连接测试保持在现有 `auth`、`verified` 中间件边界之后，对端点进行限流，并复用已配置的提供商客户端而非实现单独的传输路径。
- 连接测试响应必须始终包含非空、用户安全的消息和脱敏错误代码。不得暴露上游响应体、凭证或异常消息，不得为健康检查创建常规 `llm_calls` 诊断记录。
- 连接测试的 token 预算必须足够大，使推理模型能返回可见的最终内容；当前健康检查使用 128 输出 token。

## 后台授权

- 当前后台管理路由使用 `auth` 和 `verified` 中间件边界。在显式实现角色或权限模型之前，不得暗示基于角色或仅管理员的授权。

## 验证

- 不要与渲染 Inertia 页面的功能测试并发运行前端生产构建。构建会覆写 Vite manifest，可能导致瞬时的手动缺失测试失败。
- 在 Vue 使用的路由变更后，运行前端类型检查之前必须重新生成 Wayfinder 输出。

## Sail 环境

- **前端生产构建必须在 Sail 容器内执行：`sail npm run build`。** 宿主机直接运行 `npm run build` 会导致 Wayfinder 插件挂起，因为 PHP 无法解析 `.env` 中的 `DB_HOST=mysql`。
- Wayfinder 路由生成同样必须在 Sail 容器内运行：`sail artisan wayfinder:generate --with-form --no-interaction`。如果必须在宿主机执行，需要绕过 MySQL 连接：`DB_CONNECTION=sqlite DB_DATABASE=':memory:' php artisan wayfinder:generate --with-form --no-interaction`。
- Sail ARM64 容器需要 `@rolldown/binding-linux-arm64-gnu` 原生绑定（已安装至 optionalDependencies）。不要移除该依赖。
- `composer run dev` 同时启动应用服务器、Horizon listener、Pail 和 Vite；宿主机开发时使用此命令而非独立运行 `npm run dev`。

---

# 框架规则

详细的框架特定规则（Laravel Boost、PHP、Inertia、Vue、Pint、Pest 等编码规范）参见 `CLAUDE.md`。以下为关键要点：

- 修改 PHP 文件后运行 `vendor/bin/pint --dirty --format agent`
- 每个变更必须有测试覆盖，使用 `php artisan test --compact` 运行
- 使用 `search-docs` 查找 Laravel 生态文档后再写代码
- Laravel Boost MCP 工具优先于手动 shell 命令或文件读取
- Wayfinder 路由从 `@/routes/` 导入；Action 从 `@/actions/` 导入
