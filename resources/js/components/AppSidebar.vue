<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, FileText, HeartPulse, Tag } from '@lucide/vue';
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
import { today } from '@/routes/practice';
import { index as services } from '@/routes/practice/services';
import { index as specialties } from '@/routes/practice/specialties';
import { index as texts } from '@/routes/practice/texts';
import type { NavItem } from '@/types';

const navItems: NavItem[] = [
    { title: 'Today', href: today(), icon: CalendarDays },
    { title: 'Services', href: services(), icon: Tag },
    { title: 'Specialties', href: specialties(), icon: HeartPulse },
    { title: 'Texts', href: texts(), icon: FileText },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="today()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="navItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
