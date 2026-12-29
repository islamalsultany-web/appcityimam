<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** هاتف موثوق لمستخدم واحد مع القياسات الرقمية لوجهه (لا تُحفظ أي صورة). */
class FaceLoginDevice extends Model
{
    protected $fillable = ['app_user_id', 'token_hash', 'credential_hash', 'descriptor', 'last_used_at'];

    protected $hidden = ['token_hash', 'credential_hash', 'descriptor'];

    protected $casts = [
        'descriptor' => 'encrypted:array',
        'last_used_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'app_user_id');
    }
}
