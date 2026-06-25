<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Fingerprint,
    Flame,
    ShieldBan,
    Wifi,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index } from '@/routes/admin/risk-controls';

type HighUsageUser = {
    user_id: string | null;
    name: string;
    email: string | null;
    tokens: number;
    calls: number;
    cost: number;
    frozen_at: string | null;
};

type AbnormalIp = {
    ip_hash: string;
    risk_events: number;
    high_events: number;
    llm_tokens: number;
    llm_calls: number;
    latest_at: string | null;
};

type BulkDevice = {
    device_hash: string;
    accounts: number;
    frozen_accounts: number;
    latest_registered_at: string | null;
};

type RiskEvent = {
    id: string;
    type: string;
    severity: string;
    ip_hash: string | null;
    device_hash: string | null;
    occurred_at: string | null;
    user: {
        id: string;
        name: string;
        email: string;
        frozen_at: string | null;
    } | null;
};

defineProps<{
    stats: {
        events: number;
        highEvents: number;
        frozenUsers: number;
        bulkDevices: number;
    };
    highUsageUsers: HighUsageUser[];
    abnormalIps: AbnormalIp[];
    bulkDevices: BulkDevice[];
    recentEvents: RiskEvent[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '风控观察',
                href: index(),
            },
        ],
    },
});

const shortHash = (value: string | null): string =>
    value ? `${value.slice(0, 12)}…` : '—';

const formatDate = (value: string | null): string => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('zh-CN', {
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const formatNumber = (value: number): string => value.toLocaleString('zh-CN');

const severityVariant = (severity: string): 'default' | 'secondary' | 'outline' =>
    severity === 'high' ? 'default' : severity === 'medium' ? 'secondary' : 'outline';
</script>

<template>
    <Head title="风控观察" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <Heading
            title="风控观察"
            description="查看高消耗用户、异常 IP、同设备批量账户和近期风险事件。"
        />

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">
                            14 天风险事件
                        </p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.events }}
                        </p>
                    </div>
                    <AlertTriangle class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">高风险事件</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.highEvents }}
                        </p>
                    </div>
                    <Flame class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">冻结账号</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.frozenUsers }}
                        </p>
                    </div>
                    <ShieldBan class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
            <Card>
                <CardContent class="flex items-center justify-between p-4">
                    <div>
                        <p class="text-sm text-muted-foreground">批量设备</p>
                        <p class="mt-2 text-2xl font-semibold">
                            {{ stats.bulkDevices }}
                        </p>
                    </div>
                    <Fingerprint class="size-5 text-muted-foreground" />
                </CardContent>
            </Card>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>高消耗用户</CardTitle>
                </CardHeader>
                <CardContent class="overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-sm">
                        <thead class="border-b text-left">
                            <tr>
                                <th class="py-2 font-medium">用户</th>
                                <th class="py-2 font-medium">Token</th>
                                <th class="py-2 font-medium">调用</th>
                                <th class="py-2 font-medium">状态</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="user in highUsageUsers"
                                :key="user.user_id ?? user.name"
                            >
                                <td class="py-3">
                                    <p class="font-medium">{{ user.name }}</p>
                                    <p class="text-muted-foreground">
                                        {{ user.email ?? '未归属' }}
                                    </p>
                                </td>
                                <td class="py-3">
                                    {{ formatNumber(user.tokens) }}
                                </td>
                                <td class="py-3">{{ user.calls }}</td>
                                <td class="py-3">
                                    <Badge
                                        :variant="
                                            user.frozen_at
                                                ? 'default'
                                                : 'outline'
                                        "
                                    >
                                        {{ user.frozen_at ? '已冻结' : '正常' }}
                                    </Badge>
                                </td>
                            </tr>
                            <tr v-if="highUsageUsers.length === 0">
                                <td
                                    colspan="4"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    暂无用量记录。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Wifi class="size-4" />
                        异常 IP
                    </CardTitle>
                </CardHeader>
                <CardContent class="overflow-x-auto">
                    <table class="w-full min-w-[36rem] text-sm">
                        <thead class="border-b text-left">
                            <tr>
                                <th class="py-2 font-medium">IP 哈希</th>
                                <th class="py-2 font-medium">风险事件</th>
                                <th class="py-2 font-medium">LLM Token</th>
                                <th class="py-2 font-medium">最近</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="ip in abnormalIps" :key="ip.ip_hash">
                                <td class="py-3 font-mono">
                                    {{ shortHash(ip.ip_hash) }}
                                </td>
                                <td class="py-3">
                                    {{ ip.risk_events }}
                                    <span class="text-muted-foreground">
                                        / 高 {{ ip.high_events }}
                                    </span>
                                </td>
                                <td class="py-3">
                                    {{ formatNumber(ip.llm_tokens) }}
                                </td>
                                <td class="py-3">
                                    {{ formatDate(ip.latest_at) }}
                                </td>
                            </tr>
                            <tr v-if="abnormalIps.length === 0">
                                <td
                                    colspan="4"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    暂无异常 IP。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>同设备批量账户</CardTitle>
                </CardHeader>
                <CardContent class="overflow-x-auto">
                    <table class="w-full min-w-[34rem] text-sm">
                        <thead class="border-b text-left">
                            <tr>
                                <th class="py-2 font-medium">设备哈希</th>
                                <th class="py-2 font-medium">账户数</th>
                                <th class="py-2 font-medium">冻结数</th>
                                <th class="py-2 font-medium">最近注册</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="device in bulkDevices"
                                :key="device.device_hash"
                            >
                                <td class="py-3 font-mono">
                                    {{ shortHash(device.device_hash) }}
                                </td>
                                <td class="py-3">{{ device.accounts }}</td>
                                <td class="py-3">
                                    {{ device.frozen_accounts }}
                                </td>
                                <td class="py-3">
                                    {{ formatDate(device.latest_registered_at) }}
                                </td>
                            </tr>
                            <tr v-if="bulkDevices.length === 0">
                                <td
                                    colspan="4"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    暂无同设备批量账户。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>近期风险事件</CardTitle>
                </CardHeader>
                <CardContent class="overflow-x-auto">
                    <table class="w-full min-w-[40rem] text-sm">
                        <thead class="border-b text-left">
                            <tr>
                                <th class="py-2 font-medium">事件</th>
                                <th class="py-2 font-medium">用户</th>
                                <th class="py-2 font-medium">IP / 设备</th>
                                <th class="py-2 font-medium">时间</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="event in recentEvents" :key="event.id">
                                <td class="py-3">
                                    <Badge
                                        :variant="
                                            severityVariant(event.severity)
                                        "
                                    >
                                        {{ event.type }}
                                    </Badge>
                                </td>
                                <td class="py-3">
                                    <template v-if="event.user">
                                        <p>{{ event.user.name }}</p>
                                        <p class="text-muted-foreground">
                                            {{ event.user.email }}
                                        </p>
                                    </template>
                                    <span v-else class="text-muted-foreground">
                                        未归属
                                    </span>
                                </td>
                                <td class="py-3 font-mono text-xs">
                                    <p>{{ shortHash(event.ip_hash) }}</p>
                                    <p class="text-muted-foreground">
                                        {{ shortHash(event.device_hash) }}
                                    </p>
                                </td>
                                <td class="py-3">
                                    {{ formatDate(event.occurred_at) }}
                                </td>
                            </tr>
                            <tr v-if="recentEvents.length === 0">
                                <td
                                    colspan="4"
                                    class="py-8 text-center text-muted-foreground"
                                >
                                    暂无风险事件。
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </section>

        <p class="text-xs text-muted-foreground">
            反向代理或 WAF 层仍需部署独立限流策略：对注册、登录、验证码、训练创建和训练消息接口按
            IP 限速，并限制请求体大小。应用层仅作为最终兜底。
        </p>
    </div>
</template>
