<script setup>
/**
 * Beneficiary Show Page (Profile View)
 * 
 * Features:
 * - Beneficiary profile with eligibility status
 * - Assistance history table
 * - Quick actions: Edit, Record Assistance
 */
import { router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    beneficiary: Object,
    eligibility: Object,
    assistanceLogs: Array,
});

// Get eligibility chip color
const getEligibilityColor = (status) => {
    switch (status) {
        case 'ELIGIBLE': return 'success';
        case 'BLOCKED': return 'error';
        default: return 'grey';
    }
};

// Format currency
const formatCurrency = (amount) => {
    return '₱' + parseFloat(amount.replace(/,/g, '')).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
    });
};

// Assistance type colors
const getTypeColor = (type) => {
    switch (type) {
        case 'MEDICAL': return 'blue';
        case 'BURIAL': return 'grey-darken-2';
        case 'EDUCATIONAL': return 'orange';
        default: return 'grey';
    }
};

// Assistance type icons
const getTypeIcon = (type) => {
    switch (type) {
        case 'MEDICAL': return 'mdi-hospital-box';
        case 'BURIAL': return 'mdi-cross';
        case 'EDUCATIONAL': return 'mdi-school';
        default: return 'mdi-cash';
    }
};

// Navigate
const editBeneficiary = () => {
    router.visit(route('beneficiaries.edit', props.beneficiary.id));
};

const recordAssistance = () => {
    router.visit(route('assistance.create', props.beneficiary.id));
};

const deleteBeneficiary = () => {
    if (confirm('Are you sure you want to delete this beneficiary? This action cannot be undone.')) {
        router.delete(route('beneficiaries.destroy', props.beneficiary.id));
    }
};
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-btn
                    icon="mdi-arrow-left"
                    variant="text"
                    size="small"
                    class="mr-2"
                    @click="router.visit(route('beneficiaries.index'))"
                ></v-btn>
                <v-icon class="mr-2">mdi-account</v-icon>
                <span class="text-h6 font-weight-bold">BENEFICIARY PROFILE</span>
            </div>
        </template>

        <v-row>
            <!-- Profile Card -->
            <v-col cols="12" md="4">
                <v-card>
                    <!-- Header with Status -->
                    <v-card-title class="d-flex align-center justify-space-between bg-grey-lighten-4">
                        <span class="text-overline">PROFILE</span>
                        <v-chip
                            :color="getEligibilityColor(eligibility.status)"
                            size="small"
                            variant="flat"
                        >
                            {{ eligibility.status }}
                        </v-chip>
                    </v-card-title>

                    <v-card-text class="pa-6">
                        <!-- Name -->
                        <div class="text-center mb-6">
                            <v-avatar color="primary" size="80" class="mb-3">
                                <v-icon size="48" color="white">
                                    {{ beneficiary.sex === 'MALE' ? 'mdi-account' : 'mdi-account-circle' }}
                                </v-icon>
                            </v-avatar>
                            <h2 class="text-h5 font-weight-bold">{{ beneficiary.full_name }}</h2>
                            <p class="text-caption text-grey">
                                {{ beneficiary.sex }} • {{ beneficiary.age }} years old
                            </p>
                        </div>

                        <v-divider class="mb-4"></v-divider>

                        <!-- Details -->
                        <v-list density="compact">
                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-icon color="grey">mdi-cake-variant</v-icon>
                                </template>
                                <v-list-item-title>Birthdate</v-list-item-title>
                                <v-list-item-subtitle>{{ beneficiary.birthdate }}</v-list-item-subtitle>
                            </v-list-item>

                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-icon color="grey">mdi-map-marker</v-icon>
                                </template>
                                <v-list-item-title>Address</v-list-item-title>
                                <v-list-item-subtitle>
                                    {{ beneficiary.barangay }}, 
                                    {{ beneficiary.municipality === 'OTHER' ? beneficiary.municipality_other : beneficiary.municipality }}
                                </v-list-item-subtitle>
                            </v-list-item>

                            <v-list-item v-if="beneficiary.contact_number">
                                <template v-slot:prepend>
                                    <v-icon color="grey">mdi-phone</v-icon>
                                </template>
                                <v-list-item-title>Contact</v-list-item-title>
                                <v-list-item-subtitle>{{ beneficiary.contact_number }}</v-list-item-subtitle>
                            </v-list-item>

                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-icon color="grey">mdi-calendar-plus</v-icon>
                                </template>
                                <v-list-item-title>Registered</v-list-item-title>
                                <v-list-item-subtitle>{{ beneficiary.created_at }}</v-list-item-subtitle>
                            </v-list-item>
                        </v-list>

                        <!-- Out of District Warning -->
                        <v-alert
                            v-if="beneficiary.is_out_of_district"
                            type="warning"
                            variant="tonal"
                            density="compact"
                            class="mt-4"
                        >
                            Outside 2nd District
                        </v-alert>
                    </v-card-text>

                    <!-- Actions -->
                    <v-card-actions class="pa-4 bg-grey-lighten-4">
                        <v-btn
                            variant="text"
                            color="error"
                            prepend-icon="mdi-delete"
                            @click="deleteBeneficiary"
                        >
                            Delete
                        </v-btn>
                        <v-spacer></v-spacer>
                        <v-btn
                            variant="outlined"
                            color="primary"
                            prepend-icon="mdi-pencil"
                            @click="editBeneficiary"
                        >
                            Edit
                        </v-btn>
                    </v-card-actions>
                </v-card>

                <!-- Eligibility Card -->
                <v-card class="mt-4">
                    <v-card-title class="text-overline bg-grey-lighten-4">
                        ELIGIBILITY STATUS
                    </v-card-title>
                    <v-card-text class="pa-4">
                        <v-alert
                            :type="eligibility.is_eligible ? 'success' : 'error'"
                            variant="tonal"
                            prominent
                        >
                            <v-alert-title>{{ eligibility.status }}</v-alert-title>
                            <p class="mt-2 mb-0">{{ eligibility.message }}</p>
                            <template v-if="eligibility.refresh_date_formatted">
                                <v-divider class="my-3"></v-divider>
                                <div class="d-flex justify-space-between">
                                    <span>Refresh Date:</span>
                                    <strong>{{ eligibility.refresh_date_formatted }}</strong>
                                </div>
                                <div class="d-flex justify-space-between">
                                    <span>Days Remaining:</span>
                                    <strong>{{ eligibility.days_remaining }}</strong>
                                </div>
                            </template>
                        </v-alert>

                        <v-btn
                            block
                            :color="eligibility.is_eligible ? 'success' : 'error'"
                            class="mt-4"
                            prepend-icon="mdi-cash-plus"
                            @click="recordAssistance"
                        >
                            {{ eligibility.is_eligible ? 'Record Assistance' : 'Record Assistance (Override)' }}
                        </v-btn>

                        <!-- Print Certificate - uses direct URL to avoid Ziggy route issues -->
                        <v-btn
                            block
                            variant="outlined"
                            color="primary"
                            class="mt-2"
                            prepend-icon="mdi-file-certificate"
                            :href="`/beneficiaries/${beneficiary.id}/certificate`"
                        >
                            Print Certificate
                        </v-btn>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Assistance History -->
            <v-col cols="12" md="8">
                <v-card>
                    <v-card-title class="d-flex align-center justify-space-between bg-grey-lighten-4">
                        <span class="text-overline">ASSISTANCE HISTORY</span>
                        <v-chip size="small" color="primary">
                            {{ assistanceLogs.length }} record(s)
                        </v-chip>
                    </v-card-title>

                    <v-card-text v-if="assistanceLogs.length === 0" class="text-center pa-8">
                        <v-icon size="64" color="grey-lighten-1">mdi-history</v-icon>
                        <p class="text-h6 text-grey mt-4">No assistance records yet</p>
                        <p class="text-body-2 text-grey">This beneficiary has not received any assistance</p>
                    </v-card-text>

                    <v-list v-else lines="three">
                        <template v-for="(log, index) in assistanceLogs" :key="log.id">
                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-avatar :color="getTypeColor(log.assistance_type)" size="40">
                                        <v-icon color="white" size="20">
                                            {{ getTypeIcon(log.assistance_type) }}
                                        </v-icon>
                                    </v-avatar>
                                </template>

                                <v-list-item-title class="font-weight-bold">
                                    {{ log.assistance_type }} ASSISTANCE
                                </v-list-item-title>

                                <v-list-item-subtitle>
                                    <div class="d-flex align-center ga-4 mt-1">
                                        <v-chip size="x-small" color="primary" variant="flat">
                                            ₱{{ log.amount }}
                                        </v-chip>
                                        <span class="text-caption">{{ log.availment_date }}</span>
                                    </div>
                                    <div class="text-caption text-grey mt-1" v-if="log.remarks">
                                        {{ log.remarks }}
                                    </div>
                                </v-list-item-subtitle>

                                <template v-slot:append>
                                    <div class="text-right">
                                        <div class="text-caption text-grey">Recorded by</div>
                                        <div class="text-caption">{{ log.created_by }}</div>
                                    </div>
                                </template>
                            </v-list-item>
                            <v-divider v-if="index < assistanceLogs.length - 1"></v-divider>
                        </template>
                    </v-list>
                </v-card>
            </v-col>
        </v-row>
    </MainLayout>
</template>
