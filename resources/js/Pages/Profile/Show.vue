<script setup>
/**
 * Profile/Show.vue - Government Design System Profile Page
 * 
 * Features:
 * - User statistics card (role, department, last login, activity counts)
 * - Profile information editing (name, email, department)
 * - Password update with requirements
 */
import { ref, reactive } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    user: Object,
    stats: Object,
});

const page = usePage();

// Profile form
const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
    department: props.user.department || '',
});

const updateProfile = () => {
    profileForm.patch(route('profile.update'), {
        preserveScroll: true,
    });
};

// Password form
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

const updatePassword = () => {
    passwordForm.put(route('profile.password'), {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
    });
};

// Password requirements check
const passwordRequirements = [
    { text: 'At least 8 characters', check: (p) => p.length >= 8 },
    { text: 'One uppercase letter', check: (p) => /[A-Z]/.test(p) },
    { text: 'One number', check: (p) => /[0-9]/.test(p) },
];

const checkRequirement = (check) => {
    return check(passwordForm.password);
};
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-account-circle</v-icon>
                <span class="text-h6 font-weight-bold">USER PROFILE</span>
            </div>
        </template>

        <v-row>
            <!-- Left Column: Stats + Password -->
            <v-col cols="12" md="4">
                <!-- User Statistics Card -->
                <v-card class="mb-4">
                    <v-card-title class="bg-primary text-white">
                        <v-icon class="mr-2">mdi-chart-box</v-icon>
                        Account Overview
                    </v-card-title>
                    
                    <v-card-text class="pa-0">
                        <v-list density="compact">
                            <v-list-item>
                                <template #prepend>
                                    <v-icon color="primary">mdi-shield-account</v-icon>
                                </template>
                                <v-list-item-title>Role</v-list-item-title>
                                <template #append>
                                    <v-chip :color="stats.role === 'Admin' ? 'error' : 'primary'" size="small">
                                        {{ stats.role }}
                                    </v-chip>
                                </template>
                            </v-list-item>

                            <v-divider></v-divider>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon color="primary">mdi-domain</v-icon>
                                </template>
                                <v-list-item-title>Department</v-list-item-title>
                                <template #append>
                                    <span class="text-body-2">{{ stats.department }}</span>
                                </template>
                            </v-list-item>

                            <v-divider></v-divider>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon color="primary">mdi-clock-outline</v-icon>
                                </template>
                                <v-list-item-title>Last Login</v-list-item-title>
                                <template #append>
                                    <span class="text-body-2">{{ stats.last_login }}</span>
                                </template>
                            </v-list-item>

                            <v-divider></v-divider>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon color="success">mdi-account-group</v-icon>
                                </template>
                                <v-list-item-title>Beneficiaries Registered</v-list-item-title>
                                <template #append>
                                    <v-chip color="success" size="small" variant="tonal">
                                        {{ stats.beneficiaries_registered }}
                                    </v-chip>
                                </template>
                            </v-list-item>

                            <v-divider></v-divider>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon color="warning">mdi-hand-heart</v-icon>
                                </template>
                                <v-list-item-title>Assistance Recorded</v-list-item-title>
                                <template #append>
                                    <v-chip color="warning" size="small" variant="tonal">
                                        {{ stats.assistance_recorded }}
                                    </v-chip>
                                </template>
                            </v-list-item>

                            <v-divider></v-divider>

                            <v-list-item>
                                <template #prepend>
                                    <v-icon color="grey">mdi-calendar</v-icon>
                                </template>
                                <v-list-item-title>Member Since</v-list-item-title>
                                <template #append>
                                    <span class="text-body-2 text-grey">{{ stats.member_since }}</span>
                                </template>
                            </v-list-item>
                        </v-list>
                    </v-card-text>
                </v-card>

                <!-- Update Password Card -->
                <v-card>
                    <v-card-title class="bg-warning text-white">
                        <v-icon class="mr-2">mdi-lock-reset</v-icon>
                        Update Password
                    </v-card-title>
                    
                    <v-card-text class="pt-4">
                        <v-form @submit.prevent="updatePassword">
                            <v-text-field
                                v-model="passwordForm.current_password"
                                label="Current Password"
                                :type="showCurrentPassword ? 'text' : 'password'"
                                variant="outlined"
                                density="compact"
                                :error-messages="passwordForm.errors.current_password"
                                :append-inner-icon="showCurrentPassword ? 'mdi-eye-off' : 'mdi-eye'"
                                @click:append-inner="showCurrentPassword = !showCurrentPassword"
                            ></v-text-field>

                            <v-text-field
                                v-model="passwordForm.password"
                                label="New Password"
                                :type="showNewPassword ? 'text' : 'password'"
                                variant="outlined"
                                density="compact"
                                :error-messages="passwordForm.errors.password"
                                :append-inner-icon="showNewPassword ? 'mdi-eye-off' : 'mdi-eye'"
                                @click:append-inner="showNewPassword = !showNewPassword"
                            ></v-text-field>

                            <!-- Password Requirements -->
                            <div class="mb-3">
                                <p class="text-caption text-grey mb-1">Password must have:</p>
                                <div v-for="req in passwordRequirements" :key="req.text" class="d-flex align-center">
                                    <v-icon 
                                        size="small" 
                                        :color="checkRequirement(req.check) ? 'success' : 'grey'"
                                        class="mr-1"
                                    >
                                        {{ checkRequirement(req.check) ? 'mdi-check-circle' : 'mdi-circle-outline' }}
                                    </v-icon>
                                    <span class="text-caption" :class="checkRequirement(req.check) ? 'text-success' : 'text-grey'">
                                        {{ req.text }}
                                    </span>
                                </div>
                            </div>

                            <v-text-field
                                v-model="passwordForm.password_confirmation"
                                label="Confirm Password"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                variant="outlined"
                                density="compact"
                                :append-inner-icon="showConfirmPassword ? 'mdi-eye-off' : 'mdi-eye'"
                                @click:append-inner="showConfirmPassword = !showConfirmPassword"
                            ></v-text-field>

                            <v-btn 
                                type="submit" 
                                color="warning" 
                                block
                                :loading="passwordForm.processing"
                                :disabled="!passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation"
                            >
                                Update Password
                            </v-btn>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>

            <!-- Right Column: Profile Information -->
            <v-col cols="12" md="8">
                <v-card>
                    <v-card-title class="bg-primary text-white">
                        <v-icon class="mr-2">mdi-account-edit</v-icon>
                        Profile Information
                    </v-card-title>
                    
                    <v-card-text class="pt-6">
                        <v-form @submit.prevent="updateProfile">
                            <v-row>
                                <v-col cols="12">
                                    <v-text-field
                                        v-model="profileForm.name"
                                        label="Full Name"
                                        variant="outlined"
                                        prepend-inner-icon="mdi-account"
                                        :error-messages="profileForm.errors.name"
                                    ></v-text-field>
                                </v-col>

                                <v-col cols="12" md="6">
                                    <v-text-field
                                        v-model="profileForm.email"
                                        label="Email Address"
                                        type="email"
                                        variant="outlined"
                                        prepend-inner-icon="mdi-email"
                                        :error-messages="profileForm.errors.email"
                                    ></v-text-field>
                                </v-col>

                                <v-col cols="12" md="6">
                                    <v-text-field
                                        v-model="profileForm.department"
                                        label="Department / Office"
                                        variant="outlined"
                                        prepend-inner-icon="mdi-domain"
                                        placeholder="e.g., 2nd District Office"
                                    ></v-text-field>
                                </v-col>

                                <v-col cols="12">
                                    <v-btn 
                                        type="submit" 
                                        color="primary" 
                                        size="large"
                                        :loading="profileForm.processing"
                                        :disabled="!profileForm.isDirty"
                                        prepend-icon="mdi-content-save"
                                    >
                                        Save Changes
                                    </v-btn>
                                </v-col>
                            </v-row>
                        </v-form>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>
    </MainLayout>
</template>
