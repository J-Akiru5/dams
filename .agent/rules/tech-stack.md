---
trigger: always_on
---

# 🛠️ PROJECT DAMS - TECHNOLOGY STACK (LOCALHOST STANDARD)

## 1. CORE ARCHITECTURE ("THE GOLDEN STACK")
We use the **LIV** Stack (Laravel, Inertia, Vue) for maximum velocity and stability.
* **Backend:** Laravel 10.x / 11.x
* **Frontend:** Vue 3 (Composition API `<script setup>`)
* **Glue:** Inertia.js (Server-driven routing)
* **Styling:** Vuetify 3 (Material Design) + Tailwind CSS (for layout utilities)

## 2. BACKEND DEPENDENCIES (MANDATORY)
The AI must only use these approved packages. Do not suggest alternatives without approval.
* **Auth:** `laravel/breeze` (Vue/Inertia flavor).
* **Excel:** `maatwebsite/excel` (For batch imports/exports).
* **Roles:** `spatie/laravel-permission` (Even if only 1 role exists now, we implement this to future-proof).
* **Audit:** `spatie/laravel-activitylog` (Logs every `create`, `update`, `delete` action).
* **PDF:** `barryvdh/laravel-dompdf` (For printing Eligibility Certificates).

## 3. FRONTEND ECOSYSTEM (VUE 3)
* **State:** `pinia` (For global user session and "Toast" notification queue).
* **Utils:** `@vueuse/core` (Specifically `useDebounceFn` for search and `useLocalStorage` for theme prefs).
* **HTTP:** `axios` (Standard with Laravel).
* **Icons:** `@mdi/font` (Material Design Icons).

## 4. STRICT CODING STANDARDS
### A. The "Controller" Rule (Inertia)
* Controllers must return `Inertia::render('PageComponent', $data)`.
* **NEVER** return Blade views (`view()`) unless generating a PDF.
* **NEVER** return raw JSON (`response()->json()`) unless it's an internal API call for a specific component (rare).

### B. The "Validation" Rule
* Form Requests (`php artisan make:request`) are mandatory for `store()` and `update()`.
* Logic for "3-Month Eligibility" belongs in a **Service Class** (`EligibilityService`), NOT the Controller.

### C. The "Shared Props" Rule (Middleware)
* Flash messages (Success/Error) must be passed via `HandleInertiaRequests.php`.
* *AI Instruction:* "Map `page.props.flash` to a global Vuetify Snackbar in the `MainLayout.vue`."

## 5. LOCALHOST OPTIMIZATIONS
* **Filesystem:** Use the `public` disk for uploads, as S3 is not available.
* **Queues:** Use `database` driver for queues (Batch Imports). Do not use Redis (keeps the localhost setup simple).