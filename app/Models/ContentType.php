<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class ContentType extends Model
{
    use HasUniqueSlug, BelongsToSite, LogsActivity;
    public const FIELD_TYPES = ['text'=>'متن کوتاه','textarea'=>'متن بلند','number'=>'عدد','image'=>'تصویر (رسانه)','file'=>'فایل (رسانه)','select'=>'انتخابی','date'=>'تاریخ','boolean'=>'بله / خیر','url'=>'لینک'];
    protected $fillable = ['name','slug','description','fields','is_active','site_id'];
    protected $casts = ['fields'=>'array','is_active'=>'boolean'];
    public function entries(): HasMany { return $this->hasMany(ContentEntry::class)->orderBy('sort_order')->orderByDesc('id'); }
    public function fieldDefinitions(): array
    {
        return array_values(array_filter((array) $this->fields, fn ($f) => is_array($f) && filled($f['key'] ?? null)));
    }
    public function getRouteKeyName(): string { return 'slug'; }
    /** Options of a select field as a list (stored comma-separated or array). */
    public static function optionsList(array $field): array
    {
        $options = $field['options'] ?? [];
        if (is_string($options)) $options = preg_split('/[,\x{060C}\n]/u', $options) ?: [];
        return array_values(array_filter(array_map(fn ($o) => trim((string) $o), (array) $options)));
    }
    /** Fields the front list may filter by (explicit flag, or select fields). */
    public function filterableFields(): array
    {
        return array_values(array_filter($this->fieldDefinitions(),
            fn ($f) => !empty($f['filterable']) || (($f['type'] ?? '') === 'select')));
    }
    public function searchableFields(): array
    {
        return array_values(array_filter($this->fieldDefinitions(),
            fn ($f) => ($f['searchable'] ?? true) && in_array($f['type'] ?? 'text', ['text','textarea','select','number'], true)));
    }
}
