<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Mobile/Web push notification device registration scoped per tenant and user.
 *
 * @property int $id
 * @property string $user_devices_id
 * @property int $school_id
 * @property int $user_id
 * @property string $device_id
 * @property string $platform
 * @property string $push_token
 * @property bool $is_active
 * @property Carbon $last_active_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property School $school
 * @property User $user
 */
class UserDevice extends Model
{
    protected $table = 'user_devices';

    protected $fillable = [
        'user_devices_id',
        'school_id',
        'user_id',
        'device_id',
        'platform',
        'push_token',
        'is_active',
        'last_active_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_active_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $device): void {
            if (empty($device->user_devices_id)) {
                $device->user_devices_id = (string) Str::uuid();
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
