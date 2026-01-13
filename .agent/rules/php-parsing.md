---
trigger: always_on
---

# ⚙️ PROJECT DAMS - EXCEL PARSING & BATCH PROTOCOLS

## 1. THE "MEMORY SAFETY" LAW (CHUNKING STRATEGY)
The system must be capable of importing 50,000+ rows on a standard Localhost PC without memory exhaustion.
* **Mandatory Interfaces:** All Import classes MUST implement:
    * `ToModel` (or `ToCollection` for complex logic)
    * `WithChunkReading` (Chunk Size: `1000`)
    * `WithBatchInserts` (Batch Size: `1000`)
* **Prohibited:** Never load the entire file into memory (`$data = Excel::toArray(...)`) unless the file is proven to be < 500 rows.

## 2. THE "FAIL-SAFE" REPORTING LOOP
When a batch import has errors, the system must NOT rollback the valid rows. It must "Save the Good, Report the Bad."

### A. The "SkipsOnFailure" Protocol
* Implement `SkipsOnFailure` interface.
* **Logic:**
    1. Valid rows are inserted immediately.
    2. Failed rows (Validation Exceptions) are caught.
    3. **Post-Process:** The system automatically generates a new `.xlsx` file named `Import_Errors_[Timestamp].xlsx`.
* **The Error File Structure:**
    * Copy the *exact* row data from the original file.
    * **Append Column Z:** `FAILURE_REASON` (e.g., *"Duplicate: JUAN CRUZ matches existing record"*, *"Invalid Date: 13/32/2023"*).

## 3. DATA TRANSFORMATION RULES (PHP LOGIC)

### A. Strict Date Parsing (No Guesswork)
Excel dates are notorious. The AI must use this exact logic:
```php
public function prepareForValidation($data, $index)
{
    // If it's a numeric Excel timestamp (e.g., 44567)
    if (is_numeric($data['birthdate'])) {
        $data['birthdate'] = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($data['birthdate'])->format('Y-m-d');
    }
    
    // If it's unparseable garbage
    if (!strtotime($data['birthdate'])) {
         throw new \Exception("Row $index: Invalid Date Format. Use YYYY-MM-DD.");
    }

    return $data;
}
````

### B. The "Lookup" Optimization

Do not run a DB query for _every single row_ to check duplicates (N+1 Problem).

- **Strategy:**
    
    1. Collect all `first_name` + `last_name` pairs in the current Chunk.
        
    2. Run **one** query: `WhereIn(...)` to find existing matches.
        
    3. Filter the chunk in PHP memory against this list.
        

## 4. VALIDATION RULES (PER ROW)

Inside the `rules()` method:

- `LAST_NAME`: `required|string|regex:/^[A-Z\s\-]+$/` (Enforce Uppercase/Hyphens only).
    
- `MUNICIPALITY`: `required|in:PAVIA,LEGANES,SANTA BARBARA...` (Validate against the 2nd District Enums).
    
- `AVAIL_DATE`: `required|date|before_or_equal:today`.