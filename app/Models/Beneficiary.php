<?php

namespace App\Models;

use App\Casts\PhilippineMobileNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Beneficiary Model
 * 
 * Represents individuals who receive or seek assistance from the 
 * 2nd Congressional District Office.
 * 
 * @property int $id
 * @property string $last_name
 * @property string $first_name
 * @property string|null $middle_name
 * @property string|null $suffix
 * @property \Carbon\Carbon $birthdate
 * @property string $sex
 * @property string $barangay
 * @property string $municipality
 * @property string|null $municipality_other
 * @property string|null $contact_number
 */
class Beneficiary extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'last_name',
        'first_name',
        'middle_name',
        'suffix',
        'birthdate',
        'sex',
        'barangay',
        'municipality',
        'municipality_other',
        'contact_number',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'birthdate' => 'date',
        'contact_number' => PhilippineMobileNumber::class,
    ];

    /**
     * Valid municipalities in the 2nd Congressional District.
     */
    public const SECOND_DISTRICT_MUNICIPALITIES = [
        'ALIMODIAN',
        'LEGANES',
        'LEON',
        'NEW LUCENA',
        'PAVIA',
        'SAN MIGUEL',
        'SANTA BARBARA',
        'ZARRAGA',
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * Get all assistance logs for this beneficiary.
     */
    public function assistanceLogs(): HasMany
    {
        return $this->hasMany(AssistanceLog::class);
    }

    // =========================================================================
    // MUTATORS - THE "CAPS LOCK" LAW
    // All names and barangay are stored in UPPERCASE
    // =========================================================================

    /**
     * Normalize last name to UPPERCASE.
     */
    protected function lastName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value ? strtoupper(trim($value)) : null,
        );
    }

    /**
     * Normalize first name to UPPERCASE.
     */
    protected function firstName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value ? strtoupper(trim($value)) : null,
        );
    }

    /**
     * Normalize middle name to UPPERCASE.
     */
    protected function middleName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value ? strtoupper(trim($value)) : null,
        );
    }

    /**
     * Normalize suffix (JR, SR, III) to UPPERCASE.
     */
    protected function suffix(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value ? strtoupper(trim($value)) : null,
        );
    }

    /**
     * Normalize barangay to UPPERCASE.
     */
    protected function barangay(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value ? strtoupper(trim($value)) : null,
        );
    }

    /**
     * Normalize sex to UPPERCASE.
     */
    protected function sex(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value ? strtoupper(trim($value)) : null,
        );
    }

    // =========================================================================
    // ACCESSORS
    // =========================================================================

    /**
     * Get full name formatted as "LAST, FIRST MIDDLE SUFFIX".
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: function () {
                $name = $this->last_name . ', ' . $this->first_name;
                
                if ($this->middle_name) {
                    $name .= ' ' . $this->middle_name;
                }
                
                if ($this->suffix) {
                    $name .= ' ' . $this->suffix;
                }
                
                return $name;
            }
        );
    }

    /**
     * Check if this beneficiary is from outside the 2nd District.
     */
    protected function isOutOfDistrict(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->municipality === 'OTHER',
        );
    }

    // =========================================================================
    // ACTIVITY LOG CONFIGURATION (Spatie)
    // =========================================================================

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Beneficiary {$eventName}");
    }
}
