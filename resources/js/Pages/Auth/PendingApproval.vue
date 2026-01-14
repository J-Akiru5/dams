<script setup>
/**
 * PendingApproval.vue - Shown to users who are logged in but not yet activated
 */
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({});

const logout = () => {
    form.post(route('logout'));
};
</script>

<template>
    <Head title="Account Pending Approval" />

    <v-app>
        <v-main class="bg-grey-lighten-4">
            <v-container class="fill-height">
                <v-row justify="center" align="center">
                    <v-col cols="12" sm="8" md="6" lg="4">
                        <v-card class="pa-6 text-center" elevation="2">
                            <v-icon size="80" color="warning" class="mb-4">
                                mdi-clock-outline
                            </v-icon>

                            <h1 class="text-h5 font-weight-bold mb-2">
                                Account Pending Approval
                            </h1>

                            <p class="text-body-1 text-grey mb-6">
                                Your account has been registered but is waiting for administrator approval.
                                You will receive an email once your account has been activated.
                            </p>

                            <v-alert type="info" variant="tonal" class="mb-6 text-left">
                                <strong>What happens next?</strong>
                                <ul class="mt-2 mb-0">
                                    <li>A system administrator will review your registration</li>
                                    <li>Once approved, you'll be able to access the system</li>
                                    <li>Check your email for activation confirmation</li>
                                </ul>
                            </v-alert>

                            <v-btn
                                color="primary"
                                variant="outlined"
                                block
                                @click="logout"
                                :loading="form.processing"
                            >
                                <v-icon start>mdi-logout</v-icon>
                                Logout
                            </v-btn>
                        </v-card>
                    </v-col>
                </v-row>
            </v-container>
        </v-main>
    </v-app>
</template>
