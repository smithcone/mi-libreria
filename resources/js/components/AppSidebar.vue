<!-- 
    AppSidebar.vue
    
    Componente de barra lateral (sidebar) con navegación adaptativa según roles.
    
    Funcionalidad:
    - Muestra menú diferente según el rol del usuario
    - Usuarios regulares: dashboard, carrito, préstamos, adquisiciones y reservas
    - Admin/Librarian: Menú completo de administración
    
    Características:
    - Colapsable a modo ícono
    - Navegación con Inertia (SPA)
    - Footer con enlaces útiles según rol
    - Avatar y menú de usuario
-->

<script setup lang="ts">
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

import { useCart } from '@/composables/useCart';
import { dashboard } from '@/routes';
import { type NavItem, type AppPageProps } from '@/types';

import { Link, usePage } from '@inertiajs/vue3';

import {
    BookMarked,
    BookOpen,
    Calendar,
    CalendarCheck,
    Clock,
    Folder,
    Home,
    LayoutGrid,
    Library,
    MessageSquare,
    QrCode,
    ShoppingCart,
    Users,
} from 'lucide-vue-next';

import { computed } from 'vue';


// ===============================================
// TIPOS
// ===============================================

interface Role {
    name: string;
    [key: string]: any;
}

interface User {
    roles: Role[];
    [key: string]: any;
}


// ===============================================
// DATOS DEL USUARIO
// ===============================================

const page = usePage<AppPageProps>();

const user = computed(() => page.props.auth?.user);

const userRoles = computed(() => user.value?.roles || []);


// ===============================================
// ROLES Y PERMISOS
// ===============================================

const isAdminOrLibrarian = computed(() => {
    return userRoles.value.some(
        (role: Role) =>
            role.name === 'admin' ||
            role.name === 'librarian',
    );
});


// ===============================================
// CARRITO
// ===============================================

const { count } = useCart();


// ===============================================
// MENÚ PARA USUARIO REGULAR
// ===============================================

const userNavItems = computed<NavItem[]>(() => [
    {
        title: 'Mi Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },

    {
        title: 'Mi Carrito',
        href: '/cart',
        icon: ShoppingCart,
        badge:
            count.value > 0
                ? count.value.toString()
                : undefined,
    },

    {
        title: 'Mis Préstamos',
        href: '/loans',
        icon: Clock,
    },

    {
        title: 'Mis adquisiciones',
        href: '/acquisitions',
        icon: QrCode,
    },

    {
        title: 'Mis Reservas',
        href: '/reservations',
        icon: Calendar,
    },
]);


// ===============================================
// MENÚ PARA ADMINISTRADOR / BIBLIOTECARIO
// ===============================================

const adminNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },

    {
        title: 'Categorías',
        href: '/admin/categories',
        icon: Folder,
    },

    {
        title: 'Libros',
        href: '/admin/books',
        icon: BookOpen,
    },

    {
        title: 'Usuarios',
        href: '/admin/users',
        icon: Users,
    },

    {
        title: 'Préstamos',
        href: '/admin/loans',
        icon: BookMarked,
    },

    {
        title: 'Reservas',
        href: '/admin/reservations',
        icon: CalendarCheck,
    },

    {
        title: 'Reclamaciones',
        href: '/admin/claims',
        icon: MessageSquare,
    },
]);


// ===============================================
// MENÚ ACTIVO SEGÚN ROL
// ===============================================

const mainNavItems = computed(() => {
    return isAdminOrLibrarian.value
        ? adminNavItems.value
        : userNavItems.value;
});


// ===============================================
// FOOTER PARA USUARIO
// ===============================================

const userFooterItems: NavItem[] = [
    {
        title: 'Inicio',
        href: '/welcome',
        icon: Home,
    },

    {
        title: 'Catálogo',
        href: '/books',
        icon: Library,
    },
];


// ===============================================
// FOOTER PARA ADMIN
// ===============================================

const adminFooterItems: NavItem[] = [
    {
        title: 'Home',
        href: '/welcome',
        icon: Home,
    },

    {
        title: 'Catálogo',
        href: '/books',
        icon: Library,
    },

    {
        title: 'Github Repo',
        href: 'https://github.com/MrAleexx/OpenLibrary/tree/dev',
        icon: Folder,
    },
];


// ===============================================
// FOOTER ACTIVO SEGÚN ROL
// ===============================================

const footerNavItems = computed(() => {
    return isAdminOrLibrarian.value
        ? adminFooterItems
        : userFooterItems;
});
</script>


<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
    >

        <!-- HEADER -->
        <SidebarHeader>

            <SidebarMenu>

                <SidebarMenuItem>

                    <SidebarMenuButton
                        size="lg"
                        as-child
                    >

                        <Link :href="dashboard()">

                            <div class="flex items-center gap-2">

                                <img
                                    src="/images/logos/transparente-dark.png"
                                    alt="Logo"
                                    class="block h-10 w-auto dark:hidden"
                                />

                                <img
                                    src="/images/logos/transparente-white.png"
                                    alt="Logo"
                                    class="hidden h-10 w-auto dark:block"
                                />

                            </div>

                        </Link>

                    </SidebarMenuButton>

                </SidebarMenuItem>

            </SidebarMenu>

        </SidebarHeader>


        <!-- CONTENIDO PRINCIPAL -->
        <SidebarContent>

            <NavMain
                :items="mainNavItems"
            />

        </SidebarContent>


        <!-- FOOTER -->
        <SidebarFooter>

            <NavFooter
                :items="footerNavItems"
            />

            <NavUser />

        </SidebarFooter>


        <slot />

    </Sidebar>
</template>