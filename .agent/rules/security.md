---
trigger: always_on
---

# 🛡️ PROJECT DAMS - SECURITY & AUDIT PROTOCOLS

## 1. THE "GLASS HOUSE" LAW (IMMUTABLE AUDIT TRAILS)
Every significant interaction with the database must be recorded.
* **Library:** Use `spatie/laravel-activitylog`.
* **Scope of Logging:**
    * **Auth:** Login, Logout, Failed Login Attempts.
    * **Write:** Create, Update, Delete (Soft Delete) of Beneficiaries.
    * **Critical Read:** "Export to Excel" (Must log WHO downloaded the list).
    * **Logic Override:** Any use of the "Force Proceed" button on the 3-Month Rule.
* **Log Format:** "[User Name] performed [Action] on [Subject] (ID: X). Justification: [Reason if applicable]."

## 2. SESSION SECURITY (THE "WALK-AWAY" PROTOCOL)
Since this is an office environment where staff might leave desks unattended:
* **Session Lifetime:** Set `config/session.php` lifetime to **15 Minutes**.
* **"Sudo" Mode:** Require password re-entry for critical actions (e.g., Deleting a record, Changing User Roles).
    * *AI Instruction:* Use Laravel's `password.confirm` middleware for these routes.

## 3. ROLE-BASED ACCESS CONTROL (RBAC) PREPARATION
Even though the MVP has "Same Access" for all, the Codebase MUST support strict separation from Day 1.
* **The "Super Admin" Trait:** Create a Seeder that defines an `Admin` role vs. `Staff` role.
* **Policy Gates:** Use Laravel Policies (`BeneficiaryPolicy`).
    * `can('delete')` -> Only Admin.
    * `can('override_eligibility')` -> Only Admin (or authorized Staff).
    * *Current State:* Assign both permissions to "Staff" for now, but keep the *logic* separate in the code.

## 4. DATA PRIVACY ACT (DPA) COMPLIANCE
* **Soft Deletes:** NEVER permanently delete a beneficiary record. Use `SoftDeletes` trait. This preserves the history for COA (Commission on Audit) reviews.
* **Export Sanitization:** When generating Excel reports for "Public Posting" (if any), strictly exclude sensitive columns like `contact_number` or precise `birthdate` (show Age only).

## 5. LOCALHOST HARDENING
* **Debug Mode:** Even on Localhost, if "Live" for staff, set `APP_DEBUG=false` to prevent leaking stack traces (database credentials) to employees if an error occurs.
* **File Uploads:**
    * **Strict Types:** Allow ONLY `.xlsx`, `.xls` for imports.
    * **Sanitize Filenames:** Rename uploaded files to `[Timestamp]_[Hash].[ext]` to prevent overwriting or executable file attacks.