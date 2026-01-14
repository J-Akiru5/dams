<script setup>
/**
 * Users/Index.vue - Admin User Management Page
 * 
 * Features:
 * - Data table with user list
 * - Filters: search, status, role
 * - Actions: activate/deactivate, edit, reset password, delete
 */
import { ref, reactive, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
});

// Filters
const filters = reactive({
    search: props.filters.search || '',
    status: props.filters.status || '',
    role: props.filters.role || '',
});

const applyFilters = () => {
    router.get(route('users.index'), filters, { preserveState: true });
};

const clearFilters = () => {
    filters.search = '';
    filters.status = '';
    filters.role = '';
    applyFilters();
};

// Edit Dialog
const editDialog = ref(false);
const editingUser = ref(null);
const editForm = useForm({
    name: '',
    email: '',
    department: '',
    role: '',
});

const openEditDialog = (user) => {
    editingUser.value = user;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.department = user.department || '';
    editForm.role = user.role;
    editDialog.value = true;
};

const saveUser = () => {
    editForm.patch(route('users.update', editingUser.value.id), {
        onSuccess: () => {
            editDialog.value = false;
        },
    });
};

// Reset Password Dialog
const passwordDialog = ref(false);
const passwordUser = ref(null);
const passwordForm = useForm({
    password: '',
    password_confirmation: '',
});

const openPasswordDialog = (user) => {
    passwordUser.value = user;
    passwordForm.reset();
    passwordDialog.value = true;
};

const resetPassword = () => {
    passwordForm.post(route('users.reset-password', passwordUser.value.id), {
        onSuccess: () => {
            passwordDialog.value = false;
        },
    });
};

// Toggle Active
const toggleActive = (user) => {
    router.post(route('users.toggle-active', user.id));
};

// Delete User
const deleteUser = (user) => {
    if (confirm(`Are you sure you want to delete ${user.name}?`)) {
        router.delete(route('users.destroy', user.id));
    }
};

// Restore User
const restoreUser = (user) => {
    router.post(route('users.restore', user.id));
};

// Table headers
const headers = [
    { title: 'Name', key: 'name' },
    { title: 'Email', key: 'email' },
    { title: 'Role', key: 'role' },
    { title: 'Status', key: 'status', sortable: false },
    { title: 'Last Login', key: 'last_login_at' },
    { title: 'Actions', key: 'actions', sortable: false, align: 'center' },
];
</script>

<template>
    <MainLayout>
        <template #header>
            <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-account-cog</v-icon>
                <span class="text-h6 font-weight-bold">USER MANAGEMENT</span>
            </div>
        </template>

        <!-- Filters -->
        <v-card class="mb-4">
            <v-card-text>
                <v-row>
                    <v-col cols="12" md="4">
                        <v-text-field
                            v-model="filters.search"
                            label="Search by name or email"
                            prepend-inner-icon="mdi-magnify"
                            variant="outlined"
                            density="compact"
                            hide-details
                            clearable
                            @keyup.enter="applyFilters"
                        ></v-text-field>
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="filters.status"
                            :items="[
                                { title: 'All Users', value: '' },
                                { title: 'Active', value: 'active' },
                                { title: 'Inactive', value: 'inactive' },
                                { title: 'Deleted', value: 'deleted' },
                            ]"
                            label="Status"
                            variant="outlined"
                            density="compact"
                            hide-details
                        ></v-select>
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="filters.role"
                            :items="[{ title: 'All Roles', value: '' }, ...roles.map(r => ({ title: r, value: r }))]"
                            label="Role"
                            variant="outlined"
                            density="compact"
                            hide-details
                        ></v-select>
                    </v-col>
                    <v-col cols="12" md="2" class="d-flex gap-2">
                        <v-btn color="primary" @click="applyFilters">
                            <v-icon start>mdi-filter</v-icon>
                            Filter
                        </v-btn>
                        <v-btn variant="outlined" @click="clearFilters">
                            Clear
                        </v-btn>
                    </v-col>
                </v-row>
            </v-card-text>
        </v-card>

        <!-- Users Table -->
        <v-card>
            <v-data-table
                :headers="headers"
                :items="users.data"
                density="compact"
                class="elevation-0"
            >
                <template #item.name="{ item }">
                    <div>
                        <span class="font-weight-medium">{{ item.name }}</span>
                        <div v-if="item.department" class="text-caption text-grey">
                            {{ item.department }}
                        </div>
                    </div>
                </template>

                <template #item.role="{ item }">
                    <v-chip
                        :color="item.role === 'admin' ? 'error' : 'primary'"
                        size="small"
                    >
                        {{ item.role }}
                    </v-chip>
                </template>

                <template #item.status="{ item }">
                    <v-chip
                        v-if="item.is_deleted"
                        color="grey"
                        size="small"
                        variant="flat"
                    >
                        <v-icon start size="small">mdi-delete</v-icon>
                        Deleted
                    </v-chip>
                    <v-chip
                        v-else-if="item.is_active"
                        color="success"
                        size="small"
                        variant="flat"
                    >
                        <v-icon start size="small">mdi-check-circle</v-icon>
                        Active
                    </v-chip>
                    <v-chip
                        v-else
                        color="warning"
                        size="small"
                        variant="flat"
                    >
                        <v-icon start size="small">mdi-clock</v-icon>
                        Pending
                    </v-chip>
                </template>

                <template #item.last_login_at="{ item }">
                    <span class="text-caption">{{ item.last_login_at || 'Never' }}</span>
                </template>

                <template #item.actions="{ item }">
                    <div class="d-flex gap-1 justify-center">
                        <v-tooltip text="Edit">
                            <template #activator="{ props }">
                                <v-btn
                                    v-bind="props"
                                    icon="mdi-pencil"
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    @click="openEditDialog(item)"
                                    :disabled="item.is_deleted"
                                ></v-btn>
                            </template>
                        </v-tooltip>

                        <v-tooltip :text="item.is_active ? 'Deactivate' : 'Activate'">
                            <template #activator="{ props }">
                                <v-btn
                                    v-bind="props"
                                    :icon="item.is_active ? 'mdi-account-off' : 'mdi-account-check'"
                                    size="small"
                                    variant="text"
                                    :color="item.is_active ? 'warning' : 'success'"
                                    @click="toggleActive(item)"
                                    :disabled="item.is_deleted"
                                ></v-btn>
                            </template>
                        </v-tooltip>

                        <v-tooltip text="Reset Password">
                            <template #activator="{ props }">
                                <v-btn
                                    v-bind="props"
                                    icon="mdi-lock-reset"
                                    size="small"
                                    variant="text"
                                    color="info"
                                    @click="openPasswordDialog(item)"
                                    :disabled="item.is_deleted"
                                ></v-btn>
                            </template>
                        </v-tooltip>

                        <v-tooltip v-if="item.is_deleted" text="Restore">
                            <template #activator="{ props }">
                                <v-btn
                                    v-bind="props"
                                    icon="mdi-restore"
                                    size="small"
                                    variant="text"
                                    color="success"
                                    @click="restoreUser(item)"
                                ></v-btn>
                            </template>
                        </v-tooltip>
                        <v-tooltip v-else text="Delete">
                            <template #activator="{ props }">
                                <v-btn
                                    v-bind="props"
                                    icon="mdi-delete"
                                    size="small"
                                    variant="text"
                                    color="error"
                                    @click="deleteUser(item)"
                                ></v-btn>
                            </template>
                        </v-tooltip>
                    </div>
                </template>
            </v-data-table>
        </v-card>

        <!-- Edit User Dialog -->
        <v-dialog v-model="editDialog" max-width="500">
            <v-card>
                <v-card-title class="bg-primary text-white">
                    <v-icon class="mr-2">mdi-account-edit</v-icon>
                    Edit User
                </v-card-title>
                <v-card-text class="pt-4">
                    <v-form @submit.prevent="saveUser">
                        <v-text-field
                            v-model="editForm.name"
                            label="Full Name"
                            variant="outlined"
                            :error-messages="editForm.errors.name"
                            class="mb-2"
                        ></v-text-field>
                        <v-text-field
                            v-model="editForm.email"
                            label="Email"
                            type="email"
                            variant="outlined"
                            :error-messages="editForm.errors.email"
                            class="mb-2"
                        ></v-text-field>
                        <v-text-field
                            v-model="editForm.department"
                            label="Department"
                            variant="outlined"
                            class="mb-2"
                        ></v-text-field>
                        <v-select
                            v-model="editForm.role"
                            :items="roles"
                            label="Role"
                            variant="outlined"
                            :error-messages="editForm.errors.role"
                        ></v-select>
                    </v-form>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn variant="text" @click="editDialog = false">Cancel</v-btn>
                    <v-btn color="primary" @click="saveUser" :loading="editForm.processing">
                        Save Changes
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Reset Password Dialog -->
        <v-dialog v-model="passwordDialog" max-width="400">
            <v-card>
                <v-card-title class="bg-warning text-white">
                    <v-icon class="mr-2">mdi-lock-reset</v-icon>
                    Reset Password
                </v-card-title>
                <v-card-text class="pt-4">
                    <p class="text-body-2 mb-4">
                        Set a new password for <strong>{{ passwordUser?.name }}</strong>
                    </p>
                    <v-form @submit.prevent="resetPassword">
                        <v-text-field
                            v-model="passwordForm.password"
                            label="New Password"
                            type="password"
                            variant="outlined"
                            :error-messages="passwordForm.errors.password"
                            class="mb-2"
                        ></v-text-field>
                        <v-text-field
                            v-model="passwordForm.password_confirmation"
                            label="Confirm Password"
                            type="password"
                            variant="outlined"
                        ></v-text-field>
                    </v-form>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn variant="text" @click="passwordDialog = false">Cancel</v-btn>
                    <v-btn color="warning" @click="resetPassword" :loading="passwordForm.processing">
                        Reset Password
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </MainLayout>
</template>
