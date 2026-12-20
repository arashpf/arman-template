<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v7 clinic doctor. schedule: {"sat":["09:00","13:00"],...} free-form. */
class Doctor extends Model
{
    use BelongsToSite, HasUniqueSlug, HasFactory;
    protected $fillable=['site_id','user_id','name','slug','specialty','bio','visit_fee','schedule','is_active','sort_order'];
    protected $casts=['visit_fee'=>'integer','schedule'=>'array','is_active'=>'boolean','sort_order'=>'integer'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function appointments(): HasMany { return $this->hasMany(ClinicAppointment::class)->latest('starts_at'); }
    public function records(): HasMany { return $this->hasMany(MedicalRecord::class)->latest('visited_at'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active',true)->orderBy('sort_order')->orderBy('id'); }
    public function getRouteKeyName(): string { return 'slug'; }
}
