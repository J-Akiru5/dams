<script setup>
/**
 * Beneficiaries Index Page
 * 
 * Features:
 * - Compact, striped data table (Government Design)
 * - Search and municipality filter
 * - Eligibility status chips per row
 * - Quick actions: View, Edit, Record Assistance
 */
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { useDebounceFn } from '@vueuse/core';

const props = defineProps({
    beneficiaries: Object,
    filters: Object,
    municipalities: Array,
});

// Search and filter state
const search = ref(props.filters?.search || '');
const municipality = ref(props.filters?.municipality || '');

// Debounced search
const performSearch = useDebounceFn(() => {
    router.get(route('beneficiaries.index'), {
        search: search.value,
        municipality: municipality.value,
    }, {
        preserveState: true,
        replace: true,
    });
}, 500);

watch([search, municipality], () => {
    performSearch();
});

// Clear filters
const clearFilters = () => {
    search.value = '';
    municipality.value = '';
    router.get(route('beneficiaries.index'));
};

// Table headers
const headers = [
    { title: 'NAME', key: 'full_name', sortable: true },
    { title: 'BIRTHDATE', key: 'birthdate', sortable: true },
    { title: 'SEX', key: 'sex', sortable: true, width: '80px' },
    { title: 'BARANGAY', key: 'barangay', sortable: true },
    { title: 'MUNICIPALITY', key: 'municipality', sortable: true },
    { title: 'STATUS', key: 'eligibility', sortable: false, width: '140px' },
    { title: 'ACTIONS', key: 'actions', sortable: false, width: '140px', align: 'center' },
];

// Get eligibility chip color
const getEligibilityColor = (status) => {
    switch (status) {
        case 'ELIGIBLE': return 'success';
        case 'BLOCKED': return 'error';
        default: return 'grey';
    }
};

// Navigate to beneficiary
const viewBeneficiary = (id) => {
    router.visit(route('beneficiaries.show', id));
};

const editBeneficiary = (id) => {
    router.visit(route('beneficiaries.edit', id));
};

const recordAssistance = (id) => {
    router.visit(route('assistance.create', id));
};
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-account-group</v-icon>
                <span class="text-h6 font-weight-bold">BENEFICIARIES</span>
            </div>
        </template>

        <!-- Page Content -->
        <v-card>
            <!-- Toolbar with Search and Filters -->
            <v-card-title class="d-flex flex-wrap align-center ga-4 pa-4 bg-grey-lighten-4">
                <v-text-field
                    v-model="search"
                    prepend-inner-icon="mdi-magnify"
                    label="Search name or barangay..."
                    variant="outlined"
                    density="compact"
                    hide-details
                    clearable
                    style="max-width: 300px;"
                ></v-text-field>

                <v-select
                    v-model="municipality"
                    :items="municipalities"
                    label="Municipality"
                    variant="outlined"
                    density="compact"
                    hide-details
                    clearable
                    style="max-width: 200px;"
                ></v-select>

                <v-btn
                    v-if="search || municipality"
                    variant="text"
                    color="grey"
                    @click="clearFilters"
                >
                    Clear Filters
                </v-btn>

                <v-spacer></v-spacer>

                <v-btn
                    color="primary"
                    prepend-icon="mdi-plus"
                    :href="route('beneficiaries.create')"
                    @click.prevent="router.visit(route('beneficiaries.create'))"
                >
                    Add Beneficiary
                </v-btn>
            </v-card-title>

            <v-divider></v-divider>

            <!-- Data Table -->
            <v-data-table
                :headers="headers"
                :items="beneficiaries.data"
                :items-per-page="20"
                density="compact"
                hover
                class="elevation-0"
            >
                <!-- Name Column -->
                <template v-slot:item.full_name="{ item }">
                    <a
                        href="#"
                        class="text-primary text-decoration-none font-weight-medium"
                        @click.prevent="viewBeneficiary(item.id)"
                    >
                        {{ item.full_name }}
                    </a>
                </template>

                <!-- Sex Column -->
                <template v-slot:item.sex="{ item }">
                    <v-icon
                        :color="item.sex === 'MALE' ? 'blue' : 'pink'"
                        size="small"
                    >
                        {{ item.sex === 'MALE' ? 'mdi-gender-male' : 'mdi-gender-female' }}
                    </v-icon>
                </template>

                <!-- Eligibility Status Column -->
                <template v-slot:item.eligibility="{ item }">
                    <v-chip
                        :color="getEligibilityColor(item.eligibility.status)"
                        size="small"
                        variant="flat"
                    >
                        {{ item.eligibility.status }}
                    </v-chip>
                    <div v-if="item.eligibility.days_remaining !== null" class="text-caption text-grey">
                        {{ item.eligibility.days_remaining }} days left
                    </div>
                </template>

                <!-- Actions Column -->
                <template v-slot:item.actions="{ item }">
                    <v-btn
                        icon="mdi-eye"
                        size="small"
                        variant="text"
                        color="grey"
                        @click="viewBeneficiary(item.id)"
                        title="View"
                    ></v-btn>
                    <v-btn
                        icon="mdi-pencil"
                        size="small"
                        variant="text"
                        color="primary"
                        @click="editBeneficiary(item.id)"
                        title="Edit"
                    ></v-btn>
                    <v-btn
                        icon="mdi-cash-plus"
                        size="small"
                        variant="text"
                        :color="item.eligibility.status === 'BLOCKED' ? 'error' : 'success'"
                        @click="recordAssistance(item.id)"
                        title="Record Assistance"
                    ></v-btn>
                </template>

                <!-- Empty State -->
                <template v-slot:no-data>
                    <div class="text-center pa-8">
                        <v-icon size="64" color="grey-lighten-1">mdi-account-search</v-icon>
                        <p class="text-h6 text-grey mt-4">No beneficiaries found</p>
                        <p class="text-body-2 text-grey">Try adjusting your search or filters</p>
                    </div>
                </template>
            </v-data-table>

            <!-- Pagination Info -->
            <v-card-actions class="bg-grey-lighten-4">
                <span class="text-caption text-grey">
                    Showing {{ beneficiaries.from || 0 }} - {{ beneficiaries.to || 0 }} 
                    of {{ beneficiaries.total || 0 }} beneficiaries
                </span>
                <v-spacer></v-spacer>
                <v-pagination
                    v-if="beneficiaries.last_page > 1"
                    :length="beneficiaries.last_page"
                    :model-value="beneficiaries.current_page"
                    @update:model-value="(page) => router.get(beneficiaries.path, { ...filters, page })"
                    density="compact"
                    size="small"
                ></v-pagination>
            </v-card-actions>
        </v-card>
    </MainLayout>
</template>

<style scoped>
/* Monospace font for dates */
:deep(td:nth-child(2)) {
    font-family: 'JetBrains Mono', 'Roboto Mono', monospace;
    font-size: 0.85rem;
}
</style>
