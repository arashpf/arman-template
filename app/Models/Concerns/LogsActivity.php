<?php
namespace App\Models\Concerns;
use App\Support\ActivityLogger;
trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(fn ($m) => ActivityLogger::log('created', $m, class_basename($m).' ساخته شد'));
        static::updated(fn ($m) => ActivityLogger::log('updated', $m, class_basename($m).' ویرایش شد'));
        static::deleted(fn ($m) => ActivityLogger::log('deleted', $m, class_basename($m).' حذف شد'));
    }
}
