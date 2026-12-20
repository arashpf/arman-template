<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Simple patient record. Clinical fields are hidden from serialization. */
class MedicalRecord extends Model
{
    use BelongsToSite;
    protected $fillable=['site_id','doctor_id','user_id','patient_name','patient_phone','title','diagnosis','prescription','notes','visited_at','attachments'];
    protected $casts=['visited_at'=>'datetime','attachments'=>'array'];
    protected $hidden=['diagnosis','prescription','notes','attachments'];
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
