<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
/** Feature flag with stable-hash gradual rollout (v8). */
class FeatureFlag extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','key','name','is_enabled','rollout_percent','site_ids','user_ids'];
    protected $casts = ['is_enabled'=>'boolean','rollout_percent'=>'integer','site_ids'=>'array','user_ids'=>'array'];
}
