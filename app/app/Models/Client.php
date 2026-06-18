<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'provider_chat_id',
        'visit_day',
        'usual_order',
        'notes',
        'consent_status',
        'is_active',
        'last_contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_contacted_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function aiInterpretations(): HasMany
    {
        return $this->hasMany(AIInterpretation::class);
    }

    public function reminderLogs(): HasMany
    {
        return $this->hasMany(ReminderLog::class);
    }
}
