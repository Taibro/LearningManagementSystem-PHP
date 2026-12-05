<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Class group or direct conversation scoped by tenant school.
 *
 * @property int $id
 * @property string $conversations_id
 * @property int $school_id
 * @property int|null $class_id
 * @property string $type
 * @property string|null $name
 * @property int|null $last_message_id
 * @property string|null $last_message_preview
 * @property Carbon|null $last_message_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property School $school
 * @property CourseClass|null $courseClass
 * @property Collection<int, ConversationMember> $members
 * @property Collection<int, Message> $messages
 * @property Collection<int, ConversationReadState> $readStates
 */
class Conversation extends Model
{
    protected $table = 'conversations';

    protected $fillable = [
        'conversations_id',
        'school_id',
        'class_id',
        'type',
        'name',
        'last_message_id',
        'last_message_preview',
        'last_message_at',
    ];

    protected $casts = [
        'school_id' => 'int',
        'class_id' => 'int',
        'last_message_id' => 'int',
        'last_message_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $conversation): void {
            if (empty($conversation->conversations_id)) {
                $conversation->conversations_id = (string) Str::uuid();
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * @return BelongsTo<CourseClass, $this>
     */
    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class, 'class_id');
    }

    /**
     * @return HasMany<ConversationMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ConversationMember::class, 'conversation_id');
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }

    /**
     * @return HasMany<ConversationReadState, $this>
     */
    public function readStates(): HasMany
    {
        return $this->hasMany(ConversationReadState::class, 'conversation_id');
    }
}
