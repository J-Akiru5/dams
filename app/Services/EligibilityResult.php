<?php

namespace App\Services;

/**
 * Eligibility Result DTO
 * 
 * Represents the result of an eligibility check for the 90-day rule.
 */
class EligibilityResult
{
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly ?int $daysRemaining = null,
        public readonly ?\Carbon\Carbon $refreshDate = null,
        public readonly ?\Carbon\Carbon $lastAvailmentDate = null,
    ) {}

    /**
     * Check if the beneficiary is eligible.
     */
    public function isEligible(): bool
    {
        return $this->status === 'ELIGIBLE';
    }

    /**
     * Check if the beneficiary is blocked.
     */
    public function isBlocked(): bool
    {
        return $this->status === 'BLOCKED';
    }

    /**
     * Convert to array for Inertia/frontend.
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'message' => $this->message,
            'days_remaining' => $this->daysRemaining,
            'refresh_date' => $this->refreshDate?->format('Y-m-d'),
            'refresh_date_formatted' => $this->refreshDate?->format('M d, Y'),
            'last_availment_date' => $this->lastAvailmentDate?->format('Y-m-d'),
            'is_eligible' => $this->isEligible(),
            'is_blocked' => $this->isBlocked(),
        ];
    }
}
