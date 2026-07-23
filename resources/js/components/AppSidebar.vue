<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, FolderGit2, LayoutGrid, Users, Banknote, CreditCard } from '@lucide/vue';
import { computed } from 'vue';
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
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();

const isAdmin = computed(() => !!(page.props.auth?.user as Record<string, unknown> | null)?.is_admin);

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: isAdmin.value ? '/06062001djc/ceo/admin' : dashboard(),
        icon: LayoutGrid,
    },
]);

const adminNavItems = computed<NavItem[]>(() => {
    if (!isAdmin.value) {
return [];
}

    return [
        {
            title: 'Users',
            href: '/06062001djc/ceo/admin/users',
            icon: Users,
        },
        {
            title: 'Cash-In',
            href: '/06062001djc/ceo/admin/cash-ins',
            icon: Banknote,
        },
        {
            title: 'Card Orders',
            href: '/06062001djc/ceo/admin/card-orders',
            icon: CreditCard,
        },
    ];
});

const allNavItems = computed(() => [...mainNavItems.value, ...adminNavItems.value]);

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
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="allNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
