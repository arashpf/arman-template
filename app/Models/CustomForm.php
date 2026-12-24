<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class CustomForm extends Model
{
    use HasUniqueSlug, BelongsToSite;
    protected $fillable = ['title','slug','description','fields','is_active','success_message','site_id'];
    protected $casts = ['fields'=>'array','is_active'=>'boolean'];
    public function submissions(): HasMany { return $this->hasMany(FormSubmission::class); }
    public function getRouteKeyName(): string { return 'slug'; }
    /** Normalized field definitions: [['name','label','type','required','options'], ...] */
    public function fieldDefinitions(): array
    {
        $fields = [];
        foreach ((array) $this->fields as $field) {
            if (!is_array($field) || empty($field['name'])) continue;
            $fields[] = [
                'name' => preg_replace('/[^a-z0-9_]/', '_', strtolower((string) $field['name'])),
                'label' => (string) ($field['label'] ?? $field['name']),
                'type' => in_array($field['type'] ?? 'text', ['text','email','tel','number','textarea','select','checkbox'], true) ? $field['type'] : 'text',
                'required' => !empty($field['required']),
                'options' => array_values(array_filter(array_map('trim', preg_split('/[,\x{060C}\n]/u', (string) ($field['options'] ?? '')) ?: []))),
            ];
        }
        return $fields;
    }
}
