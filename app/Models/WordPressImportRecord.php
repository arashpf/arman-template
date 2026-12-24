<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** Dedupe/audit row for one WordPress-export item (wp:post_id based). */
class WordPressImportRecord extends Model
{
    // Migration table is wordpress_import_records; Eloquent would
    // otherwise guess word_press_import_records and every import fails.
    protected $table = 'wordpress_import_records';
    protected $fillable = [
        'site_key', 'site_id', 'source_type', 'source_wp_id', 'source_guid',
        'local_type', 'local_id', 'title', 'status', 'report',
    ];
    protected $casts = ['report' => 'array', 'local_id' => 'integer', 'site_id' => 'integer'];
}
