<script setup>
/**
 * Activity Logs Page
 * 
 * Features:
 * - View all system activity
 * - Filter by user, action, date
 * - Highlight force overrides
 */
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    activities: Object,
});

// Get action color
const getActionColor = (description) => {
    if (description?.includes('FORCE_OVERRIDE')) return 'error';
    if (description?.includes('created')) return 'success';
    if (description?.includes('updated')) return 'warning';
    if (description?.includes('deleted')) return 'error';
    return 'grey';
};

// Get action icon
const getActionIcon = (description) => {
    if (description?.includes('FORCE_OVERRIDE')) return 'mdi-alert-circle';
    if (description?.includes('created')) return 'mdi-plus-circle';
    if (description?.includes('updated')) return 'mdi-pencil-circle';
    if (description?.includes('deleted')) return 'mdi-delete-circle';
    return 'mdi-information';
};

// Format date
const formatDate = (dateStr) => {
    return new Date(dateStr).toLocaleString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

// Parse properties
const parseProperties = (props) => {
    if (!props) return null;
    try {
        return typeof props === 'string' ? JSON.parse(props) : props;
    } catch {
        return null;
    }
};
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-history</v-icon>
                <span class="text-h6 font-weight-bold">ACTIVITY LOGS</span>
            </div>
        </template>

        <v-card>
            <v-card-title class="bg-grey-lighten-4 d-flex align-center">
                <v-icon class="mr-2">mdi-shield-check</v-icon>
                System Audit Trail
                <v-spacer></v-spacer>
                <v-chip size="small" color="primary">
                    {{ activities.total }} total entries
                </v-chip>
            </v-card-title>

            <v-list lines="three">
                <template v-for="(activity, index) in activities.data" :key="activity.id">
                    <v-list-item
                        :class="activity.description?.includes('FORCE_OVERRIDE') ? 'bg-red-lighten-5' : ''"
                    >
                        <template v-slot:prepend>
                            <v-avatar :color="getActionColor(activity.description)" size="40">
                                <v-icon color="white" size="20">
                                    {{ getActionIcon(activity.description) }}
                                </v-icon>
                            </v-avatar>
                        </template>

                        <v-list-item-title class="font-weight-medium">
                            {{ activity.description }}
                            <v-chip
                                v-if="activity.description?.includes('FORCE_OVERRIDE')"
                                size="x-small"
                                color="error"
                                class="ml-2"
                            >
                                AUDIT FLAG
                            </v-chip>
                        </v-list-item-title>

                        <v-list-item-subtitle>
                            <div class="d-flex align-center ga-4 mt-1">
                                <span>
                                    <v-icon size="14" class="mr-1">mdi-account</v-icon>
                                    {{ activity.causer?.name || 'System' }}
                                </span>
                                <span>
                                    <v-icon size="14" class="mr-1">mdi-clock</v-icon>
                                    {{ formatDate(activity.created_at) }}
                                </span>
                                <span v-if="activity.subject_type">
                                    <v-icon size="14" class="mr-1">mdi-folder</v-icon>
                                    {{ activity.subject_type?.split('\\').pop() }} #{{ activity.subject_id }}
                                </span>
                            </div>
                        </v-list-item-subtitle>

                        <!-- Show properties if available -->
                        <template v-if="parseProperties(activity.properties)?.attributes">
                            <div class="mt-2">
                                <v-expansion-panels variant="accordion" density="compact">
                                    <v-expansion-panel>
                                        <v-expansion-panel-title class="text-caption">
                                            View Details
                                        </v-expansion-panel-title>
                                        <v-expansion-panel-text>
                                            <pre class="text-caption bg-grey-lighten-4 pa-2 rounded">{{ JSON.stringify(parseProperties(activity.properties), null, 2) }}</pre>
                                        </v-expansion-panel-text>
                                    </v-expansion-panel>
                                </v-expansion-panels>
                            </div>
                        </template>
                    </v-list-item>
                    <v-divider v-if="index < activities.data.length - 1"></v-divider>
                </template>
            </v-list>

            <!-- Empty State -->
            <v-card-text v-if="activities.data.length === 0" class="text-center pa-8">
                <v-icon size="64" color="grey-lighten-1">mdi-history</v-icon>
                <p class="text-h6 text-grey mt-4">No activity logs yet</p>
            </v-card-text>

            <!-- Pagination -->
            <v-card-actions class="bg-grey-lighten-4" v-if="activities.last_page > 1">
                <v-spacer></v-spacer>
                <v-pagination
                    :length="activities.last_page"
                    :model-value="activities.current_page"
                    @update:model-value="(page) => router.get(route('activity-logs.index'), { page })"
                    density="compact"
                    size="small"
                ></v-pagination>
                <v-spacer></v-spacer>
            </v-card-actions>
        </v-card>
    </MainLayout>
</template>
