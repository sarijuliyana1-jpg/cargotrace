<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One in-app notification for one user. */
class AppNotification extends Model
{
    protected $table = 'app_notifications';
    protected $fillable = ['user_id', 'title', 'message', 'url', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function isUnread(): bool { return $this->read_at === null; }
}
