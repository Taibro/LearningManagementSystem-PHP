<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Denormalized per-user unread counter and last read message checkpoint per conversation.
 *
 * @property int $school_id
 * @property int $conversation_id
 * @property int $user_id
 * @property int $last_read_message_id
 * @property int $unread_count
 * @property Carbon|null $last_read_at
 * @property School $school
 * @property Conversation $conversation
 * @property User $user
 */
class ConversationReadState extends Model
{
    protected $table = 'conversation_read_states';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'school_id',
        'conversation_id',
        'user_id',
        'last_read_message_id',
        'unread_count',
        'last_read_at',
    ];

    protected $casts = [
        'school_id' => 'int',
        'conversation_id' => 'int',
        'user_id' => 'int',
        'last_read_message_id' => 'int',
        'unread_count' => 'int',
        'last_read_at' => 'datetime',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
