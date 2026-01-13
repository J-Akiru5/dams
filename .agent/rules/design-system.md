---
trigger: always_on
---

# 🏛️ PROJECT DAMS - VISUAL CONSTITUTION (GOVERNMENT STANDARD)

## 1. CORE PHILOSOPHY ("THE CIVIL SERVANT")
**Vibe:** Utilitarian, High-Contrast, Accessible, "Paper-Digital" Hybrid.

* **The "Paper" Law:** The application background is ALWAYS White (`#FFFFFF`) or Light Gray (`#F8F9FA`). There is no Dark Mode. This ensures printability and clarity under harsh office lighting.
* **Information Density:** Prioritize data visibility over white space. Staff need to see 20+ rows of beneficiaries at once, similar to Excel.
* **No Ambiguity:** Buttons and statuses must use standard semantic colors (Green = Go, Red = Stop). No subtle gradients.

## 2. PRIMITIVES (THE ATOMS)

### A. Color Palette (DSWD Identity)
**Canvas:**
* `bg-paper`: `#FFFFFF` (Card/Panel backgrounds)
* `bg-canvas`: `#F3F4F6` (Gray-100 - Application background)

**Brand & Action:**
* `primary-blue`: `#1976D2` (Blue-700) → Primary Buttons, Navigation Bars, Active States.
* `dswd-red`: `#D32F2F` (Red-700) → Critical Actions, "Blocked" Status, Branding Accents.
* `gov-gold`: `#FBC02D` (Yellow-700) → Warnings, "Potential Duplicate".

**Text & Borders:**
* `text-ink`: `#212121` (Almost Black - High readability).
* `border-structural`: `#E0E0E0` (Gray-300 - Distinct boundaries).

### B. Typography
**Font Family:** `Roboto` (Vuetify Default) or `Open Sans`.
* **Headings:** Bold, Uppercase for Section Titles (e.g., "BENEFICIARY PROFILE").
* **Data Cells:** Monospace for Numbers/Dates (`JetBrains Mono` or `Roboto Mono`) to ensure alignment.
* **Body:** Regular weight, strictly `14px` or `16px` (Legible size).

## 3. COMPONENT ARCHITECTURE (Vuetify 3 Specifics)

### A. Data Tables (`v-data-table`)
* **Density:** Always `density="compact"` to maximize visible rows.
* **Striping:** `striped` prop enabled for horizontal readability.
* **Borders:** `bordered` prop enabled.
* **Headers:** Uppercase, Bold, `bg-grey-lighten-3`.

### B. Status Chips (`v-chip`)
Used for Eligibility and 3-Month Rule feedback.
* **ELIGIBLE:** Color `success` (Green), Variant `flat`.
* **BLOCKED:** Color `error` (Red), Variant `flat`.
* **DUPLICATE:** Color `warning` (Orange), Variant `flat`.

### C. Forms (`v-text-field`)
* **Variant:** `variant="outlined"` (Standard Material Design).
* **Validation:** Error messages must appear **below** the input in Red.
* **Labels:** Persistent and Descriptive (e.g., "Last Name" not just "Name").

## 4. LAYOUT & NAVIGATION
* **Sidebar (`v-navigation-drawer`):** Fixed Left. Dark Blue (`#1565C0`) background with White text.
* **Top Bar (`v-app-bar`):** Minimal height. Contains "Breadcrumbs" for navigation history (e.g., *Home > Beneficiaries > Add New*).

## 5. ACCESSIBILITY & PRINT
* **Contrast Ratio:** All text must pass WCAG AA standards.
* **Print Styles:** CSS `@media print` must hide the Sidebar and Navigation, rendering only the `v-main` content in black and white.