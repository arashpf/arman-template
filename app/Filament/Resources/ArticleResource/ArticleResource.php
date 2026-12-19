<?php

namespace App\Filament\Resources\ArticleResource;

use App\Filament\Resources\ArticleResource\Pages;
use App\Models\Article;
use App\Models\Media;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'مقالات';
    protected static ?string $modelLabel = 'مقاله';
    protected static ?string $slug = 'articles';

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
                    Forms\Components\RichEditor::make('body')
                        ->label('متن مقاله')
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\Select::make('cover_media_id')
                        ->label('تصویر کاور')
                        ->options(fn () => Media::where('mime_type', 'like', 'image/%')
                            ->pluck('filename', 'id'))
                        ->searchable(),
                    Forms\Components\Toggle::make('is_published')
                        ->label('منتشر شده')
                        ->default(false),
                    Forms\Components\DateTimePicker::make('published_at')
                        ->label('تاریخ انتشار')
                        ->seconds(false)
                        ->nullable(),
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
                    ->getStateUsing(fn (Article $record) => $record->cover?->url),
                Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
                Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر شده'),
                Tables\Columns\TextColumn::make('published_at')->dateTime('Y-m-d')->label('تاریخ انتشار'),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit'   => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}