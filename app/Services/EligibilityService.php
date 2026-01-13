<?php

namespace App\Services;

use App\Models\Beneficiary;
use Carbon\Carbon;

/**
 * Eligibility Service
 * 
 * Core business logic for the 90-day eligibility rule.
 * A beneficiary is BLOCKED from new assistance if their last_availment_date 
 * is within 90 days of the current request.
 */
class EligibilityService
{
    /**
     * The number of days a beneficiary must wait between assistance.
     */
    public const WAITING_PERIOD_DAYS = 90;

    /**
     * Check the eligibility status of a beneficiary.
     */
    public function check(Beneficiary $beneficiary): EligibilityResult
    {
        // Get the most recent assistance log
        $lastAvailment = $beneficiary->assistanceLogs()
            ->orderByDesc('availment_date')
            ->first();

        // No prior assistance = ELIGIBLE
        if (!$lastAvailment) {
            return new EligibilityResult(
                status: 'ELIGIBLE',
                message: 'No prior assistance on record. Eligible for assistance.'
            );
        }

        $lastAvailmentDate = Carbon::parse($lastAvailment->availment_date);
        $daysDiff = $lastAvailmentDate->diffInDays(now());

        // Within 90 days = BLOCKED
        if ($daysDiff <= self::WAITING_PERIOD_DAYS) {
            $refreshDate = $lastAvailmentDate->copy()->addDays(self::WAITING_PERIOD_DAYS + 1);
            $daysRemaining = self::WAITING_PERIOD_DAYS - $daysDiff;

            return new EligibilityResult(
                status: 'BLOCKED',
                message: "Blocked. Last assistance was {$daysDiff} day(s) ago. Eligible again on {$refreshDate->format('M d, Y')}.",
                daysRemaining: $daysRemaining,
                refreshDate: $refreshDate,
                lastAvailmentDate: $lastAvailmentDate,
            );
        }

        // More than 90 days = ELIGIBLE
        return new EligibilityResult(
            status: 'ELIGIBLE',
            message: "Last assistance was {$daysDiff} days ago. Eligible for new assistance.",
            lastAvailmentDate: $lastAvailmentDate,
        );
    }

    /**
     * Check eligibility for a specific date (useful for backdated entries).
     */
    public function checkForDate(Beneficiary $beneficiary, Carbon $checkDate): EligibilityResult
    {
        // Get the most recent assistance BEFORE the check date
        $lastAvailment = $beneficiary->assistanceLogs()
            ->where('availment_date', '<', $checkDate)
            ->orderByDesc('availment_date')
            ->first();

        if (!$lastAvailment) {
            return new EligibilityResult(
                status: 'ELIGIBLE',
                message: 'No prior assistance before this date.'
            );
        }

        $lastAvailmentDate = Carbon::parse($lastAvailment->availment_date);
        $daysDiff = $lastAvailmentDate->diffInDays($checkDate);

        if ($daysDiff <= self::WAITING_PERIOD_DAYS) {
            $refreshDate = $lastAvailmentDate->copy()->addDays(self::WAITING_PERIOD_DAYS + 1);
            $daysRemaining = self::WAITING_PERIOD_DAYS - $daysDiff;

            return new EligibilityResult(
                status: 'BLOCKED',
                message: "Blocked for date {$checkDate->format('M d, Y')}. Last assistance was {$daysDiff} day(s) prior.",
                daysRemaining: $daysRemaining,
                refreshDate: $refreshDate,
                lastAvailmentDate: $lastAvailmentDate,
            );
        }

        return new EligibilityResult(
            status: 'ELIGIBLE',
            message: "Eligible for date {$checkDate->format('M d, Y')}.",
            lastAvailmentDate: $lastAvailmentDate,
        );
    }
}
