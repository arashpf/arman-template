<?php

namespace App\Filament\Pages;

use App\Models\Media;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'تنظیمات سایت';
    protected static ?string $title = 'تنظیمات سایت';
    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    public function mount(): void
    {
        $values = [];
        foreach (config('site_settings') as $fields) {
            foreach ($fields as $key => $meta) {
                $values[$key] = Setting::get($key, '');
            }
        }
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $schemaArray = [];

        foreach (config('site_settings') as $group => $fields) {
            $section = [];
            foreach ($fields as $key => $meta) {
                $field = match ($meta['type']) {
                    'textarea' => Forms\Components\Textarea::make($key)
                        ->label($meta['label'])
                        ->rows(3),

                    'media' => Forms\Components\Select::make($key)
                        ->label($meta['label'])
                        ->options(fn () => Media::where('mime_type', 'like', 'image/%')
                            ->pluck('filename', 'id'))
                        ->searchable(),

                    default => Forms\Components\TextInput::make($key)
                        ->label($meta['label']),
                };
                $section[] = $field;
            }
            $schemaArray[] = Section::make($group)->schema($section);
        }

        return $schema->components($schemaArray)->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            $group = 'general';
            foreach (config('site_settings') as $g => $fields) {
                if (array_key_exists($key, $fields)) {
                    $group = $g;
                    break;
                }
            }
            Setting::set($key, is_array($value) ? json_encode($value) : $value, $group);
        }

        Notification::make()->title('تنظیمات ذخیره شد')->success()->send();
    }
}