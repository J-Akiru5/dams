<script setup>
/**
 * Register.vue - Government Design System Registration Page
 * 
 * Features:
 * - Split-screen layout matching Login page
 * - Vuetify 3 form components
 * - Password confirmation
 */
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Register - DAMS" />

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
                            <!-- System Name -->
                            <h1 
                                class="text-center mb-3"
                                style="font-size: 5rem; font-weight: 900; letter-spacing: 0.1em; color: #FBC02D; text-shadow: 3px 3px 6px rgba(0,0,0,0.4);"
                            >
                                DAMS
                            </h1>
                            <h2 class="text-h6 font-weight-medium text-white text-center mb-8" style="opacity: 0.95;">
                                District Assistance Management System
                            </h2>

                            <!-- Tagline -->
                            <p class="text-body-2 text-white text-center" style="opacity: 0.7; max-width: 350px;">
                                Join the system to manage social welfare assistance
                            </p>
                        </div>
                    </v-col>

                    <!-- Right Panel: Register Form -->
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
                                Create Account
                            </h3>
                            <p class="text-body-2 text-grey text-center mb-6">
                                Register for a new DAMS account
                            </p>

                            <v-form @submit.prevent="submit">
                                <v-text-field
                                    v-model="form.name"
                                    label="Full Name"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-account"
                                    :error-messages="form.errors.name"
                                    autofocus
                                    required
                                    class="mb-2"
                                ></v-text-field>

                                <v-text-field
                                    v-model="form.email"
                                    label="Email Address"
                                    type="email"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-email"
                                    :error-messages="form.errors.email"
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
                                    hint="Minimum 8 characters"
                                    required
                                    class="mb-2"
                                ></v-text-field>

                                <v-text-field
                                    v-model="form.password_confirmation"
                                    label="Confirm Password"
                                    type="password"
                                    variant="outlined"
                                    prepend-inner-icon="mdi-lock-check"
                                    required
                                    class="mb-4"
                                ></v-text-field>

                                <v-btn
                                    type="submit"
                                    color="primary"
                                    size="large"
                                    block
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                >
                                    <v-icon start>mdi-account-plus</v-icon>
                                    Create Account
                                </v-btn>
                            </v-form>

                            <!-- Footer -->
                            <p class="text-body-2 text-grey text-center mt-6">
                                Already have an account?
                                <Link :href="route('login')" class="text-primary text-decoration-none font-weight-medium">
                                    Sign In
                                </Link>
                            </p>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</template>
