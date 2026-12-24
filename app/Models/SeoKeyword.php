<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SeoKeyword extends Model
{
    protected $fillable = ['site_id','keyword','target_url','search_volume','difficulty','current_position','previous_position','status','notes'];
    protected $casts = ['search_volume'=>'integer','difficulty'=>'integer','current_position'=>'integer','previous_position'=>'integer'];
}
