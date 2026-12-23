<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    Clock,
    Contact,
    FileText,
    HeartPulse,
    Megaphone,
    MessageSquare,
    ScrollText,
    Sun,
    Stethoscope,
    Tag,
    Users,
} from '@lucide/vue';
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
import { calendar, today } from '@/routes/practice';
import { index as audit } from '@/routes/practice/audit';
import { index as campaigns } from '@/routes/practice/campaigns';
import { index as complaints } from '@/routes/practice/complaints';
import { edit as hours } from '@/routes/practice/hours';
import { index as messages } from '@/routes/practice/messages';
import { index as patients } from '@/routes/practice/patients';
import { index as questionnaires } from '@/routes/practice/questionnaires';
import { index as services } from '@/routes/practice/services';
import { index as specialties } from '@/routes/practice/specialties';
import { index as staff } from '@/routes/practice/staff';
import { index as texts } from '@/routes/practice/texts';
import type { NavItem } from '@/types';

const { can } = usePage().props.auth;

const navItems: NavItem[] = [
    ...(can.patients
        ? [
              { title: 'Today', href: today(), icon: Sun },
              { title: 'Calendar', href: calendar(), icon: CalendarDays },
              { title: 'Patients', href: patients(), icon: Contact },
              { title: 'Messages', href: messages(), icon: MessageSquare },
              { title: 'Opening hours', href: hours(), icon: Clock },
          ]
        : []),
    ...(can.site
        ? [
              { title: 'Services', href: services(), icon: Tag },
              {
                  title: 'Questionnaires',
                  href: questionnaires(),
                  icon: ClipboardList,
              },
              { title: 'Complaints', href: complaints(), icon: Stethoscope },
              { title: 'Specialties', href: specialties(), icon: HeartPulse },
              { title: 'Texts', href: texts(), icon: FileText },
              { title: 'Campaigns', href: campaigns(), icon: Megaphone },
          ]
        : []),
    ...(can.staff
        ? [
              { title: 'Staff', href: staff(), icon: Users },
              { title: 'Log', href: audit(), icon: ScrollText },
          ]
        : []),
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
