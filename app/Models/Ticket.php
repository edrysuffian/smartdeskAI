<?php

namespace App\Models;

use App\Enums\AiStatus;
use App\Enums\SourceType;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'customer_name',
        'customer_email',
        'subject',
        'message',
        'status',
        'category',
        'priority',
        'sentiment',
        'summary',
        'language',
        'category_source',
        'priority_source',
        'ai_status',
        'ai_raw_response',
        'draft_reply',
        'reply',
        'assigned_agent_id',
        'embedding',
        'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'category' => TicketCategory::class,
            'priority' => TicketPriority::class,
            'sentiment' => TicketSentiment::class,
            'category_source' => SourceType::class,
            'priority_source' => SourceType::class,
            'ai_status' => AiStatus::class,
            'embedding' => 'array',
            'replied_at' => 'datetime',
        ];
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }

    public function aiRequests(): HasMany
    {
        return $this->hasMany(AiRequest::class);
    }

    public static function generateReference(): string
    {
        $nextId = (int) (static::query()->max('id') ?? 0) + 1;

        return sprintf('SD-%06d', $nextId);
    }

    public function wasReclassified(): bool
    {
        return $this->category_source === SourceType::Agent
            || $this->priority_source === SourceType::Agent;
    }
}
