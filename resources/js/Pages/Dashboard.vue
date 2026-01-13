<script setup>
/**
 * Dashboard Page
 * 
 * Features:
 * - Welcome banner
 * - Quick actions
 * - Summary statistics cards
 * - Municipality breakdown
 * - Assistance type breakdown
 * - Recent assistance logs
 * - Date range filter
 * - Export to Excel
 */
import { ref, computed, onMounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    filters: Object,
    summary: Object,
    byMunicipality: Array,
    byType: Array,
    recentLogs: Array,
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});

// Debug: Log received props
onMounted(() => {
    console.log('Dashboard props received:', {
        summary: props.summary,
        byMunicipality: props.byMunicipality,
        byType: props.byType,
        recentLogs: props.recentLogs,
    });
});

// Date filter
const startDate = ref(props.filters?.start_date || '');
const endDate = ref(props.filters?.end_date || '');

// Apply filters
const applyFilters = () => {
    router.get(route('dashboard'), {
        start_date: startDate.value,
        end_date: endDate.value,
    }, {
        preserveState: true,
    });
};

// Clear filters
const clearFilters = () => {
    startDate.value = '';
    endDate.value = '';
    router.get(route('dashboard'));
};

// Export report
const exportReport = () => {
    window.location.href = route('dashboard.export', {
        start_date: startDate.value,
        end_date: endDate.value,
    });
};

// Quick action buttons
const quickActions = [
    { 
        title: 'View Beneficiaries', 
        subtitle: 'Browse and search all registered beneficiaries',
        icon: 'mdi-account-group', 
        color: 'primary',
        route: 'beneficiaries.index' 
    },
    { 
        title: 'Register New', 
        subtitle: 'Add a new beneficiary to the system',
        icon: 'mdi-account-plus', 
        color: 'success',
        route: 'beneficiaries.create' 
    },
];

// Type colors
const typeColors = {
    'MEDICAL': 'blue',
    'BURIAL': 'grey-darken-2',
    'EDUCATIONAL': 'orange',
};

// Format currency
const formatCurrency = (value) => {
    return '₱' + parseFloat(value?.toString().replace(/,/g, '') || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
    });
};

const navigate = (routeName) => {
    router.visit(route(routeName));
};
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-view-dashboard</v-icon>
                <span class="text-h6 font-weight-bold">DASHBOARD</span>
            </div>
        </template>

        <!-- Welcome Card -->
        <v-card class="mb-6">
            <v-card-text class="pa-6">
                <div class="d-flex align-center">
                    <v-avatar color="primary" size="64" class="mr-4">
                        <v-icon size="36" color="white">mdi-account-circle</v-icon>
                    </v-avatar>
                    <div>
                        <h2 class="text-h5 font-weight-bold">Welcome, {{ user.name }}!</h2>
                        <p class="text-body-2 text-grey mb-0">
                            2nd District Assistance Management System
                        </p>
                    </div>
                </div>
            </v-card-text>
        </v-card>

        <!-- Quick Actions -->
        <div class="text-overline text-grey mb-4">QUICK ACTIONS</div>
        
        <v-row class="mb-6">
            <v-col 
                v-for="action in quickActions" 
                :key="action.route" 
                cols="12" 
                md="6"
            >
                <v-card
                    hover
                    @click="navigate(action.route)"
                    class="cursor-pointer"
                >
                    <v-card-text class="d-flex align-center pa-4">
                        <v-avatar :color="action.color" size="48" class="mr-4">
                            <v-icon size="24" color="white">{{ action.icon }}</v-icon>
                        </v-avatar>
                        <div>
                            <h3 class="text-subtitle-1 font-weight-medium">{{ action.title }}</h3>
                            <p class="text-body-2 text-grey mb-0">{{ action.subtitle }}</p>
                        </div>
                        <v-spacer></v-spacer>
                        <v-icon color="grey">mdi-chevron-right</v-icon>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- Date Range Filter -->
        <div class="text-overline text-grey mb-4">STATISTICS</div>
        
        <v-card class="mb-6">
            <v-card-text class="d-flex flex-wrap align-center ga-4">
                <v-text-field
                    v-model="startDate"
                    label="Start Date"
                    type="date"
                    variant="outlined"
                    density="compact"
                    hide-details
                    style="max-width: 180px;"
                ></v-text-field>

                <v-text-field
                    v-model="endDate"
                    label="End Date"
                    type="date"
                    variant="outlined"
                    density="compact"
                    hide-details
                    style="max-width: 180px;"
                ></v-text-field>

                <v-btn
                    color="primary"
                    variant="flat"
                    @click="applyFilters"
                    prepend-icon="mdi-filter"
                >
                    Filter
                </v-btn>

                <v-btn
                    variant="text"
                    @click="clearFilters"
                >
                    Clear
                </v-btn>

                <v-spacer></v-spacer>

                <v-btn
                    color="success"
                    variant="outlined"
                    @click="exportReport"
                    prepend-icon="mdi-microsoft-excel"
                >
                    Export to Excel
                </v-btn>
            </v-card-text>
        </v-card>

        <!-- Summary Cards -->
        <v-row class="mb-6">
            <v-col cols="12" sm="6" md="3">
                <v-card color="primary" variant="flat">
                    <v-card-text class="text-white">
                        <div class="text-overline">TOTAL BENEFICIARIES</div>
                        <div class="text-h4 font-weight-bold">{{ summary?.total_beneficiaries || 0 }}</div>
                        <div class="text-caption">Registered in system</div>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" sm="6" md="3">
                <v-card color="success" variant="flat">
                    <v-card-text class="text-white">
                        <div class="text-overline">TOTAL ASSISTANCE</div>
                        <div class="text-h4 font-weight-bold">{{ summary?.total_assistance || 0 }}</div>
                        <div class="text-caption">Transactions in period</div>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" sm="6" md="3">
                <v-card color="warning" variant="flat">
                    <v-card-text class="text-white">
                        <div class="text-overline">TOTAL DISBURSED</div>
                        <div class="text-h4 font-weight-bold">{{ formatCurrency(summary?.total_amount) }}</div>
                        <div class="text-caption">Amount in period</div>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" sm="6" md="3">
                <v-card color="info" variant="flat">
                    <v-card-text class="text-white">
                        <div class="text-overline">UNIQUE SERVED</div>
                        <div class="text-h4 font-weight-bold">{{ summary?.unique_served || 0 }}</div>
                        <div class="text-caption">Individuals in period</div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <v-row>
            <!-- By Municipality -->
            <v-col cols="12" md="6">
                <v-card>
                    <v-card-title class="text-overline bg-grey-lighten-4">
                        BY MUNICIPALITY
                    </v-card-title>
                    <v-card-text v-if="!byMunicipality?.length" class="text-center pa-8 text-grey">
                        No data for selected period
                    </v-card-text>
                    <v-list v-else density="compact">
                        <v-list-item
                            v-for="item in byMunicipality"
                            :key="item.municipality"
                        >
                            <v-list-item-title class="d-flex justify-space-between">
                                <span>{{ item.municipality }}</span>
                                <span class="font-weight-bold">{{ formatCurrency(item.total_amount) }}</span>
                            </v-list-item-title>
                            <v-list-item-subtitle>
                                {{ item.count }} transaction(s)
                            </v-list-item-subtitle>
                            <template v-slot:append>
                                <v-chip size="small" color="primary">
                                    {{ item.count }}
                                </v-chip>
                            </template>
                        </v-list-item>
                    </v-list>
                </v-card>
            </v-col>

            <!-- By Type -->
            <v-col cols="12" md="6">
                <v-card>
                    <v-card-title class="text-overline bg-grey-lighten-4">
                        BY ASSISTANCE TYPE
                    </v-card-title>
                    <v-card-text v-if="!byType?.length" class="text-center pa-8 text-grey">
                        No data for selected period
                    </v-card-text>
                    <v-list v-else density="compact">
                        <v-list-item
                            v-for="item in byType"
                            :key="item.assistance_type"
                        >
                            <template v-slot:prepend>
                                <v-avatar :color="typeColors[item.assistance_type]" size="36">
                                    <v-icon color="white" size="18">
                                        {{ item.assistance_type === 'MEDICAL' ? 'mdi-hospital-box' : 
                                           item.assistance_type === 'BURIAL' ? 'mdi-cross' : 'mdi-school' }}
                                    </v-icon>
                                </v-avatar>
                            </template>
                            <v-list-item-title class="d-flex justify-space-between">
                                <span>{{ item.assistance_type }}</span>
                                <span class="font-weight-bold">{{ formatCurrency(item.total_amount) }}</span>
                            </v-list-item-title>
                            <v-list-item-subtitle>
                                {{ item.count }} transaction(s)
                            </v-list-item-subtitle>
                        </v-list-item>
                    </v-list>
                </v-card>
            </v-col>
        </v-row>

        <!-- Recent Assistance Logs -->
        <v-card class="mt-6">
            <v-card-title class="text-overline bg-grey-lighten-4">
                RECENT ASSISTANCE LOGS
            </v-card-title>
            <v-card-text v-if="!recentLogs?.length" class="text-center pa-8 text-grey">
                No recent assistance logs
            </v-card-text>
            <v-data-table
                v-else
                :headers="[
                    { title: 'DATE', key: 'availment_date' },
                    { title: 'BENEFICIARY', key: 'beneficiary_name' },
                    { title: 'TYPE', key: 'assistance_type' },
                    { title: 'AMOUNT', key: 'amount' },
                    { title: 'RECORDED BY', key: 'created_by' },
                ]"
                :items="recentLogs"
                density="compact"
                hover
            >
                <template v-slot:item.amount="{ item }">
                    ₱{{ item.amount }}
                </template>
                <template v-slot:item.assistance_type="{ item }">
                    <v-chip
                        :color="typeColors[item.assistance_type]"
                        size="small"
                        variant="flat"
                    >
                        {{ item.assistance_type }}
                    </v-chip>
                </template>
            </v-data-table>
        </v-card>
    </MainLayout>
</template>

<style scoped>
.cursor-pointer {
    cursor: pointer;
}
</style>
