<?php
namespace App\Filament\Resources\CourseEnrollments;
use App\Filament\Resources\CourseEnrollments\Pages;
use App\Models\CourseEnrollment;
use App\Models\Course;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class CourseEnrollmentResource extends Resource
{
    protected static ?string $model = CourseEnrollment::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'دانشجویان دوره‌ها';
    protected static ?string $modelLabel = 'ثبت‌نام دوره';
    protected static ?string $pluralModelLabel = 'ثبت‌نام‌های دوره';
    protected static ?string $slug = 'course-enrollments';
    protected static ?int $navigationSort = 31;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool { return \App\Support\GrowthModules::enabled('courses'); }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('course_id')->label('دوره')->required()->searchable()->options(fn () => Course::pluck('title','id')),
        Forms\Components\TextInput::make('name')->label('نام دانشجو')->required()->maxLength(120),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->required()->maxLength(190),
        Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(40)->nullable(),
        Forms\Components\TextInput::make('progress_percent')->label('پیشرفت (٪)')->numeric()->integer()->minValue(0)->maxValue(100)->disabled()->dehydrated(false),
        Forms\Components\Select::make('status')->label('وضعیت دسترسی')->options(CourseEnrollment::STATUSES)->default('active')->required(),
        Forms\Components\Select::make('source')->label('منبع دسترسی')->options(CourseEnrollment::SOURCES)->default('manual')->required(),
        Forms\Components\TextInput::make('certificate_code')->label('کد گواهی')->disabled()->dehydrated(false)->placeholder('—'),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('دانشجو')->searchable(),
        Tables\Columns\TextColumn::make('course.title')->label('دوره'),
        Tables\Columns\TextColumn::make('email')->label('ایمیل')->searchable()->toggleable(),
        Tables\Columns\TextColumn::make('status')->label('دسترسی')->badge()
            ->formatStateUsing(fn ($s, CourseEnrollment $r) => $r->statusLabel())
            ->color(fn ($s) => match ($s) { 'active' => 'success', 'pending_payment' => 'warning', default => 'danger' }),
        Tables\Columns\TextColumn::make('progress_percent')->label('پیشرفت ٪')->badge()
            ->color(fn ($s) => $s >= 100 ? 'success' : 'info'),
        Tables\Columns\TextColumn::make('completed_at')->label('تکمیل')->dateTime('Y-m-d')->placeholder('—'),
        Tables\Columns\TextColumn::make('created_at')->label('ثبت‌نام')->dateTime('Y-m-d')->sortable(),
    ])->defaultSort('created_at','desc')
        ->actions([
            Actions\Action::make('grant')->label('فعال‌سازی دستی')->icon('heroicon-o-check-circle')
                ->visible(fn (CourseEnrollment $r) => !$r->isActive())
                ->requiresConfirmation()
                ->action(fn (CourseEnrollment $r) => $r->forceFill([
                    'status' => 'active', 'source' => 'manual', 'granted_by' => auth()->id(),
                ])->save()),
            Actions\Action::make('revoke')->label('قطع دسترسی')->icon('heroicon-o-no-symbol')->color('danger')
                ->visible(fn (CourseEnrollment $r) => $r->isActive())
                ->requiresConfirmation()
                ->action(fn (CourseEnrollment $r) => $r->forceFill(['status' => 'revoked'])->save()),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListCourseEnrollments::route('/'), 'create' => Pages\CreateCourseEnrollment::route('/create'), 'edit' => Pages\EditCourseEnrollment::route('/{record}/edit')]; }
}
