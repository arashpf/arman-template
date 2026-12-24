<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Unified CRM lead captured from contact/quote/booking/newsletter/order/form. */
class Lead extends Model
{
    use BelongsToSite;
    public const SOURCES = [
        'contact' => 'فرم تماس', 'quote' => 'استعلام قیمت', 'booking' => 'رزرو / نوبت',
        'newsletter' => 'خبرنامه', 'order' => 'سفارش', 'form' => 'فرم دلخواه',
        'manual' => 'دستی', 'api' => 'API',
    ];
    public const TYPES = [
        'contact' => 'تماس', 'quote' => 'استعلام', 'booking' => 'رزرو',
        'subscriber' => 'مشترک خبرنامه', 'customer' => 'مشتری', 'other' => 'سایر',
    ];
    public const STATUSES = [
        'new' => 'جدید', 'contacted' => 'تماس گرفته شد', 'qualified' => 'واجد شرایط',
        'won' => 'تبدیل شد', 'lost' => 'از دست رفت', 'spam' => 'اسپم',
    ];
    protected $fillable = [
        'site_id', 'source', 'type', 'status', 'stage_id', 'name', 'email', 'phone', 'company',
        'subject', 'message', 'tags', 'assigned_to', 'notes', 'payload',
        'source_type', 'source_id', 'ip_address', 'last_contacted_at',
    ];
    protected $casts = [
        'tags' => 'array', 'payload' => 'array', 'last_contacted_at' => 'datetime',
        'assigned_to' => 'integer', 'source_id' => 'integer',
    ];
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    /** v5 CRM pipeline stage (lead_stages); status stays as the coarse state. */
    public function stage(): BelongsTo { return $this->belongsTo(LeadStage::class, 'stage_id'); }
    public function tasks(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeadTask::class)->orderByRaw('completed_at is not null')->orderBy('due_at');
    }
    protected static function booted(): void
    {
        // Keep the coarse status in sync when the pipeline stage moves:
        // won/lost stages close the lead; same-named stages map 1:1.
        static::saving(function (Lead $lead): void {
            // Only a stage move on an existing lead syncs the status;
            // on creation an explicit status (backfill: won/qualified)
            // must not be overwritten by the default stage.
            if (!$lead->exists || $lead->isDirty('status')) return;
            if (!$lead->isDirty('stage_id') || !$lead->stage_id) return;
            try {
                $stage = LeadStage::withoutGlobalScopes()->find($lead->stage_id);
                if (!$stage) return;
                if ($stage->kind === 'won') $lead->status = 'won';
                elseif ($stage->kind === 'lost') $lead->status = 'lost';
                elseif (array_key_exists($stage->slug, self::STATUSES)) $lead->status = $stage->slug;
            } catch (\Throwable) {}
        });
    }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string) $this->status; }
    public function sourceLabel(): string { return self::SOURCES[$this->source] ?? (string) $this->source; }
    public function displayName(): string { return $this->name ?: ($this->email ?: ($this->phone ?: 'بدون نام')); }
    public function scopeStatus(Builder $q, ?string $status): Builder
    {
        return $status ? $q->where('status', $status) : $q;
    }
    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', ['new', 'contacted', 'qualified']);
    }
}
