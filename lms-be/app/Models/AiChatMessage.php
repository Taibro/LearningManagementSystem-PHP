<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conversation message persisted for the AI Academic Assistant chatbot, scoped per tenant and user.
 *
 * @property int $id
 * @property int $school_id
 * @property int $user_id
 * @property string $role
 * @property string $content
 * @property Carbon $created_at
 * @property School $school
 * @property User $user
 */
class AiChatMessage extends Model
{
    public const ROLE_USER = 'user';

    public const ROLE_MODEL = 'model';

    protected $table = 'ai_chat_messages';

    public $timestamps = false;

    protected $fillable = [
        'school_id',
        'user_id',
        'role',
        'content',
        'created_at',
    ];

    protected $casts = [
        'school_id' => 'integer',
        'user_id' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
