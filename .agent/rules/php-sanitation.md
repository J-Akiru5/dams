---
trigger: always_on
---

# 🧹 PROJECT DAMS - DATA SANITATION & INTEGRITY PROTOCOLS

## 1. THE "CLEAN INPUT" LAW (GLOBAL MUTATORS)
All data entering the database MUST be sanitized *before* saving. The AI must implement Laravel `Casts` or `Mutators` for these fields.

### A. Name Standardization (The "Caps Lock" Rule)
* **Target Fields:** `first_name`, `middle_name`, `last_name`, `barangay`.
* **Behavior:** Force **UPPERCASE** immediately upon input or import.
* **Code Implementation:**
  ```php
  protected function firstName(): Attribute {
      return Attribute::make(
          set: fn (string $value) => strtoupper(trim($value)),
      );
  }
```

### B. Mobile Number Normalization

- **Target Field:** `contact_number`
    
- **Behavior:**
    
    1. Strip all non-numeric characters (spaces, dashes, parentheses).
        
    2. Ensure the `09` prefix.
        
    3. **Reject** if length != 11 digits (unless empty).
        
- **AI Instruction:** "Create a custom Rule class `PhilippineMobileNumber`."
    

## 2. THE "LOOSE MATCH" STRATEGY (DUPLICATE DETECTION)

When checking for duplicates (`DuplicateCheckService`), the system must be lenient to catch "Typos" and "Phonetic" variations.

- **Normalization Logic (For Comparison Only):**
    
    - **Ñ / ñ** $\rightarrow$ Convert to `N`.
        
    - **Suffixes:** Map `JUNIOR` $\rightarrow$ `JR`, `SENIOR` $\rightarrow$ `SR`.
        
    - **Spaces:** Remove extra spaces inside names.
        
- **Algorithm:**
    
    - Use MySQL `SOUNDEX` or custom Levenshtein distance in PHP.
        
    - **Strict Match:** `Upper(Name) === Upper(Input)` (Flag: "Exact Match").
        
    - **Loose Match:** `Soundex(Name) === Soundex(Input)` (Flag: "Possible Duplicate").
        

## 3. GEOFENCING PROTOCOLS

- **Scope:** 2nd District Municipalities (`ALIMODIAN`, `LEGANES`, `LEON`, `NEW LUCENA`, `PAVIA`, `SAN MIGUEL`, `SANTA BARBARA`, `ZARRAGA`).
    
- **Validation Level:** **WARNING ONLY**.
    
    - If a user enters "ILOILO CITY", the system accepts it but displays a **Yellow Alert**: _"Notice: This municipality is outside the 2nd District scope."_
        
- **Import Behavior:** Do not fail the batch import for outside municipalities; just flag the row in the "Warnings" report.
    

## 4. FORM HANDLING (FRONTEND)

- **Input Masks:** Use `v-mask` or Vuetify rules to restrict typing in specific fields.
    
    - _Mobile:_ Allow only numbers. Max 11 chars.
        
    - _Amount:_ Allow numbers only. No `₱` symbol (display it as a prefix/suffix instead).
        
- **Debouncing:** All "Check as you type" fields (Names) must have a `500ms` debounce to prevent API spamming.