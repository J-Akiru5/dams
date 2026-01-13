---
trigger: always_on
---

# 🏛️ PROJECT DAMS - BUSINESS LOGIC & GOVERNMENT RULES

## 1. THE "ELIGIBILITY ENGINE" (THE 3-MONTH RULE)
This is the core constraint of the system. The AI must enforce this logic strictly.

### A. The Calculation
* **Logic:** A beneficiary is **BLOCKED** from new assistance if their `last_availment_date` is within **90 days** (not 3 months) of the current request.
* **Formula:** `$daysDiff = Carbon::parse($lastDate)->diffInDays(now());`
* **Status Outputs:**
    * `ELIGIBLE`: If `$daysDiff > 90` or `last_availment_date` is NULL.
    * `BLOCKED`: If `$daysDiff <= 90`.
    * **Message:** "Availment Refresh Date: [Date + 91 Days]. Days Remaining: [X]."

### B. The "Family" Constraint (Optional Strictness)
* **Context:** DSWD guidelines often apply limits per *family*, not just per individual.
* **Implementation:** If a beneficiary shares the same **Surname** AND **Address (Barangay)** with a recently served client, flag it as a `HOUSEHOLD_WARNING`.
    * *AI Instruction:* "Do not auto-block, but show a yellow alert: 'Potential Household Duplicate: [Name] (Family Member?) served on [Date]'."

## 2. ASSISTANCE CATEGORIES & REQUIREMENTS
The system must validate different requirements based on the `assistance_type`.

### A. Medical Assistance
* **Required Fields:** `Hospital/Clinic Name`, `Diagnosis`.
* **Attachment Check:** Prompt user to confirm `Medical Abstract` or `Prescription` is on file.

### B. Burial Assistance
* **Required Fields:** `Name of Deceased`, `Relationship to Beneficiary`.
* **Validation:** The `Name of Deceased` CANNOT be the same as the `Beneficiary Name` (Logical Error).

### C. Educational Assistance
* **Required Fields:** `Student Name`, `School Name`.
* **Limit:** Warning if `Amount > 5000` (Typical cap, adjustable via config).

## 3. THE "CROSS-MATCHING" PROTOCOL
Before any new record is saved, the system must perform a "Pre-Flight Check."
1.  **Internal DB Check:** Scan local database for duplicates.
2.  **Global Blocklist (Future Proofing):** Create a placeholder table `blocked_beneficiaries` (for blacklisted individuals due to fraud) and check against it.

## 4. OVERRIDE PROTOCOLS (THE "MAYOR'S PERMIT")
There are edge cases where the 3-month rule is waived (e.g., Fire Victims, Critical Dialysis).
* **Mechanism:** Allow a "Force Proceed" button on the `BLOCKED` alert.
* **Requirement:** User MUST enter a `justification_remarks` (e.g., "Special instruction by Cong. [Name]").
* **Audit:** This specific action triggers a `critical` log entry in `spatie/activity-log`.

## 5. REPORTING LOGIC
* **Quarterly Reports:** Group data by `Barangay` and `Assistance Type`.
* **Summary Metrics:**
    * "Total Disbursed"
    * "Unique Individuals Served" vs "Total Transactions"