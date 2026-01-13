<script setup>
/**
 * Assistance Form Page
 * 
 * Features:
 * - Eligibility status alert (BLOCKED shows warning)
 * - Dynamic fields based on assistance type
 * - Force override with justification for blocked beneficiaries
 */
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    beneficiary: Object,
    eligibility: Object,
    assistanceTypes: Array,
});

// Form data
const form = useForm({
    assistance_type: '',
    amount: '',
    availment_date: new Date().toISOString().split('T')[0],
    remarks: '',
    // Medical fields
    hospital_name: '',
    diagnosis: '',
    // Burial fields
    deceased_name: '',
    deceased_relationship: '',
    // Educational fields
    student_name: '',
    school_name: '',
    // Override fields
    force_override: false,
    justification_remarks: '',
});

// Show override section if blocked
const isBlocked = computed(() => props.eligibility?.status === 'BLOCKED');

// Assistance type display
const typeOptions = [
    { title: 'Medical Assistance', value: 'MEDICAL', icon: 'mdi-hospital-box', color: 'blue' },
    { title: 'Burial Assistance', value: 'BURIAL', icon: 'mdi-cross', color: 'grey-darken-2' },
    { title: 'Educational Assistance', value: 'EDUCATIONAL', icon: 'mdi-school', color: 'orange' },
];

// Get selected type info
const selectedType = computed(() => {
    return typeOptions.find(t => t.value === form.assistance_type);
});

// Clear type-specific fields when type changes
watch(() => form.assistance_type, (newType) => {
    // Clear all type-specific fields
    form.hospital_name = '';
    form.diagnosis = '';
    form.deceased_name = '';
    form.deceased_relationship = '';
    form.student_name = '';
    form.school_name = '';
});

// Submit form
const submit = () => {
    form.post(route('assistance.store', props.beneficiary.id));
};

// Cancel and go back
const cancel = () => {
    router.visit(route('beneficiaries.show', props.beneficiary.id));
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
                    @click="cancel"
                ></v-btn>
                <v-icon class="mr-2">mdi-cash-plus</v-icon>
                <span class="text-h6 font-weight-bold">RECORD ASSISTANCE</span>
            </div>
        </template>

        <v-row>
            <v-col cols="12" md="8">
                <v-card>
                    <v-card-text class="pa-6">
                        <v-form @submit.prevent="submit">
                            <!-- Eligibility Alert -->
                            <v-alert
                                v-if="isBlocked"
                                type="error"
                                variant="tonal"
                                class="mb-6"
                            >
                                <v-alert-title>⚠️ BENEFICIARY IS BLOCKED</v-alert-title>
                                <p class="mb-2">{{ eligibility.message }}</p>
                                <p class="mb-0">
                                    <strong>Refresh Date:</strong> {{ eligibility.refresh_date_formatted }} 
                                    ({{ eligibility.days_remaining }} days remaining)
                                </p>
                            </v-alert>

                            <v-alert
                                v-else
                                type="success"
                                variant="tonal"
                                class="mb-6"
                            >
                                <v-alert-title>✓ ELIGIBLE FOR ASSISTANCE</v-alert-title>
                                <p class="mb-0">{{ eligibility.message }}</p>
                            </v-alert>

                            <!-- Beneficiary Info -->
                            <v-card variant="outlined" class="mb-6 pa-4">
                                <div class="d-flex align-center">
                                    <v-avatar color="primary" size="48" class="mr-4">
                                        <v-icon color="white">mdi-account</v-icon>
                                    </v-avatar>
                                    <div>
                                        <h3 class="text-h6 font-weight-bold">{{ beneficiary.full_name }}</h3>
                                        <p class="text-body-2 text-grey mb-0">
                                            {{ beneficiary.barangay }}, {{ beneficiary.municipality }}
                                        </p>
                                    </div>
                                </div>
                            </v-card>

                            <!-- Assistance Type Selection -->
                            <div class="text-overline text-grey mb-4">ASSISTANCE TYPE</div>

                            <v-row>
                                <v-col cols="12">
                                    <v-btn-toggle
                                        v-model="form.assistance_type"
                                        mandatory
                                        color="primary"
                                        class="mb-4"
                                    >
                                        <v-btn
                                            v-for="type in typeOptions"
                                            :key="type.value"
                                            :value="type.value"
                                            variant="outlined"
                                            class="px-6"
                                        >
                                            <v-icon :color="type.color" class="mr-2">{{ type.icon }}</v-icon>
                                            {{ type.title }}
                                        </v-btn>
                                    </v-btn-toggle>
                                    <div v-if="form.errors.assistance_type" class="text-error text-caption">
                                        {{ form.errors.assistance_type }}
                                    </div>
                                </v-col>
                            </v-row>

                            <!-- Core Fields -->
                            <div class="text-overline text-grey mb-4 mt-4">ASSISTANCE DETAILS</div>

                            <v-row>
                                <v-col cols="12" md="6">
                                    <v-text-field
                                        v-model="form.amount"
                                        label="Amount (₱) *"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        prefix="₱"
                                        :error-messages="form.errors.amount"
                                        required
                                    ></v-text-field>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <v-text-field
                                        v-model="form.availment_date"
                                        label="Date of Availment *"
                                        type="date"
                                        :error-messages="form.errors.availment_date"
                                        required
                                    ></v-text-field>
                                </v-col>
                            </v-row>

                            <!-- MEDICAL Fields -->
                            <template v-if="form.assistance_type === 'MEDICAL'">
                                <div class="text-overline text-grey mb-4 mt-4">
                                    <v-icon color="blue" class="mr-1">mdi-hospital-box</v-icon>
                                    MEDICAL INFORMATION
                                </div>
                                <v-row>
                                    <v-col cols="12" md="6">
                                        <v-text-field
                                            v-model="form.hospital_name"
                                            label="Hospital/Clinic Name *"
                                            :error-messages="form.errors.hospital_name"
                                            required
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12" md="6">
                                        <v-text-field
                                            v-model="form.diagnosis"
                                            label="Diagnosis *"
                                            :error-messages="form.errors.diagnosis"
                                            required
                                        ></v-text-field>
                                    </v-col>
                                </v-row>
                            </template>

                            <!-- BURIAL Fields -->
                            <template v-if="form.assistance_type === 'BURIAL'">
                                <div class="text-overline text-grey mb-4 mt-4">
                                    <v-icon color="grey-darken-2" class="mr-1">mdi-cross</v-icon>
                                    BURIAL INFORMATION
                                </div>
                                <v-row>
                                    <v-col cols="12" md="6">
                                        <v-text-field
                                            v-model="form.deceased_name"
                                            label="Name of Deceased *"
                                            :error-messages="form.errors.deceased_name"
                                            required
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12" md="6">
                                        <v-text-field
                                            v-model="form.deceased_relationship"
                                            label="Relationship to Beneficiary *"
                                            :error-messages="form.errors.deceased_relationship"
                                            placeholder="e.g., Mother, Father, Spouse"
                                            required
                                        ></v-text-field>
                                    </v-col>
                                </v-row>
                            </template>

                            <!-- EDUCATIONAL Fields -->
                            <template v-if="form.assistance_type === 'EDUCATIONAL'">
                                <div class="text-overline text-grey mb-4 mt-4">
                                    <v-icon color="orange" class="mr-1">mdi-school</v-icon>
                                    EDUCATIONAL INFORMATION
                                </div>
                                <v-row>
                                    <v-col cols="12" md="6">
                                        <v-text-field
                                            v-model="form.student_name"
                                            label="Student Name *"
                                            :error-messages="form.errors.student_name"
                                            required
                                        ></v-text-field>
                                    </v-col>
                                    <v-col cols="12" md="6">
                                        <v-text-field
                                            v-model="form.school_name"
                                            label="School Name *"
                                            :error-messages="form.errors.school_name"
                                            required
                                        ></v-text-field>
                                    </v-col>
                                </v-row>
                            </template>

                            <!-- Remarks -->
                            <v-row class="mt-2">
                                <v-col cols="12">
                                    <v-textarea
                                        v-model="form.remarks"
                                        label="Remarks (Optional)"
                                        rows="2"
                                        :error-messages="form.errors.remarks"
                                    ></v-textarea>
                                </v-col>
                            </v-row>

                            <!-- Force Override Section (Only for blocked) -->
                            <template v-if="isBlocked">
                                <v-divider class="my-6"></v-divider>
                                
                                <v-alert
                                    type="warning"
                                    variant="tonal"
                                    class="mb-4"
                                >
                                    <v-alert-title>Override Required</v-alert-title>
                                    <p class="mb-0">To proceed with this assistance, you must enable force override and provide justification. This action will be logged.</p>
                                </v-alert>

                                <v-checkbox
                                    v-model="form.force_override"
                                    label="I understand and want to override the 90-day rule"
                                    color="warning"
                                    :error-messages="form.errors.force_override"
                                ></v-checkbox>

                                <v-textarea
                                    v-if="form.force_override"
                                    v-model="form.justification_remarks"
                                    label="Justification for Override *"
                                    placeholder="e.g., Special instruction by Cong. [Name], Fire victim, Critical dialysis patient"
                                    rows="2"
                                    :error-messages="form.errors.justification_remarks"
                                    required
                                ></v-textarea>
                            </template>

                            <!-- Form Actions -->
                            <div class="d-flex justify-end ga-4 mt-8">
                                <v-btn
                                    variant="text"
                                    color="grey"
                                    @click="cancel"
                                >
                                    Cancel
                                </v-btn>
                                <v-btn
                                    type="submit"
                                    :color="isBlocked && !form.force_override ? 'grey' : 'success'"
                                    :disabled="isBlocked && !form.force_override"
                                    :loading="form.processing"
                                >
                                    <v-icon left>mdi-content-save</v-icon>
                                    Record Assistance
                                </v-btn>
                            </div>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Sidebar Info -->
            <v-col cols="12" md="4">
                <v-card>
                    <v-card-title class="text-overline">RECORDING GUIDELINES</v-card-title>
                    <v-card-text>
                        <v-list density="compact">
                            <v-list-item prepend-icon="mdi-information" class="text-grey-darken-1">
                                Select assistance type first
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-calendar-check" class="text-grey-darken-1">
                                Availment date cannot be in the future
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-alert-circle" class="text-warning">
                                Override actions are logged for audit
                            </v-list-item>
                        </v-list>
                    </v-card-text>
                </v-card>

                <!-- Amount Guidelines -->
                <v-card class="mt-4">
                    <v-card-title class="text-overline">TYPICAL AMOUNTS</v-card-title>
                    <v-card-text>
                        <v-list density="compact">
                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-icon color="blue">mdi-hospital-box</v-icon>
                                </template>
                                <v-list-item-title>Medical</v-list-item-title>
                                <v-list-item-subtitle>₱2,000 - ₱15,000</v-list-item-subtitle>
                            </v-list-item>
                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-icon color="grey-darken-2">mdi-cross</v-icon>
                                </template>
                                <v-list-item-title>Burial</v-list-item-title>
                                <v-list-item-subtitle>₱5,000 - ₱20,000</v-list-item-subtitle>
                            </v-list-item>
                            <v-list-item>
                                <template v-slot:prepend>
                                    <v-icon color="orange">mdi-school</v-icon>
                                </template>
                                <v-list-item-title>Educational</v-list-item-title>
                                <v-list-item-subtitle>₱1,000 - ₱5,000</v-list-item-subtitle>
                            </v-list-item>
                        </v-list>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </MainLayout>
</template>
