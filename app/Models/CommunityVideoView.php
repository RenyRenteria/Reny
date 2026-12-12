<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'post_key',
    'video_key',
    'viewer_key',
    'user_id',
])]
class CommunityVideoView extends Model
{
    public static function keyFor(string $postKey, string $url): string
    {
        return 'video-'.substr(hash('sha256', $postKey."\0".$url), 0, 32);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
