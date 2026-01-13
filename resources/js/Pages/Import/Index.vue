<script setup>
/**
 * Import Page
 * 
 * Features:
 * - File upload for Excel import
 * - Template download
 * - Import results display
 * - Error file download
 */
import { ref, computed } from 'vue';
import { useForm, usePage, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const page = usePage();

// File upload form
const form = useForm({
    file: null,
});

// File input reference
const fileInput = ref(null);
const selectedFileName = ref('');

// Handle file selection
const onFileSelected = (event) => {
    const file = event.target.files[0];
    if (file) {
        form.file = file;
        selectedFileName.value = file.name;
    }
};

// Clear file selection
const clearFile = () => {
    form.file = null;
    selectedFileName.value = '';
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

// Submit import
const submitImport = () => {
    if (!form.file) return;

    form.post(route('import.process'), {
        forceFormData: true,
        onSuccess: () => {
            clearFile();
        },
    });
};

// Download template
const downloadTemplate = () => {
    window.location.href = route('import.template');
};

// Download error file
const downloadErrors = () => {
    const errorFile = page.props.flash?.errorFile;
    if (errorFile) {
        window.location.href = route('import.errors', { path: errorFile });
    }
};

// Flash messages
const flash = computed(() => page.props.flash || {});
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-file-upload</v-icon>
                <span class="text-h6 font-weight-bold">BATCH IMPORT</span>
            </div>
        </template>

        <v-row>
            <v-col cols="12" md="8">
                <!-- Import Card -->
                <v-card>
                    <v-card-title class="bg-grey-lighten-4">
                        <v-icon class="mr-2">mdi-microsoft-excel</v-icon>
                        Import Beneficiaries from Excel
                    </v-card-title>

                    <v-card-text class="pa-6">
                        <!-- Success Alert -->
                        <v-alert
                            v-if="flash.success"
                            type="success"
                            variant="tonal"
                            class="mb-6"
                            closable
                        >
                            {{ flash.success }}
                            <template v-if="flash.errorFile">
                                <v-btn
                                    variant="outlined"
                                    size="small"
                                    color="error"
                                    class="ml-4"
                                    @click="downloadErrors"
                                >
                                    <v-icon left>mdi-download</v-icon>
                                    Download Error Report
                                </v-btn>
                            </template>
                        </v-alert>

                        <!-- Error Alert -->
                        <v-alert
                            v-if="flash.error"
                            type="error"
                            variant="tonal"
                            class="mb-6"
                            closable
                        >
                            {{ flash.error }}
                        </v-alert>

                        <!-- File Upload Area -->
                        <div class="text-center pa-8 rounded-lg" style="border: 2px dashed #ccc;">
                            <input
                                ref="fileInput"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="d-none"
                                @change="onFileSelected"
                            />

                            <v-icon size="64" color="grey-lighten-1">mdi-cloud-upload</v-icon>
                            
                            <p class="text-h6 text-grey mt-4 mb-2">
                                {{ selectedFileName || 'Select Excel File' }}
                            </p>
                            
                            <p class="text-body-2 text-grey mb-4">
                                Supported formats: .xlsx, .xls, .csv (Max 50MB)
                            </p>

                            <div class="d-flex justify-center ga-4">
                                <v-btn
                                    v-if="!selectedFileName"
                                    color="primary"
                                    @click="fileInput.click()"
                                >
                                    <v-icon left>mdi-folder-open</v-icon>
                                    Browse Files
                                </v-btn>

                                <template v-else>
                                    <v-btn
                                        variant="outlined"
                                        color="grey"
                                        @click="clearFile"
                                    >
                                        Clear
                                    </v-btn>
                                    <v-btn
                                        color="success"
                                        :loading="form.processing"
                                        @click="submitImport"
                                    >
                                        <v-icon left>mdi-upload</v-icon>
                                        Import Now
                                    </v-btn>
                                </template>
                            </div>
                        </div>

                        <!-- Validation Errors -->
                        <v-alert
                            v-if="form.errors.file"
                            type="error"
                            variant="tonal"
                            class="mt-4"
                        >
                            {{ form.errors.file }}
                        </v-alert>
                    </v-card-text>
                </v-card>

                <!-- Export Card -->
                <v-card class="mt-6">
                    <v-card-title class="bg-grey-lighten-4">
                        <v-icon class="mr-2">mdi-download</v-icon>
                        Export Beneficiaries
                    </v-card-title>

                    <v-card-text class="pa-6">
                        <p class="text-body-1 mb-4">
                            Download all beneficiaries as an Excel file for reporting or backup.
                        </p>

                        <v-btn
                            color="primary"
                            :href="route('export.beneficiaries')"
                        >
                            <v-icon left>mdi-microsoft-excel</v-icon>
                            Export All Beneficiaries
                        </v-btn>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Sidebar -->
            <v-col cols="12" md="4">
                <!-- Template Download -->
                <v-card>
                    <v-card-title class="text-overline">IMPORT TEMPLATE</v-card-title>
                    <v-card-text>
                        <p class="text-body-2 mb-4">
                            Download the official template with correct column headers and sample data.
                        </p>
                        <v-btn
                            block
                            color="primary"
                            variant="outlined"
                            @click="downloadTemplate"
                        >
                            <v-icon left>mdi-file-download</v-icon>
                            Download Template
                        </v-btn>
                    </v-card-text>
                </v-card>

                <!-- Column Guide -->
                <v-card class="mt-4">
                    <v-card-title class="text-overline">REQUIRED COLUMNS</v-card-title>
                    <v-card-text>
                        <v-list density="compact">
                            <v-list-item prepend-icon="mdi-check" class="text-success">
                                LAST_NAME *
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check" class="text-success">
                                FIRST_NAME *
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check" class="text-success">
                                BIRTHDATE * (YYYY-MM-DD)
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check" class="text-success">
                                SEX * (MALE/FEMALE)
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check" class="text-success">
                                BARANGAY *
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-check" class="text-success">
                                MUNICIPALITY *
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-minus" class="text-grey">
                                MIDDLE_NAME
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-minus" class="text-grey">
                                SUFFIX
                            </v-list-item>
                            <v-list-item prepend-icon="mdi-minus" class="text-grey">
                                CONTACT_NUMBER
                            </v-list-item>
                        </v-list>
                    </v-card-text>
                </v-card>

                <!-- Municipalities -->
                <v-card class="mt-4">
                    <v-card-title class="text-overline">VALID MUNICIPALITIES</v-card-title>
                    <v-card-text>
                        <v-chip-group>
                            <v-chip size="small" v-for="m in ['ALIMODIAN', 'LEGANES', 'LEON', 'NEW LUCENA', 'PAVIA', 'SAN MIGUEL', 'SANTA BARBARA', 'ZARRAGA']" :key="m">
                                {{ m }}
                            </v-chip>
                        </v-chip-group>
                        <p class="text-caption text-grey mt-2">
                            Other municipalities will be marked as "OTHER"
                        </p>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </MainLayout>
</template>
