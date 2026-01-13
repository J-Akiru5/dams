<?php

namespace App\Services;

use App\Models\Beneficiary;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Duplicate Check Service
 * 
 * Fuzzy matching for potential duplicate beneficiaries.
 * Uses normalization (Ñ→N, suffix handling) and SOUNDEX for loose matching.
 */
class DuplicateCheckService
{
    /**
     * Suffix mappings for normalization.
     */
    protected const SUFFIX_MAPPINGS = [
        'JUNIOR' => 'JR',
        'SENIOR' => 'SR',
        'SECOND' => 'II',
        'THIRD' => 'III',
        'FOURTH' => 'IV',
    ];

    /**
     * Find potential duplicate matches for the given data.
     * 
     * @param array $data ['first_name', 'last_name', 'birthdate']
     * @param int|null $excludeId Exclude a specific beneficiary (for updates)
     */
    public function findPotentialMatches(array $data, ?int $excludeId = null): Collection
    {
        $normalized = $this->normalize($data);
        
        // Query for exact matches
        $exactQuery = Beneficiary::query()
            ->where('last_name', $normalized['last_name'])
            ->where('first_name', $normalized['first_name']);
        
        if (!empty($data['birthdate'])) {
            $exactQuery->where('birthdate', $data['birthdate']);
        }
        
        if ($excludeId) {
            $exactQuery->where('id', '!=', $excludeId);
        }
        
        $exactMatches = $exactQuery->get()->map(function ($beneficiary) {
            $beneficiary->match_type = 'EXACT';
            return $beneficiary;
        });

        // Query for SOUNDEX loose matches (phonetic similarity)
        $soundexQuery = Beneficiary::query()
            ->whereRaw('SOUNDEX(last_name) = SOUNDEX(?)', [$normalized['last_name']])
            ->whereRaw('SOUNDEX(first_name) = SOUNDEX(?)', [$normalized['first_name']])
            // Exclude exact matches to avoid duplicates
            ->where(function ($q) use ($normalized) {
                $q->where('last_name', '!=', $normalized['last_name'])
                  ->orWhere('first_name', '!=', $normalized['first_name']);
            });

        if ($excludeId) {
            $soundexQuery->where('id', '!=', $excludeId);
        }

        $soundexMatches = $soundexQuery->get()->map(function ($beneficiary) {
            $beneficiary->match_type = 'SOUNDEX';
            return $beneficiary;
        });

        // Merge and return unique results
        return $exactMatches->merge($soundexMatches)->unique('id');
    }

    /**
     * Normalize name data for comparison.
     * 
     * @param array $data
     * @return array
     */
    public function normalize(array $data): array
    {
        $lastName = $data['last_name'] ?? '';
        $firstName = $data['first_name'] ?? '';

        return [
            'last_name' => $this->normalizeName($lastName),
            'first_name' => $this->normalizeName($firstName),
        ];
    }

    /**
     * Normalize a single name string.
     */
    protected function normalizeName(string $name): string
    {
        $name = strtoupper(trim($name));
        
        // Replace Ñ with N
        $name = str_replace(['Ñ', 'ñ'], 'N', $name);
        
        // Remove extra spaces
        $name = preg_replace('/\s+/', ' ', $name);
        
        // Normalize suffixes (remove from name for matching)
        foreach (self::SUFFIX_MAPPINGS as $full => $short) {
            $name = preg_replace('/\b' . $full . '\b/', $short, $name);
        }
        
        // Remove common suffix patterns from end of name
        $name = preg_replace('/\s+(JR|SR|II|III|IV)\s*$/', '', $name);
        
        return $name;
    }

    /**
     * Calculate Levenshtein distance between two names.
     * Returns true if names are within acceptable threshold.
     */
    public function isSimilar(string $name1, string $name2, int $threshold = 2): bool
    {
        $normalized1 = $this->normalizeName($name1);
        $normalized2 = $this->normalizeName($name2);
        
        $distance = levenshtein($normalized1, $normalized2);
        
        return $distance <= $threshold;
    }

    /**
     * Check for household duplicates (same surname + barangay).
     * 
     * @param array $data ['last_name', 'barangay', 'municipality']
     * @param int|null $excludeId
     * @return Collection Potential household members who received assistance recently
     */
    public function findHouseholdMatches(array $data, ?int $excludeId = null): Collection
    {
        $normalized = $this->normalize($data);
        
        $query = Beneficiary::query()
            ->where('last_name', $normalized['last_name'])
            ->where('barangay', strtoupper(trim($data['barangay'] ?? '')))
            ->whereHas('assistanceLogs', function ($q) {
                // Only those with recent assistance (within 90 days)
                $q->where('availment_date', '>=', now()->subDays(90));
            });
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        return $query->with(['assistanceLogs' => function ($q) {
            $q->orderByDesc('availment_date')->limit(1);
        }])->get();
    }
}
