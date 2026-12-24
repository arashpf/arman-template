<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoBacklink extends Model
{
    protected $fillable = ['site_id','source_url','target_url','anchor_text','rel','status','acquired_at','checked_at','authority','notes'];
    protected $casts = ['acquired_at'=>'date','checked_at'=>'date','authority'=>'integer'];
}
