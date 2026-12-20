<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Warehouse extends Model
{
    use BelongsToSite, HasFactory;
    protected $fillable=['site_id','name','code','city','address','is_active'];
    protected $casts=['is_active'=>'boolean'];
    public function spareParts(): HasMany { return $this->hasMany(SparePart::class); }
    public function purchaseRequests(): HasMany { return $this->hasMany(PurchaseRequest::class); }
    public function stocks(): HasMany { return $this->hasMany(WarehouseStock::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class)->latest('id'); }
}
