<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class AutomationLog extends Model
{
    protected $fillable = ['rule_id','event','action','status','subject_type','subject_id','message','context'];
    protected $casts = ['context'=>'array'];
    public function rule(): BelongsTo { return $this->belongsTo(AutomationRule::class,'rule_id'); }
}
