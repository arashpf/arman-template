<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Daily aggregate experiment counter (v8) — no personal data at all. */
class ExperimentEvent extends Model
{
    protected $fillable = ['experiment_id','variant_key','event','day','count'];
    protected $casts = ['day'=>'date','count'=>'integer'];
    public function experiment(): BelongsTo { return $this->belongsTo(Experiment::class); }
}
