<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class LoginAttempt extends Model
{
    protected $fillable = ['email', 'ip_address', 'user_id', 'successful', 'user_agent', 'locked_until'];
    protected $casts = ['successful' => 'boolean', 'locked_until' => 'datetime', 'user_id' => 'integer'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
