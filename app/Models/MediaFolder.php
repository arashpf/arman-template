<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class MediaFolder extends Model
{
    protected $fillable = ['name','parent_id','sort_order'];
    protected $casts = ['parent_id'=>'integer','sort_order'=>'integer'];
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(self::class, 'parent_id'); }
    public function media(): HasMany { return $this->hasMany(Media::class, 'folder_id'); }
}
