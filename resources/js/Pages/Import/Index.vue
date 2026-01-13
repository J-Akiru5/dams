<script setup>
/**
 * Import/Export Page
 * 
 * Features:
 * - File upload with preview validation
 * - Duplicate detection with review modal (Skip/Update/Import as New)
 * - Post-import eligibility summary
 * - Export Wizard with filters
 * - Multi-sheet Excel export
 */
import { ref, computed, reactive, watch } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import axios from 'axios';

const props = defineProps({
    municipalities: Array,
    usedMunicipalities: Array,
    assistanceTypes: Array,
});

const page = usePage();

// ==================== IMPORT SECTION ====================

// Import state
const importStep = ref('upload'); // 'upload', 'preview', 'importing', 'complete'
const selectedFile = ref(null);
const selectedFileName = ref('');
const previewLoading = ref(false);
const importLoading = ref(false);

// Preview results
const previewResults = ref(null);
const tempFile = ref(null);

// Duplicate actions: { rowNumber: 'skip' | 'update' | 'import' }
const duplicateActions = reactive({});

// Import results
const importResults = ref(null);

// File input reference
const fileInput = ref(null);

const onFileSelected = (event) => {
    const file = event.target.files[0];
    if (file) {
        selectedFile.value = file;
        selectedFileName.value = file.name;
        importStep.value = 'upload';
        previewResults.value = null;
    }
};

const clearFile = () => {
    selectedFile.value = null;
    selectedFileName.value = '';
    previewResults.value = null;
    tempFile.value = null;
    importStep.value = 'upload';
    importResults.value = null;
    Object.keys(duplicateActions).forEach(key => delete duplicateActions[key]);
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

// Preview import (validate without importing)
const previewImport = async () => {
    if (!selectedFile.value) return;

    previewLoading.value = true;
    
    const formData = new FormData();
    formData.append('file', selectedFile.value);

    try {
        const response = await axios.post(route('import.preview'), formData);
        
        if (response.data.success) {
            previewResults.value = response.data;
            tempFile.value = response.data.temp_file;
            importStep.value = 'preview';
            
            // Initialize duplicate actions to 'skip'
            response.data.duplicates.forEach(dup => {
                duplicateActions[dup.row] = 'skip';
            });
        } else {
            alert('Preview failed: ' + response.data.error);
        }
    } catch (error) {
        alert('Preview failed: ' + (error.response?.data?.error || error.message));
    } finally {
        previewLoading.value = false;
    }
};

// Execute import with resolved duplicates
const executeImport = async () => {
    if (!tempFile.value) return;

    importLoading.value = true;
    importStep.value = 'importing';

    try {
        const response = await axios.post(route('import.resolve'), {
            temp_file: tempFile.value,
            duplicate_actions: duplicateActions,
        });

        if (response.data.success) {
            importResults.value = response.data;
            importStep.value = 'complete';
        } else {
            alert('Import failed: ' + response.data.error);
            importStep.value = 'preview';
        }
    } catch (error) {
        alert('Import failed: ' + (error.response?.data?.error || error.message));
        importStep.value = 'preview';
    } finally {
        importLoading.value = false;
    }
};

// Start new import
const startNewImport = () => {
    clearFile();
};

// Download template
const downloadTemplate = () => {
    window.location.href = route('import.template');
};

// Download error file from results
const downloadErrorFile = () => {
    if (importResults.value?.error_file) {
        window.location.href = route('import.errors', { path: importResults.value.error_file });
    }
};

// Flash messages
const flash = computed(() => page.props.flash || {});

// ==================== EXPORT SECTION ====================
const exportFilters = reactive({
    municipalities: [],
    sex: [],
    eligibility: [],
    age_min: null,
    age_max: null,
    registered_from: '',
    registered_to: '',
    assistance_types: [],
});

const previewCount = ref(null);
const exportPreviewLoading = ref(false);

const previewExport = async () => {
    exportPreviewLoading.value = true;
    try {
        const response = await axios.post(route('export.preview'), exportFilters);
        previewCount.value = response.data.count;
    } catch (error) {
        console.error('Preview failed:', error);
    } finally {
        exportPreviewLoading.value = false;
    }
};

const clearFilters = () => {
    exportFilters.municipalities = [];
    exportFilters.sex = [];
    exportFilters.eligibility = [];
    exportFilters.age_min = null;
    exportFilters.age_max = null;
    exportFilters.registered_from = '';
    exportFilters.registered_to = '';
    exportFilters.assistance_types = [];
    previewCount.value = null;
};

const exportMultiSheet = () => {
    const params = new URLSearchParams();
    exportFilters.municipalities.forEach(m => params.append('municipalities[]', m));
    exportFilters.sex.forEach(s => params.append('sex[]', s));
    exportFilters.eligibility.forEach(e => params.append('eligibility[]', e));
    exportFilters.assistance_types.forEach(t => params.append('assistance_types[]', t));
    if (exportFilters.age_min) params.append('age_min', exportFilters.age_min);
    if (exportFilters.age_max) params.append('age_max', exportFilters.age_max);
    if (exportFilters.registered_from) params.append('registered_from', exportFilters.registered_from);
    if (exportFilters.registered_to) params.append('registered_to', exportFilters.registered_to);
    window.location.href = route('export.beneficiaries') + '?' + params.toString();
};

const exportAll = () => {
    window.location.href = route('export.beneficiaries');
};

// Options
const sexOptions = [
    { title: 'Male', value: 'MALE' },
    { title: 'Female', value: 'FEMALE' },
];

const eligibilityOptions = [
    { title: 'Eligible', value: 'ELIGIBLE' },
    { title: 'Blocked', value: 'BLOCKED' },
];

const duplicateActionOptions = [
    { title: 'Skip (do not import)', value: 'skip', color: 'grey' },
    { title: 'Update existing record', value: 'update', color: 'warning' },
    { title: 'Import as new record', value: 'import', color: 'success' },
];
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-swap-horizontal</v-icon>
                <span class="text-h6 font-weight-bold">IMPORT / EXPORT</span>
            </div>
        </template>

        <v-row>
            <!-- Left Column: Import -->
            <v-col cols="12" lg="6">
                <v-card>
                    <v-card-title class="bg-primary text-white">
                        <v-icon class="mr-2">mdi-upload</v-icon>
                        Import Beneficiaries
                        <v-chip class="ml-2" size="small" variant="flat" color="white" text-color="primary">
                            {{ importStep === 'upload' ? 'Step 1: Upload' : 
                               importStep === 'preview' ? 'Step 2: Review' : 
                               importStep === 'importing' ? 'Importing...' : 'Complete' }}
                        </v-chip>
                    </v-card-title>

                    <v-card-text class="pa-6">
                        <!-- Step 1: Upload -->
                        <template v-if="importStep === 'upload'">
                            <div class="text-center pa-6 rounded-lg" style="border: 2px dashed #ccc;">
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept=".xlsx,.xls,.csv"
                                    class="d-none"
                                    @change="onFileSelected"
                                />

                                <v-icon size="48" color="grey-lighten-1">mdi-cloud-upload</v-icon>
                                
                                <p class="text-subtitle-1 text-grey mt-3 mb-1">
                                    {{ selectedFileName || 'Select Excel File' }}
                                </p>
                                
                                <p class="text-caption text-grey mb-4">
                                    .xlsx, .xls, .csv (Max 50MB)
                                </p>

                                <div class="d-flex justify-center ga-3">
                                    <v-btn
                                        v-if="!selectedFileName"
                                        color="primary"
                                        @click="fileInput.click()"
                                        prepend-icon="mdi-folder-open"
                                    >
                                        Browse
                                    </v-btn>

                                    <template v-else>
                                        <v-btn variant="outlined" @click="clearFile">Clear</v-btn>
                                        <v-btn
                                            color="warning"
                                            :loading="previewLoading"
                                            @click="previewImport"
                                            prepend-icon="mdi-eye"
                                        >
                                            Preview & Validate
                                        </v-btn>
                                    </template>
                                </div>
                            </div>

                            <v-divider class="my-4"></v-divider>

                            <div class="d-flex align-center justify-space-between">
                                <div>
                                    <p class="text-subtitle-2 mb-1">Download Import Template</p>
                                    <p class="text-caption text-grey">Includes dropdowns for Municipality and Sex</p>
                                </div>
                                <v-btn variant="outlined" color="primary" @click="downloadTemplate" prepend-icon="mdi-file-download">
                                    Template
                                </v-btn>
                            </div>
                        </template>

                        <!-- Step 2: Preview Results -->
                        <template v-else-if="importStep === 'preview' && previewResults">
                            <v-alert type="info" variant="tonal" class="mb-4">
                                <strong>File: {{ selectedFileName }}</strong>
                            </v-alert>

                            <!-- Summary Cards -->
                            <v-row dense class="mb-4">
                                <v-col cols="4">
                                    <v-card color="success" variant="tonal">
                                        <v-card-text class="text-center">
                                            <div class="text-h4">{{ previewResults.summary.new_count }}</div>
                                            <div class="text-caption">New Records</div>
                                        </v-card-text>
                                    </v-card>
                                </v-col>
                                <v-col cols="4">
                                    <v-card color="warning" variant="tonal">
                                        <v-card-text class="text-center">
                                            <div class="text-h4">{{ previewResults.summary.duplicate_count }}</div>
                                            <div class="text-caption">Duplicates</div>
                                        </v-card-text>
                                    </v-card>
                                </v-col>
                                <v-col cols="4">
                                    <v-card color="error" variant="tonal">
                                        <v-card-text class="text-center">
                                            <div class="text-h4">{{ previewResults.summary.error_count }}</div>
                                            <div class="text-caption">Errors</div>
                                        </v-card-text>
                                    </v-card>
                                </v-col>
                            </v-row>

                            <!-- Duplicates Review -->
                            <template v-if="previewResults.duplicates.length > 0">
                                <h4 class="text-subtitle-1 font-weight-bold mb-2">
                                    <v-icon color="warning" class="mr-1">mdi-content-duplicate</v-icon>
                                    Duplicates Found - Choose Action
                                </h4>
                                
                                <v-card variant="outlined" class="mb-4" style="max-height: 300px; overflow-y: auto;">
                                    <v-list density="compact">
                                        <v-list-item v-for="dup in previewResults.duplicates" :key="dup.row">
                                            <template #prepend>
                                                <v-chip size="small" color="grey">Row {{ dup.row }}</v-chip>
                                            </template>
                                            
                                            <v-list-item-title>
                                                {{ dup.data.first_name }} {{ dup.data.last_name }}
                                            </v-list-item-title>
                                            
                                            <v-list-item-subtitle>
                                                <v-icon size="small" class="mr-1">mdi-arrow-right</v-icon>
                                                Matches: {{ dup.existing.full_name }} 
                                                ({{ dup.existing.municipality }}, {{ dup.existing.eligibility_status }})
                                                <br>
                                                <span class="text-caption">Last Availment: {{ dup.existing.last_availment }}</span>
                                            </v-list-item-subtitle>

                                            <template #append>
                                                <v-btn-toggle
                                                    v-model="duplicateActions[dup.row]"
                                                    mandatory
                                                    divided
                                                    density="compact"
                                                >
                                                    <v-btn value="skip" size="small">Skip</v-btn>
                                                    <v-btn value="update" size="small" color="warning">Update</v-btn>
                                                    <v-btn value="import" size="small" color="success">New</v-btn>
                                                </v-btn-toggle>
                                            </template>
                                        </v-list-item>
                                    </v-list>
                                </v-card>
                            </template>

                            <!-- Errors -->
                            <template v-if="previewResults.errors.length > 0">
                                <h4 class="text-subtitle-1 font-weight-bold mb-2 text-error">
                                    <v-icon color="error" class="mr-1">mdi-alert-circle</v-icon>
                                    Validation Errors (will be skipped)
                                </h4>
                                
                                <v-card variant="outlined" color="error" class="mb-4" style="max-height: 200px; overflow-y: auto;">
                                    <v-list density="compact">
                                        <v-list-item v-for="err in previewResults.errors" :key="err.row">
                                            <template #prepend>
                                                <v-chip size="small" color="error">Row {{ err.row }}</v-chip>
                                            </template>
                                            <v-list-item-title>{{ err.data.first_name }} {{ err.data.last_name }}</v-list-item-title>
                                            <v-list-item-subtitle class="text-error">{{ err.errors.join(', ') }}</v-list-item-subtitle>
                                        </v-list-item>
                                    </v-list>
                                </v-card>
                            </template>

                            <!-- Actions -->
                            <div class="d-flex ga-3 justify-end">
                                <v-btn variant="outlined" @click="clearFile">Cancel</v-btn>
                                <v-btn
                                    color="success"
                                    :loading="importLoading"
                                    @click="executeImport"
                                    prepend-icon="mdi-check"
                                    :disabled="previewResults.summary.new_count === 0 && Object.values(duplicateActions).every(a => a === 'skip')"
                                >
                                    Import {{ previewResults.summary.new_count }} New Records
                                </v-btn>
                            </div>
                        </template>

                        <!-- Step 3: Importing -->
                        <template v-else-if="importStep === 'importing'">
                            <div class="text-center pa-8">
                                <v-progress-circular indeterminate color="primary" size="64"></v-progress-circular>
                                <p class="text-h6 mt-4">Importing records...</p>
                            </div>
                        </template>

                        <!-- Step 4: Complete -->
                        <template v-else-if="importStep === 'complete' && importResults">
                            <v-alert type="success" variant="tonal" class="mb-4">
                                <strong>Import Complete!</strong>
                            </v-alert>

                            <v-row dense class="mb-4">
                                <v-col cols="6">
                                    <v-card color="success" variant="tonal">
                                        <v-card-text class="text-center">
                                            <div class="text-h4">{{ importResults.imported }}</div>
                                            <div class="text-caption">Imported</div>
                                        </v-card-text>
                                    </v-card>
                                </v-col>
                                <v-col cols="6">
                                    <v-card color="grey" variant="tonal">
                                        <v-card-text class="text-center">
                                            <div class="text-h4">{{ importResults.skipped }}</div>
                                            <div class="text-caption">Skipped</div>
                                        </v-card-text>
                                    </v-card>
                                </v-col>
                            </v-row>

                            <!-- Eligibility Summary -->
                            <v-alert variant="outlined" class="mb-4">
                                <strong>Eligibility Status of Imported Records:</strong>
                                <div class="mt-2">
                                    <v-chip color="success" size="small" class="mr-2">
                                        {{ importResults.eligibility_summary?.eligible || 0 }} Eligible
                                    </v-chip>
                                    <v-chip color="error" size="small">
                                        {{ importResults.eligibility_summary?.blocked || 0 }} Blocked
                                    </v-chip>
                                </div>
                            </v-alert>

                            <v-btn v-if="importResults.error_file" color="error" variant="outlined" @click="downloadErrorFile" prepend-icon="mdi-download" class="mr-2">
                                Download Error Report
                            </v-btn>
                            <v-btn color="primary" @click="startNewImport" prepend-icon="mdi-plus">
                                New Import
                            </v-btn>
                        </template>
                    </v-card-text>
                </v-card>

                <!-- Quick Export -->
                <v-card class="mt-4">
                    <v-card-title class="bg-success text-white">
                        <v-icon class="mr-2">mdi-download</v-icon>
                        Quick Export
                    </v-card-title>
                    <v-card-text class="pa-4">
                        <p class="text-body-2 mb-3">Export all beneficiaries with 3 sheets: All Data, By Municipality, By Eligibility.</p>
                        <v-btn color="success" @click="exportAll" prepend-icon="mdi-microsoft-excel">
                            Export All
                        </v-btn>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Right Column: Export Wizard -->
            <v-col cols="12" lg="6">
                <v-card>
                    <v-card-title class="bg-warning text-white">
                        <v-icon class="mr-2">mdi-filter</v-icon>
                        Export Wizard
                    </v-card-title>

                    <v-card-text class="pa-6">
                        <p class="text-body-2 text-grey mb-4">
                            Filter beneficiaries before export. Result includes 3 sheets.
                        </p>

                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="exportFilters.eligibility"
                                    :items="eligibilityOptions"
                                    item-title="title"
                                    item-value="value"
                                    label="Eligibility Status"
                                    variant="outlined"
                                    density="compact"
                                    multiple
                                    chips
                                    closable-chips
                                    clearable
                                ></v-select>
                            </v-col>

                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="exportFilters.sex"
                                    :items="sexOptions"
                                    item-title="title"
                                    item-value="value"
                                    label="Sex"
                                    variant="outlined"
                                    density="compact"
                                    multiple
                                    chips
                                    closable-chips
                                    clearable
                                ></v-select>
                            </v-col>

                            <v-col cols="12">
                                <v-select
                                    v-model="exportFilters.municipalities"
                                    :items="municipalities"
                                    label="Municipality"
                                    variant="outlined"
                                    density="compact"
                                    multiple
                                    chips
                                    closable-chips
                                    clearable
                                ></v-select>
                            </v-col>

                            <v-col cols="6">
                                <v-text-field
                                    v-model.number="exportFilters.age_min"
                                    label="Min Age"
                                    type="number"
                                    variant="outlined"
                                    density="compact"
                                ></v-text-field>
                            </v-col>
                            <v-col cols="6">
                                <v-text-field
                                    v-model.number="exportFilters.age_max"
                                    label="Max Age"
                                    type="number"
                                    variant="outlined"
                                    density="compact"
                                ></v-text-field>
                            </v-col>

                            <v-col cols="12">
                                <v-select
                                    v-model="exportFilters.assistance_types"
                                    :items="assistanceTypes"
                                    label="Received Assistance Type"
                                    variant="outlined"
                                    density="compact"
                                    multiple
                                    chips
                                    closable-chips
                                    clearable
                                ></v-select>
                            </v-col>

                            <v-col cols="6">
                                <v-text-field
                                    v-model="exportFilters.registered_from"
                                    label="Registered From"
                                    type="date"
                                    variant="outlined"
                                    density="compact"
                                ></v-text-field>
                            </v-col>
                            <v-col cols="6">
                                <v-text-field
                                    v-model="exportFilters.registered_to"
                                    label="Registered To"
                                    type="date"
                                    variant="outlined"
                                    density="compact"
                                ></v-text-field>
                            </v-col>
                        </v-row>

                        <v-divider class="my-4"></v-divider>

                        <div class="d-flex align-center flex-wrap ga-3">
                            <v-btn variant="outlined" @click="previewExport" :loading="exportPreviewLoading" prepend-icon="mdi-eye">
                                Preview
                            </v-btn>

                            <v-chip v-if="previewCount !== null" color="info" size="large">
                                {{ previewCount }} records
                            </v-chip>

                            <v-spacer></v-spacer>

                            <v-btn variant="text" @click="clearFilters">Clear</v-btn>

                            <v-btn color="warning" @click="exportMultiSheet" :disabled="previewCount === 0" prepend-icon="mdi-download">
                                Export
                            </v-btn>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </MainLayout>
</template>
