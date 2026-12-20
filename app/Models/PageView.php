<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
/** Arman v5 growth layer model. */
class PageView extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','path','visitor_hash','referrer_host','locale','device','viewed_at'];
    protected $casts = ['viewed_at'=>'datetime'];
}
