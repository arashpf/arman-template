<?php
namespace App\Filament\Resources\ReusableBlocks;
use App\Filament\Resources\ReusableBlocks\Pages;
use App\Filament\Support\BlockSchemas;
use App\Models\ReusableBlock;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
class ReusableBlockResource extends Resource
{
    protected static ?string $model = ReusableBlock::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static ?string $navigationLabel = 'بلوک‌های قابل استفاده مجدد';
    protected static ?string $modelLabel = 'بلوک قابل استفاده مجدد';
    protected static ?string $pluralModelLabel = 'بلوک‌های قابل استفاده مجدد';
    protected static ?string $slug = 'reusable-blocks';
    protected static ?int $navigationSort = 8;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان بلوک')->required()->maxLength(190),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)
            ->rules(['nullable','regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u']),
        Forms\Components\Builder::make('blocks')->label('بلوک‌ها')->columnSpanFull()->blocks(BlockSchemas::blocks()),
        Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
        Tables\Columns\IconColumn::make('is_active')->boolean()->label('فعال'),
        Tables\Columns\TextColumn::make('updated_at')->label('آخرین ویرایش')->dateTime('Y-m-d H:i'),
    ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]); }
    public static function getPages(): array { return ['index'=>Pages\ListReusableBlocks::route('/'),'create'=>Pages\CreateReusableBlock::route('/create'),'edit'=>Pages\EditReusableBlock::route('/{record}/edit')]; }
}
