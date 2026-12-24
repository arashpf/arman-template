<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
class Comment extends Model
{
    use Concerns\BelongsToSite; // v19: site-scoped for customer panel
    protected $fillable = ['site_id','commentable_type','commentable_id','user_id','name','email','body','status','ip_address'];
    public function commentable(): MorphTo { return $this->morphTo(); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function scopeApproved(Builder $q): Builder { return $q->where('status', 'approved'); }
}
