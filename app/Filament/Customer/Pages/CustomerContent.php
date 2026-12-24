<?php
namespace App\Filament\Customer\Pages;

use App\Support\ClientPermissions;
use App\Support\EditableContent;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * v18: «محتوای سایت من» — the customer edits the words/images/contact
 * details of their own site (hero, stats, services, CTA, contact, logo)
 * through safe fields only. Layout, colors and raw code stay with the
 * builder; the design pulls these values in via {{placeholders}} and
 * [[products]]/[[articles]] blocks, so saving here updates the site.
 * Shown only when the builder granted the «homepage» permission.
 */
class CustomerContent extends Page implements HasForms
{
    use ClientSite, InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pencil-square';
    protected static ?string $navigationLabel = 'محتوای سایت من';
    protected static ?string $title = 'محتوای سایت من';
    protected static string|\UnitEnum|null $navigationGroup = 'محتوا';
    protected static ?int $navigationSort = 9;
    protected string $view = 'filament.customer.content';
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return ClientPermissions::currentClientCan('homepage', 'view');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    private function canEdit(): bool
    {
        return ClientPermissions::currentClientCan('homepage', 'edit');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill(EditableContent::formValues($this->clientSite()));
    }

    public function form(Schema $schema): Schema
    {
        $groups = [];
        foreach (EditableContent::FIELDS as [$key, $label, $type, $group]) {
            $field = $type === 'textarea'
                ? Forms\Components\Textarea::make($key)->label($label)->rows(3)->columnSpanFull()
                : Forms\Components\TextInput::make($key)->label($label)
                    ->maxLength(500)
                    ->extraInputAttributes(in_array($type, ['url', 'image'], true)
                        ? ['dir' => 'ltr', 'style' => 'text-align:left'] : []);
            if ($type === 'image') {
                $field->helperText('لینک عکس را از بخش «رسانه» کپی و اینجا بچسبانید.');
            }
            $groups[$group][] = $field;
        }
        $sections = [];
        foreach ($groups as $group => $fields) {
            $sections[] = Section::make($group)->schema($fields)->columns(2);
        }
        return $schema->components($sections)->statePath('data')
            ->disabled(!$this->canEdit());
    }

    protected function getHeaderActions(): array
    {
        if (!$this->canEdit()) return [];
        return [Action::make('save')->label('ذخیره و اعمال روی سایت')
            ->icon('heroicon-o-check')->action(fn () => $this->save())];
    }

    public function save(): void
    {
        abort_unless($this->canEdit(), 403);
        // Whitelist inside EditableContent::save: only the safe content
        // keys of this customer's own site can ever be written.
        EditableContent::save($this->clientSite(),
            array_merge($this->data ?? [], $this->form->getState()));
        Notification::make()->title('محتوای سایت ذخیره شد')
            ->body('تغییرها روی سایت شما اعمال شد.')->success()->send();
    }
}
