<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class LeadTask extends Model
{
    use BelongsToSite;
    public const TYPES=['call'=>'تماس','email'=>'ایمیل','meeting'=>'جلسه','follow_up'=>'پیگیری','other'=>'سایر'];
    public const PRIORITIES=['low'=>'کم','normal'=>'عادی','high'=>'زیاد','urgent'=>'فوری'];
    protected $fillable = ['site_id','lead_id','assigned_to','title','description','type','priority','due_at','remind_at','completed_at','completed_by'];
    protected $casts = ['due_at'=>'datetime','remind_at'=>'datetime','completed_at'=>'datetime'];
    public function lead(): BelongsTo { return $this->belongsTo(Lead::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class,'assigned_to'); }
    public function scopeOpen(Builder $q): Builder { return $q->whereNull('completed_at'); }
    public function scopeDue(Builder $q): Builder { return $q->open()->whereNotNull('due_at')->where('due_at','<=',now()); }
    public function isOverdue(): bool { return !$this->completed_at && $this->due_at && $this->due_at->isPast(); }
    public function complete(?int $userId=null): void { $this->update(['completed_at'=>now(),'completed_by'=>$userId]); }
}
