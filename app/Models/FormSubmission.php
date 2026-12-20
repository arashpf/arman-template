<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FormSubmission extends Model
{
    protected $fillable = ['custom_form_id','data','ip_address','is_read'];
    protected $casts = ['data'=>'array','is_read'=>'boolean'];
    public function form(): BelongsTo { return $this->belongsTo(CustomForm::class, 'custom_form_id'); }
}
