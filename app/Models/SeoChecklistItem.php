<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoChecklistItem extends Model
{
    protected $fillable = ['site_id','item_key','is_done'];
    protected $casts = ['is_done'=>'boolean'];
}
