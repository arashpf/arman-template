<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MediaResource\Pages;
use App\Models\Media;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'رسانه‌ها';
    protected static ?string $modelLabel = 'رسانه';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\FileUpload::make('path')
                ->label('فایل')
                ->disk('public')
                ->directory('media/' . date('Y/m'))
                ->acceptedFileTypes(['image/*', 'video/*'])
                ->maxSize(51200)
                ->required(),
            Forms\Components\TextInput::make('alt')
                ->label('متن جایگزین (alt)'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
    Tables\Columns\TextColumn::make('id')->label('شناسه'),

    Tables\Columns\ImageColumn::make('preview')
        ->label('پیش‌نمایش')
        ->getStateUsing(fn (Media $record) => asset('storage/' . $record->path))
        ->height(50),
    Tables\Columns\TextColumn::make('filename')->label('نام فایل'),
    Tables\Columns\TextColumn::make('mime_type')->label('نوع'),
    Tables\Columns\TextColumn::make('size')
        ->label('حجم')
        ->formatStateUsing(fn ($state) => number_format($state / 1024, 1) . ' KB'),
    Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d'),
])
            ->actions([
                Actions\Action::make('copy_url')
                    ->label('کپی URL')
                    ->icon('heroicon-o-clipboard')
                    ->action(function (Media $record) {
                        \Filament\Notifications\Notification::make()
                            ->title('لینک: ' . $record->url)
                            ->success()
                            ->send();
                    }),
                Actions\DeleteAction::make()
                    ->before(function (Media $record) {
                        Storage::disk($record->disk)->delete($record->path);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListMedia::route('/'),
            'create' => Pages\CreateMedia::route('/create'),
        ];
    }
}