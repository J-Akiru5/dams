<?php

namespace Database\Seeders;

use App\Models\Beneficiary;
use App\Models\AssistanceLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BeneficiarySeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates comprehensive test data covering:
     * - All 8 municipalities + 1 out-of-district
     * - ELIGIBLE, BLOCKED, and edge-case statuses
     * - Duplicate name scenarios
     */
    public function run(): void
    {
        $staffUser = User::where('email', 'staff@dams.local')->first();
        $staffId = $staffUser?->id ?? 1;

        // =========================================================================
        // ELIGIBLE BENEFICIARIES (No assistance or last assistance > 90 days)
        // =========================================================================
        
        // Never received assistance
        $b1 = Beneficiary::create([
            'last_name' => 'DELA CRUZ',
            'first_name' => 'JUAN',
            'middle_name' => 'SANTOS',
            'suffix' => null,
            'birthdate' => '1985-05-15',
            'sex' => 'MALE',
            'barangay' => 'POBLACION',
            'municipality' => 'PAVIA',
            'contact_number' => '09171234567',
        ]);

        // Last assistance was 100 days ago (ELIGIBLE)
        $b2 = Beneficiary::create([
            'last_name' => 'GARCIA',
            'first_name' => 'MARIA',
            'middle_name' => 'LOPEZ',
            'birthdate' => '1990-08-22',
            'sex' => 'FEMALE',
            'barangay' => 'BAGUMBAYAN',
            'municipality' => 'SANTA BARBARA',
            'contact_number' => '09181234567',
        ]);
        AssistanceLog::create([
            'beneficiary_id' => $b2->id,
            'assistance_type' => 'MEDICAL',
            'amount' => 5000.00,
            'availment_date' => Carbon::now()->subDays(100),
            'hospital_name' => 'Western Visayas Medical Center',
            'diagnosis' => 'Hypertension',
            'created_by' => $staffId,
        ]);

        // Last assistance was exactly 91 days ago (ELIGIBLE - edge case)
        $b3 = Beneficiary::create([
            'last_name' => 'REYES',
            'first_name' => 'PEDRO',
            'birthdate' => '1978-12-03',
            'sex' => 'MALE',
            'barangay' => 'CABUBUGAN',
            'municipality' => 'LEGANES',
        ]);
        AssistanceLog::create([
            'beneficiary_id' => $b3->id,
            'assistance_type' => 'BURIAL',
            'amount' => 10000.00,
            'availment_date' => Carbon::now()->subDays(91),
            'deceased_name' => 'ELENA REYES',
            'deceased_relationship' => 'MOTHER',
            'created_by' => $staffId,
        ]);

        // =========================================================================
        // BLOCKED BENEFICIARIES (Last assistance <= 90 days)
        // =========================================================================

        // Last assistance was 30 days ago (BLOCKED - 60 days remaining)
        $b4 = Beneficiary::create([
            'last_name' => 'SANTOS',
            'first_name' => 'ANA',
            'middle_name' => 'BAUTISTA',
            'birthdate' => '1995-03-18',
            'sex' => 'FEMALE',
            'barangay' => 'SAN ISIDRO',
            'municipality' => 'LEON',
            'contact_number' => '09191234567',
        ]);
        AssistanceLog::create([
            'beneficiary_id' => $b4->id,
            'assistance_type' => 'EDUCATIONAL',
            'amount' => 3000.00,
            'availment_date' => Carbon::now()->subDays(30),
            'student_name' => 'JOSE SANTOS',
            'school_name' => 'Leon National High School',
            'created_by' => $staffId,
        ]);

        // Last assistance was exactly 90 days ago (BLOCKED - edge case, 0 days remaining)
        $b5 = Beneficiary::create([
            'last_name' => 'CRUZ',
            'first_name' => 'ROBERTO',
            'suffix' => 'JR',
            'birthdate' => '1988-07-25',
            'sex' => 'MALE',
            'barangay' => 'AREVALO',
            'municipality' => 'NEW LUCENA',
        ]);
        AssistanceLog::create([
            'beneficiary_id' => $b5->id,
            'assistance_type' => 'MEDICAL',
            'amount' => 8000.00,
            'availment_date' => Carbon::now()->subDays(90),
            'hospital_name' => 'Iloilo Mission Hospital',
            'diagnosis' => 'Dengue Fever',
            'created_by' => $staffId,
        ]);

        // Same-day assistance (BLOCKED - 90 days remaining)
        $b6 = Beneficiary::create([
            'last_name' => 'FERNANDEZ',
            'first_name' => 'GLORIA',
            'birthdate' => '1965-11-30',
            'sex' => 'FEMALE',
            'barangay' => 'AGBOY',
            'municipality' => 'SAN MIGUEL',
        ]);
        AssistanceLog::create([
            'beneficiary_id' => $b6->id,
            'assistance_type' => 'MEDICAL',
            'amount' => 15000.00,
            'availment_date' => Carbon::today(),
            'hospital_name' => 'St. Paul Hospital',
            'diagnosis' => 'Dialysis',
            'created_by' => $staffId,
        ]);

        // =========================================================================
        // DUPLICATE NAME SCENARIOS (For testing DuplicateCheckService)
        // =========================================================================

        // Exact duplicate name, different birthdate
        Beneficiary::create([
            'last_name' => 'DELA CRUZ',
            'first_name' => 'JUAN',
            'middle_name' => 'MARTINEZ',
            'birthdate' => '1992-02-14',
            'sex' => 'MALE',
            'barangay' => 'POBLACION',
            'municipality' => 'ZARRAGA',
        ]);

        // Similar name (DELACRUZ vs DELA CRUZ)
        Beneficiary::create([
            'last_name' => 'DELACRUZ',
            'first_name' => 'JUAN',
            'birthdate' => '1985-05-15',
            'sex' => 'MALE',
            'barangay' => 'BURAY',
            'municipality' => 'ALIMODIAN',
        ]);

        // Name with Ñ character
        Beneficiary::create([
            'last_name' => 'NIÑO',
            'first_name' => 'CARLOS',
            'birthdate' => '1980-09-08',
            'sex' => 'MALE',
            'barangay' => 'BONGOL',
            'municipality' => 'LEON',
        ]);

        // Same person with suffix variation
        Beneficiary::create([
            'last_name' => 'CRUZ',
            'first_name' => 'ROBERTO',
            'suffix' => 'JUNIOR',
            'birthdate' => '1988-07-25',
            'sex' => 'MALE',
            'barangay' => 'POBLACION',
            'municipality' => 'PAVIA',
        ]);

        // =========================================================================
        // OUT-OF-DISTRICT BENEFICIARY (Geofencing warning test)
        // =========================================================================

        Beneficiary::create([
            'last_name' => 'VILLANUEVA',
            'first_name' => 'RICARDO',
            'birthdate' => '1975-04-20',
            'sex' => 'MALE',
            'barangay' => 'MOLO',
            'municipality' => 'OTHER',
            'municipality_other' => 'ILOILO CITY',
            'contact_number' => '09201234567',
        ]);

        // =========================================================================
        // ADDITIONAL BENEFICIARIES FOR EACH MUNICIPALITY
        // =========================================================================

        $municipalities = ['ALIMODIAN', 'LEGANES', 'LEON', 'NEW LUCENA', 'PAVIA', 'SAN MIGUEL', 'SANTA BARBARA', 'ZARRAGA'];
        $barangays = ['POBLACION', 'SAN JOSE', 'SAN PEDRO', 'SAN JUAN', 'SAN PABLO', 'SAN MARCOS'];
        $firstNames = ['JOSE', 'MARIA', 'PABLO', 'ROSA', 'ANTONIO', 'ELENA', 'MIGUEL', 'TERESA'];
        $lastNames = ['GONZALES', 'TORRES', 'RAMOS', 'BAUTISTA', 'MENDOZA', 'AQUINO', 'VALENCIA', 'CASTILLO'];

        foreach ($municipalities as $index => $municipality) {
            for ($i = 0; $i < 3; $i++) {
                $beneficiary = Beneficiary::create([
                    'last_name' => $lastNames[($index + $i) % count($lastNames)],
                    'first_name' => $firstNames[($index + $i) % count($firstNames)],
                    'birthdate' => Carbon::now()->subYears(rand(25, 65))->subDays(rand(1, 365)),
                    'sex' => $i % 2 === 0 ? 'MALE' : 'FEMALE',
                    'barangay' => $barangays[$i % count($barangays)],
                    'municipality' => $municipality,
                ]);

                // Add random assistance to some
                if ($i === 1) {
                    AssistanceLog::create([
                        'beneficiary_id' => $beneficiary->id,
                        'assistance_type' => ['MEDICAL', 'BURIAL', 'EDUCATIONAL'][rand(0, 2)],
                        'amount' => rand(2000, 15000),
                        'availment_date' => Carbon::now()->subDays(rand(1, 150)),
                        'created_by' => $staffId,
                    ]);
                }
            }
        }
    }
}
