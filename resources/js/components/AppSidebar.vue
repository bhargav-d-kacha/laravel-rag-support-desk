<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpen, CircleHelp, Inbox, Plug } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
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
import { dashboard, howItWorks } from '@/routes';
import { show as connect } from '@/routes/connect';
import { index as documents } from '@/routes/documents';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Tickets', href: dashboard(), icon: Inbox },
    { title: 'Knowledge base', href: documents(), icon: BookOpen },
    { title: 'MCP', href: connect(), icon: Plug },
    { title: 'How it works', href: howItWorks(), icon: CircleHelp },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
