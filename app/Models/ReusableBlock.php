<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
class ReusableBlock extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity;
    // Slugger reads title/name; expose title as the slug source.
    protected $fillable = ['title','slug','blocks','is_active','site_id'];
    protected $casts = ['blocks'=>'array','is_active'=>'boolean'];
}
