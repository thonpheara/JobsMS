<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'internship_post_id',
        'student_profile_id',
        'cover_letter',
        'custom_resume_path',
        'status',
        'company_notes',
        'offer_salary',
        'offer_start_date',
        'offer_expires_at',
        'offer_notes',
        'offer_sent_at',
        'offer_responded_at',
        'offer_decline_reason',
        'applied_at',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'offer_salary' => 'decimal:2',
            'offer_start_date' => 'date',
            'offer_expires_at' => 'date',
            'offer_sent_at' => 'datetime',
            'offer_responded_at' => 'datetime',
        ];
    }

    public function internshipPost(): BelongsTo
    {
        return $this->belongsTo(InternshipPost::class);
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function interviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function interview(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Interview::class)->latestOfMany();
    }

    public function latestInterview(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Interview::class)->latestOfMany();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isShortlisted(): bool
    {
        return $this->status === 'shortlisted';
    }

    public function isOffered(): bool
    {
        return $this->status === 'offered';
    }

    public function isDeclined(): bool
    {
        return $this->status === 'declined';
    }

    public function canRespondToOffer(): bool
    {
        return $this->status === 'offered';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isWithdrawn(): bool
    {
        return $this->status === 'withdrawn';
    }

    public function canBeWithdrawn(): bool
    {
        return in_array(strtolower((string) $this->status), ['pending', 'applied']);
    }

    public function getCustomResumePathAttribute($value): ?string
    {
        return ($value === '0' || $value === '' || $value === null) ? null : $value;
    }

    public function getEffectiveResumePath(): ?string
    {
        return $this->custom_resume_path ?: $this->studentProfile?->resume_path;
    }
}
