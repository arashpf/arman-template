<?php
namespace App\Support;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;
class Modules
{
    public static function all(): array { return config('modules', []); }
    public static function enabled(string $key): bool
    {
        return self::enabledInner($key, []);
    }

    /** Module on/off with dependency enforcement (v7) and a cycle guard. */
    private static function enabledInner(string $key, array $seen): bool
    {
        if (!array_key_exists($key, self::all()) || isset($seen[$key])) return false;
        $seen[$key] = true;
        foreach ((array) (self::all()[$key]['depends'] ?? []) as $dependency) {
            if (!self::enabledInner((string) $dependency, $seen)) return false;
        }
        try {
            if (!Schema::hasTable('settings')) return (bool) (self::all()[$key]['default'] ?? true);
            $value = Setting::get("module_{$key}_enabled");
            return $value === null ? (bool) (self::all()[$key]['default'] ?? true) : filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } catch (Throwable) { return (bool) (self::all()[$key]['default'] ?? true); }
    }
    public static function setEnabled(string $key, bool $enabled): void
    {
        Setting::set("module_{$key}_enabled", $enabled ? '1' : '0', 'modules');
    }
    /** Simple hook/event bus for future modules: Modules::hook('order.paid', $order) */
    public static function hook(string $event, mixed $payload = null): void
    {
        event("arman.{$event}", [$payload]);
    }
}
