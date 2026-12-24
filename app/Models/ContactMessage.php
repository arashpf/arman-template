<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContactMessage extends Model
{
    use Concerns\BelongsToSite; // v19: site-scoped for customer panel
    protected $fillable = ['site_id','name','email','phone','subject','message','ip_address','is_read'];
    protected $casts = ['is_read'=>'boolean'];
}
