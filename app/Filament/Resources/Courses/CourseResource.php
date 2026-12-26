<?php
namespace App\Filament\Resources\Courses;
use App\Filament\Resources\Courses\Pages;
use App\Models\Course;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class CourseResource extends Resource
{
    protected static ?string $model = Course::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'دوره‌های آموزشی';
    protected static ?string $modelLabel = 'دوره';
    protected static ?string $pluralModelLabel = 'دوره‌ها';
    protected static ?string $slug = 'courses';
    protected static ?int $navigationSort = 30;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('courses'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان دوره')->required()->maxLength(190)->columnSpanFull(),
        Forms\Components\TextInput::make('slug')->label('نامک')->nullable()->maxLength(191)->helperText('خالی بگذارید تا از عنوان ساخته شود.'),
        Forms\Components\TextInput::make('instructor')->label('مدرس')->maxLength(120),
        Forms\Components\Select::make('level')->label('سطح')->options(Course::LEVELS)->default('beginner')->required(),
        Forms\Components\TextInput::make('price')->label('قیمت (تومان، ۰ = رایگان)')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\TextInput::make('pass_score')->label('نمره قبولی آزمون (٪)')->numeric()->integer()->minValue(1)->maxValue(100)->default(70)->required(),
        Forms\Components\Textarea::make('excerpt')->label('خلاصه')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\Textarea::make('description')->label('توضیحات کامل')->rows(6)->columnSpanFull(),
        Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->minValue(0)->default(0)->required(),
        Forms\Components\Toggle::make('is_published')->label('منتشر شده'),
        Forms\Components\Repeater::make('lessons')->label('درس‌ها')->relationship('lessons')->columnSpanFull()
            ->schema([
                Forms\Components\TextInput::make('title')->label('عنوان درس')->required()->maxLength(190),
                Forms\Components\TextInput::make('video_url')->label('لینک ویدیو')->url()->maxLength(500)->nullable(),
                Forms\Components\Textarea::make('body')->label('متن درس')->rows(5)->columnSpanFull(),
                Forms\Components\TextInput::make('duration_minutes')->label('مدت (دقیقه)')->numeric()->integer()->minValue(0)->nullable(),
                Forms\Components\TextInput::make('sort_order')->label('ترتیب')->numeric()->integer()->default(0),
                Forms\Components\Toggle::make('is_published')->label('منتشر')->default(true),
                Forms\Components\Toggle::make('is_preview')->label('پیش‌نمایش رایگان'),
                Forms\Components\Repeater::make('quiz')->label('آزمون درس (اختیاری)')->columnSpanFull()->defaultItems(0)
                    ->schema([
                        Forms\Components\TextInput::make('question')->label('پرسش')->required()->maxLength(500)->columnSpanFull(),
                        Forms\Components\Repeater::make('options')->label('گزینه‌ها')->simple(
                            Forms\Components\TextInput::make('option')->required()->maxLength(300)
                        )->minItems(2)->defaultItems(4),
                        Forms\Components\TextInput::make('correct')->label('شماره گزینه درست (از ۰)')->numeric()->integer()->minValue(0)->required()
                            ->helperText('۰ یعنی گزینه اول. پاسخ درست هرگز به مرورگر دانشجو فرستاده نمی‌شود.'),
                    ])->columns(2)->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null),
            ])->columns(2)->defaultItems(0)->reorderable()->collapsible()
            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
            ->addActionLabel('افزودن درس'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('دوره')->searchable(),
        Tables\Columns\TextColumn::make('instructor')->label('مدرس')->placeholder('—'),
        Tables\Columns\TextColumn::make('price')->label('قیمت (تومان)')->numeric(),
        Tables\Columns\TextColumn::make('lessons_count')->label('درس')->counts('lessons'),
        Tables\Columns\TextColumn::make('enrollments_count')->label('دانشجو')->counts('enrollments'),
        Tables\Columns\IconColumn::make('is_published')->boolean()->label('منتشر'),
    ])->defaultSort('sort_order')
        ->actions([Actions\EditAction::make(), Actions\DeleteAction::make()])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListCourses::route('/'), 'create' => Pages\CreateCourse::route('/create'), 'edit' => Pages\EditCourse::route('/{record}/edit')]; }
}
