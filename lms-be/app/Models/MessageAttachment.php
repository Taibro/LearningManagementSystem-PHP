<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links chat messages to uploaded Cloudflare R2 assets in image_uploads.
 *
 * @property int $id
 * @property int $school_id
 * @property int $message_id
 * @property int $file_upload_id
 * @property Carbon $created_at
 * @property School $school
 * @property Message $message
 * @property ImageUpload $fileUpload
 */
class MessageAttachment extends Model
{
    protected $table = 'message_attachments';

    public const UPDATED_AT = null;

    protected $fillable = [
        'school_id',
        'message_id',
        'file_upload_id',
    ];

    protected $casts = [
        'school_id' => 'int',
        'message_id' => 'int',
        'file_upload_id' => 'int',
    ];

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }

    /**
     * @return BelongsTo<ImageUpload, $this>
     */
    public function fileUpload(): BelongsTo
    {
        return $this->belongsTo(ImageUpload::class, 'file_upload_id');
    }
}
