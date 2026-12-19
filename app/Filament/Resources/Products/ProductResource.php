<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages;
use App\Models\Media;
use App\Models\Product;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'محصولات';
    protected static ?string $modelLabel = 'محصول';
    protected static ?string $slug = 'products';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Forms\Components\TextInput::make('title')
                        ->label('عنوان')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Set $set) =>
                            $set('slug', Str::slug($state))),
                    Forms\Components\TextInput::make('slug')
                        ->label('نامک (slug)')
                        ->required(),
                    Forms\Components\Textarea::make('excerpt')
                        ->label('خلاصه')
                        ->rows(2),
                    Forms\Components\RichEditor::make('description')
                        ->label('توضیحات')
                        ->columnSpanFull(),
                    Forms\Components\Select::make('cover_media_id')
                        ->label('تصویر کاور')
                        ->options(fn () => Media::where('mime_type', 'like', 'image/%')
                            ->pluck('filename', 'id'))
                        ->searchable(),
                    Forms\Components\TextInput::make('price')
                        ->label('قیمت (تومان)')
                        ->numeric()
                        ->nullable(),
                    Forms\Components\Toggle::make('is_published')
                        ->label('منتشر شده')
                        ->default(false),
                    Forms\Components\TextInput::make('sort_order')
                        ->label('ترتیب نمایش')
                        ->numeric()
                        ->default(0),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('شناسه'),
                Tables\Columns\ImageColumn::make('cover.path')
                    ->label('کاور')
                    ->disk('public')
                    ->height(50)
                    ->getStateUsing(fn (Product $record) => $record->cover?->url),
                Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('قیمت')
                    ->formatStateUsing(fn ($state) => $state ? number_format($state) . ' تومان' : '—'),
                Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده'),
                Tables\Columns\TextColumn::make('sort_order')->label('ترتیب'),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit'   => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}