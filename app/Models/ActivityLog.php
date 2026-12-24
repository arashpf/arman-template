<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ActivityLog extends Model
{
    use Concerns\BelongsToSite; // v19: site-scoped for customer panel
    protected $fillable = ['site_id','user_id','action','subject_type','subject_id','description','ip_address'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
