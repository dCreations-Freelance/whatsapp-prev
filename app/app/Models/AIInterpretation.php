<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIInterpretation extends Model
{
    use HasFactory;

    protected $table = 'ai_interpretations';

    protected $fillable = [
        'order_id',
        'client_id',
        'input_context',
        'input_text',
        'output_json',
        'raw_response',
        'intent',
        'confidence',
        'needs_human_review',
        'warnings',
    ];

    protected function casts(): array
    {
        return [
            'input_context' => 'array',
            'output_json' => 'array',
            'raw_response' => 'array',
            'confidence' => 'decimal:3',
            'needs_human_review' => 'boolean',
            'warnings' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
