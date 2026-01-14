<script setup>
/**
 * MainLayout.vue - Government Design System Layout
 * 
 * Features:
 * - Dark blue sidebar with navigation
 * - Top app bar with breadcrumbs
 * - Global snackbar for flash messages
 * - 15-minute session timeout warning (future)
 */
import { ref, computed, watch } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';

// Get page props
const page = usePage();

// All navigation items - some are admin-only
const allNavigationItems = [
    { title: 'Dashboard', icon: 'mdi-view-dashboard', route: 'dashboard' },
    { title: 'Beneficiaries', icon: 'mdi-account-group', route: 'beneficiaries.index' },
    { title: 'Import/Export', icon: 'mdi-file-upload', route: 'import.index' },
    { title: 'User Management', icon: 'mdi-account-cog', route: 'users.index', adminOnly: true },
    { title: 'Activity Logs', icon: 'mdi-history', route: 'activity-logs.index' },
    { title: 'Profile', icon: 'mdi-account-circle', route: 'profile.show' },
];

// Filter navigation based on user role
const navigationItems = computed(() => {
    const userRole = page.props.auth?.user?.roles?.[0]?.name || 'staff';
    return allNavigationItems.filter(item => !item.adminOnly || userRole === 'admin');
});

// Sidebar state
const drawer = ref(true);
const rail = ref(false);

// Snackbar for flash messages
const snackbar = ref(false);
const snackbarMessage = ref('');
const snackbarColor = ref('success');

// Watch for flash messages
const flash = computed(() => page.props.flash || {});

watch(flash, (newFlash) => {
    if (newFlash.success) {
        snackbarMessage.value = newFlash.success;
        snackbarColor.value = 'success';
        snackbar.value = true;
    } else if (newFlash.error) {
        snackbarMessage.value = newFlash.error;
        snackbarColor.value = 'error';
        snackbar.value = true;
    }
}, { immediate: true });

// User info
const user = computed(() => page.props.auth?.user || {});

// Logout handler
const logout = () => {
    router.post(route('logout'));
};

// Check if route is active (with error handling for missing routes)
const isActive = (routeName) => {
    try {
        return route().current(routeName) || route().current(routeName + '.*');
    } catch (e) {
        return false;
    }
};

// Safe route helper that returns '#' if route doesn't exist
const safeRoute = (routeName, params = null) => {
    try {
        return params ? route(routeName, params) : route(routeName);
    } catch (e) {
        console.warn(`Route '${routeName}' not found`);
        return '#';
    }
};

// Safe navigate
const safeNavigate = (routeName) => {
    try {
        router.visit(route(routeName));
    } catch (e) {
        console.warn(`Cannot navigate to route '${routeName}'`);
    }
};
</script>

<template>
    <v-app>
        <!-- Sidebar Navigation -->
        <v-navigation-drawer
            v-model="drawer"
            :rail="rail"
            permanent
            color="#1565C0"
            dark
        >
            <!-- Logo/Brand -->
            <v-list-item
                class="py-4"
                :prepend-icon="rail ? 'mdi-bank' : undefined"
                @click="rail = !rail"
            >
                <template v-if="!rail">
                    <v-list-item-title class="text-h6 font-weight-bold">
                        DAMS
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-caption">
                        2nd District Office
                    </v-list-item-subtitle>
                </template>
            </v-list-item>

            <v-divider color="white" class="opacity-25"></v-divider>

            <!-- Navigation Links -->
            <v-list nav density="compact">
                <v-list-item
                    v-for="item in navigationItems"
                    :key="item.route"
                    :prepend-icon="item.icon"
                    :title="item.title"
                    :active="isActive(item.route)"
                    :href="safeRoute(item.route)"
                    @click.prevent="safeNavigate(item.route)"
                    color="white"
                    active-class="bg-blue-darken-3"
                ></v-list-item>
            </v-list>

            <template v-slot:append>
                <v-divider color="white" class="opacity-25"></v-divider>
                <v-list nav density="compact">
                    <v-list-item
                        prepend-icon="mdi-account-circle"
                        :title="user.name"
                        :subtitle="user.email"
                        :href="route('profile.show')"
                        @click.prevent="router.visit(route('profile.show'))"
                    ></v-list-item>
                    <v-list-item
                        prepend-icon="mdi-logout"
                        title="Logout"
                        @click="logout"
                        color="error"
                    ></v-list-item>
                </v-list>
            </template>
        </v-navigation-drawer>

        <!-- Top App Bar -->
        <v-app-bar flat color="white" elevation="1">
            <v-app-bar-nav-icon @click="drawer = !drawer"></v-app-bar-nav-icon>
            
            <!-- Page Title from slot -->
            <v-toolbar-title class="text-grey-darken-3">
                <slot name="header">
                    <span class="text-body-1">{{ page.props.title || 'DAMS' }}</span>
                </slot>
            </v-toolbar-title>

            <v-spacer></v-spacer>

            <!-- User Menu -->
            <v-menu>
                <template v-slot:activator="{ props }">
                    <v-btn
                        v-bind="props"
                        variant="text"
                        color="grey-darken-1"
                    >
                        <v-icon left>mdi-account-circle</v-icon>
                        <span class="ml-2 d-none d-sm-inline">{{ user.name }}</span>
                        <v-icon right>mdi-chevron-down</v-icon>
                    </v-btn>
                </template>
                <v-list>
                    <v-list-item
                        prepend-icon="mdi-account"
                        title="Profile"
                        :href="route('profile.show')"
                        @click.prevent="router.visit(route('profile.show'))"
                    ></v-list-item>
                    <v-divider></v-divider>
                    <v-list-item
                        prepend-icon="mdi-logout"
                        title="Logout"
                        @click="logout"
                    ></v-list-item>
                </v-list>
            </v-menu>
        </v-app-bar>

        <!-- Main Content -->
        <v-main class="bg-grey-lighten-4">
            <v-container fluid class="pa-6">
                <slot></slot>
            </v-container>
        </v-main>

        <!-- Flash Message Snackbar -->
        <v-snackbar
            v-model="snackbar"
            :color="snackbarColor"
            :timeout="4000"
            location="top right"
        >
            {{ snackbarMessage }}
            <template v-slot:actions>
                <v-btn
                    variant="text"
                    @click="snackbar = false"
                >
                    Close
                </v-btn>
            </template>
        </v-snackbar>
    </v-app>
</template>

<style scoped>
/* Ensure proper sidebar styling */
:deep(.v-navigation-drawer) {
    border-right: none !important;
}
</style>
