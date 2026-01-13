<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Assistance Log Model
 * 
 * Tracks each instance of financial assistance provided to a beneficiary.
 * Core table for enforcing the 90-day eligibility rule.
 * 
 * @property int $id
 * @property int $beneficiary_id
 * @property string $assistance_type
 * @property float $amount
 * @property \Carbon\Carbon $availment_date
 * @property string|null $remarks
 * @property string|null $hospital_name
 * @property string|null $diagnosis
 * @property string|null $deceased_name
 * @property string|null $deceased_relationship
 * @property string|null $student_name
 * @property string|null $school_name
 * @property int $created_by
 */
class AssistanceLog extends Model
{
    use HasFactory, LogsActivity;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'beneficiary_id',
        'assistance_type',
        'amount',
        'availment_date',
        'remarks',
        // MEDICAL
        'hospital_name',
        'diagnosis',
        // BURIAL
        'deceased_name',
        'deceased_relationship',
        // EDUCATIONAL
        'student_name',
        'school_name',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'availment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    /**
     * Assistance type constants.
     */
    public const TYPE_MEDICAL = 'MEDICAL';
    public const TYPE_BURIAL = 'BURIAL';
    public const TYPE_EDUCATIONAL = 'EDUCATIONAL';

    public const TYPES = [
        self::TYPE_MEDICAL,
        self::TYPE_BURIAL,
        self::TYPE_EDUCATIONAL,
    ];

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * Get the beneficiary who received this assistance.
     */
    public function beneficiary(): BelongsTo
    {
        return $this->belongsTo(Beneficiary::class);
    }

    /**
     * Get the user who recorded this assistance.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to get the most recent assistance for eligibility checking.
     */
    public function scopeLatestAvailment($query)
    {
        return $query->orderByDesc('availment_date');
    }

    /**
     * Scope to filter by assistance type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('assistance_type', $type);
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
            ->setDescriptionForEvent(fn (string $eventName) => "Assistance Log {$eventName}");
    }
}
