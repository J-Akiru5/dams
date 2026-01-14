<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'department',
        'last_login_at',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the user's primary role name.
     */
    protected function roleName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->roles->first()?->name ?? 'Staff'
        );
    }

    /**
     * Get count of beneficiaries registered by this user.
     */
    public function getBeneficiaryCountAttribute(): int
    {
        return \Spatie\Activitylog\Models\Activity::where('causer_id', $this->id)
            ->where('causer_type', self::class)
            ->where('subject_type', \App\Models\Beneficiary::class)
            ->where('event', 'created')
            ->count();
    }

    /**
     * Get count of assistance logs recorded by this user.
     */
    public function getAssistanceCountAttribute(): int
    {
        return \Spatie\Activitylog\Models\Activity::where('causer_id', $this->id)
            ->where('causer_type', self::class)
            ->where('subject_type', \App\Models\AssistanceLog::class)
            ->where('event', 'created')
            ->count();
    }

    /**
     * Get user statistics for profile display.
     */
    public function getProfileStats(): array
    {
        return [
            'role' => $this->role_name,
            'department' => $this->department ?? 'Not Set',
            'last_login' => $this->last_login_at?->format('M d, Y h:i A') ?? 'Never',
            'beneficiaries_registered' => $this->beneficiary_count,
            'assistance_recorded' => $this->assistance_count,
            'member_since' => $this->created_at->format('M d, Y'),
        ];
    }
}
