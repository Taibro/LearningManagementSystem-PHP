<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chat message with client idempotency key, optional reply target, and soft delete timestamp.
 *
 * @property int $id
 * @property int $school_id
 * @property int $conversation_id
 * @property int $sender_id
 * @property string $client_message_id
 * @property int|null $reply_to_message_id
 * @property string $message_type
 * @property string|null $content
 * @property Carbon|null $edited_at
 * @property Carbon|null $deleted_at
 * @property Carbon $created_at
 * @property School $school
 * @property Conversation $conversation
 * @property User $sender
 * @property Message|null $replyTo
 * @property Collection<int, MessageAttachment> $attachments
 */
class Message extends Model
{
    protected $table = 'messages';

    public const UPDATED_AT = null;

    protected $fillable = [
        'school_id',
        'conversation_id',
        'sender_id',
        'client_message_id',
        'reply_to_message_id',
        'message_type',
        'content',
        'edited_at',
        'deleted_at',
    ];

    protected $casts = [
        'school_id' => 'int',
        'conversation_id' => 'int',
        'sender_id' => 'int',
        'reply_to_message_id' => 'int',
        'edited_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_message_id');
    }

    /**
     * @return HasMany<MessageAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class, 'message_id');
    }
}
