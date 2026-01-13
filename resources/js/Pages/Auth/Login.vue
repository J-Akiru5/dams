<script setup>
/**
 * Login.vue - Government Design System Login Page
 * 
 * Features:
 * - Split-screen layout with DSWD branding
 * - Vuetify 3 form components
 * - Remember Me and Forgot Password
 */
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Login - DAMS" />

    <v-app>
        <v-main class="bg-grey-lighten-4">
            <v-container fluid class="fill-height pa-0">
                <v-row no-gutters class="fill-height">
                    <!-- Left Panel: Branding -->
                    <v-col cols="12" md="7" class="d-none d-md-flex">
                        <div 
                            class="d-flex flex-column align-center justify-center w-100 h-100 pa-8"
                            style="background: linear-gradient(135deg, #1565C0 0%, #0D47A1 100%);"
                        >
                            <!-- DSWD Text Branding -->
                            <h1 
                                class="text-center mb-0 mt-4"
                                style="font-size: 4.5rem; font-weight: 900; letter-spacing: 0.15em; line-height: 1; color: #FBC02D; text-shadow: 3px 3px 6px rgba(0,0,0,0.4);"
                            >
                                DSWD
                            </h1>
                            <p 
                                class="text-center mb-8"
                                style="font-size: 0.9rem; font-weight: 500; letter-spacing: 0.05em; color: rgba(255,255,255,0.95);"
                            >
                                Department of Social Welfare and Development
                            </p>

                            <!-- Logo -->
                            <v-img
                                src="/images/dswd_logo.png"
                                width="160"
                                max-width="160"
                                class="mb-8"
                                style="filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));"
                            ></v-img>

                            <v-divider color="white" class="mb-8 opacity-25" style="width: 120px;"></v-divider>

                            <!-- System Name -->
                            <h2 class="text-h4 font-weight-bold text-white text-center mb-2">
                                DAMS
                            </h2>
                            <h3 class="text-subtitle-1 font-weight-medium text-white text-center mb-4" style="opacity: 0.9;">
                                District Assistance Management System
                            </h3>

                            <!-- Office Name -->
                            <v-chip color="warning" size="large" class="mt-4">
                                <v-icon start>mdi-map-marker</v-icon>
                                2nd District Office, Iloilo
                            </v-chip>

                            <!-- Tagline -->
                            <p class="text-body-2 text-white text-center mt-8" style="opacity: 0.7; max-width: 350px;">
                                Streamlining social welfare assistance for beneficiaries of the 2nd Congressional District
                            </p>
                        </div>
                    </v-col>

                    <!-- Right Panel: Login Form -->
                    <v-col cols="12" md="5" class="d-flex align-center justify-center">
                        <v-card 
                            class="mx-auto pa-8" 
                            max-width="420" 
                            width="100%"
                            elevation="0"
                            :class="{ 'ma-4': $vuetify.display.smAndDown }"
                        >
                            <!-- Mobile Logo -->
                            <div class="d-flex d-md-none justify-center mb-6">
                                <v-img
                                    src="/images/dswd_logo.png"
                                    width="80"
                                    max-width="80"
                                ></v-img>
                            </div>

                            <h3 class="text-h5 font-weight-bold text-center mb-1">
                                Welcome Back
                            </h3>
                            <p class="text-body-2 text-grey text-center mb-6">
                                Sign in to your account to continue
                            </p>

                            <!-- Status Message -->
                            <v-alert
                                v-if="status"
                                type="success"
                                variant="tonal"
                                class="mb-4"
                            >
                                {{ status }}
                            </v-alert>

                            <v-form @submit.prevent="submit">
                                <v-text-field
                                    v-model="form.email"
                                    label="Email Address"
                                    type="email"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-email"
                                    :error-messages="form.errors.email"
                                    autofocus
                                    required
                                    class="mb-2"
                                ></v-text-field>

                                <v-text-field
                                    v-model="form.password"
                                    label="Password"
                                    type="password"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-lock"
                                    :error-messages="form.errors.password"
                                    required
                                    class="mb-2"
                                ></v-text-field>

                                <div class="d-flex align-center justify-space-between mb-4">
                                    <v-checkbox
                                        v-model="form.remember"
                                        label="Remember me"
                                        density="compact"
                                        hide-details
                                    ></v-checkbox>

                                    <Link
                                        v-if="canResetPassword"
                                        :href="route('password.request')"
                                        class="text-primary text-decoration-none text-body-2"
                                    >
                                        Forgot password?
                                    </Link>
                                </div>

                                <v-btn
                                    type="submit"
                                    color="primary"
                                    size="large"
                                    block
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                >
                                    <v-icon start>mdi-login</v-icon>
                                    Sign In
                                </v-btn>
                            </v-form>

                            <!-- Footer -->
                            <p class="text-body-2 text-grey text-center mt-6">
                                Don't have an account?
                                <Link :href="route('register')" class="text-primary text-decoration-none font-weight-medium">
                                    Register
                                </Link>
                            </p>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</template>
