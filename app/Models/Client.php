<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    public const TYPE_HOTEL = 'Hôtel';
    public const TYPE_ENTREPRISE = 'Entreprise';
    public const TYPE_AUTRE = 'Autre';

    public const TYPES = [
        self::TYPE_HOTEL,
        self::TYPE_ENTREPRISE,
        self::TYPE_AUTRE,
    ];

    public const STATUS_ACTIF = 'Actif';
    public const STATUS_INACTIF = 'Inactif';
    public const STATUS_POTENTIEL = 'Potentiel';

    public const STATUSES = [
        self::STATUS_ACTIF,
        self::STATUS_INACTIF,
        self::STATUS_POTENTIEL,
    ];

    protected $fillable = [
        'name',
        'client_type',
        'city',
        'address',
        'stars',
        'rooms_count',
        'has_pool',
        'has_restaurant',
        'has_event_hall',
        'contact_name',
        'phone',
        'email',
        'assigned_agent_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'has_pool' => 'boolean',
            'has_restaurant' => 'boolean',
            'has_event_hall' => 'boolean',
        ];
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id')->withTrashed();
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(ClientReminder::class)->orderBy('remind_at');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(ReportMeeting::class)->orderByDesc('meeting_at');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIF;
    }
}
