<?php
namespace App\Filament\Concerns;

use App\Support\ClientPermissions;
use Filament\Facades\Filament;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

/**
 * v19: PDF-model navigation + site scoping for resources shared between
 * the builder admin and the limited customer panel. In /admin nothing
 * changes; in /customer the resource uses the PDF menu group/label/order
 * (static::$customerNav = [group, label, sort]) and its query is scoped
 * to the client's own site even when the multisite module is off.
 */
trait CustomerPanelResource
{
    protected static function inCustomerPanel(): bool
    {
        try {
            return Filament::getCurrentPanel()?->getId() === 'customer';
        } catch (\Throwable) {
            return false;
        }
    }

    public static function getNavigationLabel(): string|Htmlable
    {
        if (static::inCustomerPanel() && isset(static::$customerNav[1])) {
            return static::$customerNav[1];
        }
        return parent::getNavigationLabel();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        if (static::inCustomerPanel() && isset(static::$customerNav[0])) {
            return static::$customerNav[0];
        }
        return parent::getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        if (static::inCustomerPanel() && isset(static::$customerNav[2])) {
            return static::$customerNav[2];
        }
        return parent::getNavigationSort();
    }

    public static function shouldRegisterNavigation(): bool
    {
        if (static::inCustomerPanel() && (static::$customerNav[3] ?? true) === false) {
            return false; // e.g. media library: reachable, not in PDF menu
        }
        return parent::shouldRegisterNavigation();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        if (!static::inCustomerPanel()) return $query;
        $site = ClientPermissions::clientSiteOf(Auth::guard('customer')->user());
        if (!$site) return $query->whereRaw('1 = 0');
        $table = $query->getModel()->getTable();
        if (!Schema::hasColumn($table, 'site_id')) return $query;
        return $site->is_primary
            ? $query->where(fn ($q) => $q->whereNull("{$table}.site_id")->orWhere("{$table}.site_id", $site->id))
            : $query->where("{$table}.site_id", $site->id);
    }
}
