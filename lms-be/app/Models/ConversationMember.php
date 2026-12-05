<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks conversation membership, role, mute settings, and soft-leave timestamps.
 *
 * @property int $school_id
 * @property int $conversation_id
 * @property int $user_id
 * @property string $role
 * @property bool $is_muted
 * @property Carbon $joined_at
 * @property Carbon|null $left_at
 * @property School $school
 * @property Conversation $conversation
 * @property User $user
 */
class ConversationMember extends Model
{
    protected $table = 'conversation_members';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'school_id',
        'conversation_id',
        'user_id',
        'role',
        'is_muted',
        'joined_at',
        'left_at',
    ];

    protected $casts = [
        'school_id' => 'int',
        'conversation_id' => 'int',
        'user_id' => 'int',
        'is_muted' => 'boolean',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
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
