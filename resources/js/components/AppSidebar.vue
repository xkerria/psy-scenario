<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    Bot,
    ChartColumn,
    Coins,
    FileText,
    FlaskConical,
    FolderGit2,
    Gauge,
    LayoutGrid,
    MessagesSquare,
    Phone,
    Settings2,
    ShieldCheck,
    ShieldAlert,
    Users,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, queueMonitor } from '@/routes';
import { index as learnersIndex } from '@/routes/admin/learners';
import { index as llmUsageIndex } from '@/routes/admin/llm-usage';
import { index as promptEvaluationsIndex } from '@/routes/admin/prompt-evaluations';
import { index as promptTemplatesIndex } from '@/routes/admin/prompt-templates';
import { index as safetyKeywordsIndex } from '@/routes/admin/safety-keywords';
import { index as emergencyContactsIndex } from '@/routes/admin/emergency-contacts';
import { index as riskControlsIndex } from '@/routes/admin/risk-controls';
import { index as safetyReviewsIndex } from '@/routes/admin/safety-reviews';
import { index as trainingSessionsIndex } from '@/routes/admin/training-sessions';
import { edit as usageControlsEdit } from '@/routes/admin/usage-controls';
import { index as llmProvidersIndex } from '@/routes/llm-providers';
import { index as learnerSessionsIndex } from '@/routes/training/sessions';
import { edit as trainingSettingsEdit } from '@/routes/training-settings';
import type { NavItem } from '@/types';

const page = usePage();

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: '训练会话',
        href: trainingSessionsIndex(),
        icon: MessagesSquare,
    },
    {
        title: '学员管理',
        href: learnersIndex(),
        icon: Users,
    },
    {
        title: 'LLM Providers',
        href: llmProvidersIndex(),
        icon: Bot,
    },
    {
        title: '训练设置',
        href: trainingSettingsEdit(),
        icon: Settings2,
    },
    {
        title: '配额与预算',
        href: usageControlsEdit(),
        icon: Coins,
    },
    {
        title: 'LLM 用量',
        href: llmUsageIndex(),
        icon: ChartColumn,
    },
    {
        title: 'Prompt 模板',
        href: promptTemplatesIndex(),
        icon: FileText,
    },
    {
        title: 'Prompt 评估',
        href: promptEvaluationsIndex(),
        icon: FlaskConical,
    },
    {
        title: '安全关键词',
        href: safetyKeywordsIndex(),
        icon: ShieldCheck,
    },
    {
        title: '紧急联系',
        href: emergencyContactsIndex(),
        icon: Phone,
    },
    {
        title: '风控观察',
        href: riskControlsIndex(),
        icon: ShieldAlert,
    },
    {
        title: '安全审查',
        href: safetyReviewsIndex(),
        icon: ShieldCheck,
    },
    {
        title: '队列监控',
        href: queueMonitor(),
        icon: Gauge,
    },
];

const learnerNavItems: NavItem[] = [
    {
        title: '我的训练',
        href: learnerSessionsIndex(),
        icon: MessagesSquare,
    },
];

const logoHref = page.props.auth.user.is_admin
    ? dashboard()
    : learnerSessionsIndex();

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="logoHref">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                v-if="page.props.auth.user.is_admin"
                :items="mainNavItems"
            />
            <NavMain v-else :items="learnerNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
