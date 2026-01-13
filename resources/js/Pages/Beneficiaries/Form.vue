<script setup>
/**
 * Beneficiary Form Page (Create/Edit)
 * 
 * Features:
 * - Outlined text fields with validation
 * - Duplicate detection alert
 * - Municipality dropdown with "OTHER" option
 * - Geofencing warning for out-of-district
 */
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import { useDebounceFn } from '@vueuse/core';
import axios from 'axios';

const props = defineProps({
    beneficiary: Object,
    municipalities: Array,
    potentialDuplicates: Array,
});

// Form mode
const isEditing = computed(() => !!props.beneficiary?.id);
const pageTitle = computed(() => isEditing.value ? 'EDIT BENEFICIARY' : 'REGISTER NEW BENEFICIARY');

// Form data
const form = useForm({
    last_name: props.beneficiary?.last_name || '',
    first_name: props.beneficiary?.first_name || '',
    middle_name: props.beneficiary?.middle_name || '',
    suffix: props.beneficiary?.suffix || '',
    birthdate: props.beneficiary?.birthdate || '',
    sex: props.beneficiary?.sex || '',
    barangay: props.beneficiary?.barangay || '',
    municipality: props.beneficiary?.municipality || '',
    municipality_other: props.beneficiary?.municipality_other || '',
    contact_number: props.beneficiary?.contact_number || '',
});

// Duplicate detection
const duplicates = ref(props.potentialDuplicates || []);
const checkingDuplicates = ref(false);

const checkDuplicates = useDebounceFn(async () => {
    if (!form.first_name || !form.last_name) return;
    
    checkingDuplicates.value = true;
    try {
        const response = await axios.post(route('beneficiaries.check-duplicates'), {
            first_name: form.first_name,
            last_name: form.last_name,
            birthdate: form.birthdate,
            exclude_id: props.beneficiary?.id,
        });
        duplicates.value = response.data.duplicates;
    } catch (error) {
        console.error('Duplicate check failed:', error);
    } finally {
        checkingDuplicates.value = false;
    }
}, 500);

// Watch name changes for duplicate detection
watch([() => form.first_name, () => form.last_name, () => form.birthdate], () => {
    checkDuplicates();
});

// Show out-of-district warning
const showOutOfDistrictWarning = computed(() => form.municipality === 'OTHER');

// Sex options
const sexOptions = [
    { title: 'Male', value: 'MALE' },
    { title: 'Female', value: 'FEMALE' },
];

// Suffix options
const suffixOptions = ['', 'JR', 'SR', 'II', 'III', 'IV'];

// Submit form
const submit = () => {
    if (isEditing.value) {
        form.put(route('beneficiaries.update', props.beneficiary.id));
    } else {
        form.post(route('beneficiaries.store'));
    }
};

// Cancel and go back
const cancel = () => {
    if (isEditing.value) {
        router.visit(route('beneficiaries.show', props.beneficiary.id));
    } else {
        router.visit(route('beneficiaries.index'));
    }
};
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-account-plus</v-icon>
                <span class="text-h6 font-weight-bold">{{ pageTitle }}</span>
            </div>
        </template>

        <v-row>
            <v-col cols="12" md="8">
                <v-card>
                    <v-card-text class="pa-6">
                        <v-form @submit.prevent="submit">
                            <!-- Duplicate Warning Alert -->
                            <v-alert
                                v-if="duplicates.length > 0"
                                type="warning"
                                variant="tonal"
                                class="mb-6"
                                closable
                            >
                                <v-alert-title>Potential Duplicate Found</v-alert-title>
                                <p class="mb-2">The following beneficiaries have similar names:</p>
                                <ul class="mb-0">
                                    <li v-for="dup in duplicates" :key="dup.id">
                                        <strong>{{ dup.full_name }}</strong> 
                                        ({{ dup.birthdate }}, {{ dup.municipality }})
                                        <v-chip size="x-small" class="ml-2">{{ dup.match_type }}</v-chip>
                                    </li>
                                </ul>
                            </v-alert>

                            <!-- Out-of-District Warning -->
                            <v-alert
                                v-if="showOutOfDistrictWarning"
                                type="warning"
                                variant="tonal"
                                class="mb-6"
                            >
                                <v-alert-title>Outside 2nd District</v-alert-title>
                                <p class="mb-0">This municipality is outside the 2nd Congressional District scope. The beneficiary can still be registered but may require additional verification.</p>
                            </v-alert>

                            <!-- Personal Information Section -->
                            <div class="text-overline text-grey mb-4">PERSONAL INFORMATION</div>

                            <v-row>
                                <v-col cols="12" md="4">
                                    <v-text-field
                                        v-model="form.last_name"
                                        label="Last Name *"
                                        :error-messages="form.errors.last_name"
                                        :loading="checkingDuplicates"
                                        required
                                    ></v-text-field>
                                </v-col>
                                <v-col cols="12" md="4">
                                    <v-text-field
                                        v-model="form.first_name"
                                        label="First Name *"
                                        :error-messages="form.errors.first_name"
                                        :loading="checkingDuplicates"
                                        required
                                    ></v-text-field>
                                </v-col>
                                <v-col cols="12" md="3">
                                    <v-text-field
                                        v-model="form.middle_name"
                                        label="Middle Name"
                                        :error-messages="form.errors.middle_name"
                                    ></v-text-field>
                                </v-col>
                                <v-col cols="12" md="1">
                                    <v-select
                                        v-model="form.suffix"
                                        :items="suffixOptions"
                                        label="Suffix"
                                        :error-messages="form.errors.suffix"
                                    ></v-select>
                                </v-col>
                            </v-row>

                            <v-row>
                                <v-col cols="12" md="4">
                                    <v-text-field
                                        v-model="form.birthdate"
                                        label="Birthdate *"
                                        type="date"
                                        :error-messages="form.errors.birthdate"
                                        required
                                    ></v-text-field>
                                </v-col>
                                <v-col cols="12" md="4">
                                    <v-select
                                        v-model="form.sex"
                                        :items="sexOptions"
                                        label="Sex *"
                                        :error-messages="form.errors.sex"
                                        required
                                    ></v-select>
                                </v-col>
                                <v-col cols="12" md="4">
                                    <v-text-field
                                        v-model="form.contact_number"
                                        label="Mobile Number"
                                        placeholder="09XXXXXXXXX"
                                        :error-messages="form.errors.contact_number"
                                        maxlength="11"
                                    ></v-text-field>
                                </v-col>
                            </v-row>

                            <!-- Address Section -->
                            <div class="text-overline text-grey mb-4 mt-6">ADDRESS</div>

                            <v-row>
                                <v-col cols="12" md="6">
                                    <v-text-field
                                        v-model="form.barangay"
                                        label="Barangay *"
                                        :error-messages="form.errors.barangay"
                                        required
                                    ></v-text-field>
                                </v-col>
                                <v-col cols="12" md="6">
                                    <v-select
                                        v-model="form.municipality"
                                        :items="municipalities"
                                        label="Municipality *"
                                        :error-messages="form.errors.municipality"
                                        required
                                    ></v-select>
                                </v-col>
                            </v-row>

                            <v-row v-if="form.municipality === 'OTHER'">
                                <v-col cols="12" md="6">
                                    <v-text-field
                                        v-model="form.municipality_other"
                                        label="Specify Municipality *"
                                        :error-messages="form.errors.municipality_other"
                                        hint="Enter the actual municipality name"
                                        persistent-hint
                                        required
                                    ></v-text-field>
                                </v-col>
                            </v-row>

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
                                    color="primary"
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                >
                                    <v-icon left>mdi-content-save</v-icon>
                                    {{ isEditing ? 'Update Beneficiary' : 'Register Beneficiary' }}
                                </v-btn>
                            </div>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Sidebar Info -->
            <v-col cols="12" md="4">
                <v-card>
                    <v-card-title class="text-overline">REGISTRATION GUIDELINES</v-card-title>
                    <v-card-text>
                        <v-list density="compact">
                            <v-list-item prepend-icon="mdi-check-circle" class="text-grey-darken-1">
                                All names will be converted to UPPERCASE
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check-circle" class="text-grey-darken-1">
                                Mobile number format: 09XXXXXXXXX
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check-circle" class="text-grey-darken-1">
                                Duplicate detection is automatic
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-alert" class="text-warning">
                                Out-of-district beneficiaries will be flagged
                            </v-list-item>
                        </v-list>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </MainLayout>
</template>
