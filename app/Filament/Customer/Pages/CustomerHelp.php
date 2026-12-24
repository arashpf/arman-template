<?php
namespace App\Filament\Customer\Pages;
use Filament\Pages\Page;
/** v19 PDF-model: راهنما — short real help for this panel. */
class CustomerHelp extends Page
{
    use ClientSite;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-information-circle';
    protected static ?string $navigationLabel = 'راهنما';
    protected static ?string $title = 'راهنما';
    protected static string|\UnitEnum|null $navigationGroup = 'راهنما';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.customer.help';
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->clientSite(); }
}
