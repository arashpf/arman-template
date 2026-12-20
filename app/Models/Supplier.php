<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Supplier extends Model
{
    use BelongsToSite, HasFactory;
    protected $fillable=['site_id','name','contact_name','phone','email','address','economic_code','is_active'];
    protected $casts=['is_active'=>'boolean'];
    public function purchaseRequests(): HasMany { return $this->hasMany(PurchaseRequest::class); }
}
