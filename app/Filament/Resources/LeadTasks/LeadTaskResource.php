<?php
namespace App\Filament\Resources\LeadTasks;
use App\Filament\Resources\LeadTasks\Pages;
use App\Models\LeadTask;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class LeadTaskResource extends Resource
{
    protected static ?string $model = LeadTask::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-circle';
    protected static ?string $navigationLabel = 'وظایف پیگیری';
    protected static ?string $modelLabel = 'وظیفه پیگیری';
    protected static ?string $pluralModelLabel = 'وظیفه‌های پیگیری';
    protected static ?string $slug = 'lead-tasks';
    protected static ?int $navigationSort = 11;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function getNavigationBadge(): ?string
    {
        try { $n = LeadTask::due()->count(); } catch (\Throwable) { return null; }
        return $n ? (string) $n : null;
    }
    public static function getNavigationBadgeColor(): ?string { return 'danger'; }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('title')->label('عنوان وظیفه')->required()->maxLength(190)->columnSpanFull(),
        Forms\Components\Select::make('lead_id')->label('لید')->nullable()->searchable()
            ->options(fn () => Lead::latest('id')->limit(200)->get()->mapWithKeys(fn (Lead $l) => [$l->id => $l->displayName().' ('.($l->phone ?: $l->email ?: '—').')'])),
        Forms\Components\Select::make('assigned_to')->label('مسئول')->nullable()->searchable()
            ->options(fn () => User::whereIn('role', ['admin','editor','shop_manager'])->pluck('name','id')),
        Forms\Components\Select::make('type')->label('نوع')->options(LeadTask::TYPES)->default('follow_up')->required(),
        Forms\Components\Select::make('priority')->label('اولویت')->options(LeadTask::PRIORITIES)->default('normal')->required(),
        Forms\Components\DateTimePicker::make('due_at')->label('سررسید')->nullable(),
        Forms\Components\DateTimePicker::make('remind_at')->label('یادآوری')->nullable(),
        Forms\Components\Textarea::make('description')->label('توضیحات')->rows(3)->columnSpanFull(),
        Forms\Components\DateTimePicker::make('completed_at')->label('انجام‌شده در')->nullable(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('وظیفه')->searchable()
            ->color(fn (LeadTask $r) => $r->isOverdue() ? 'danger' : null),
        Tables\Columns\TextColumn::make('lead.name')->label('لید')->placeholder('—'),
        Tables\Columns\TextColumn::make('assignee.name')->label('مسئول')->placeholder('—'),
        Tables\Columns\TextColumn::make('priority')->label('اولویت')->badge()
            ->formatStateUsing(fn ($s) => LeadTask::PRIORITIES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'urgent','high' => 'danger', 'low' => 'gray', default => 'info' }),
        Tables\Columns\TextColumn::make('due_at')->label('سررسید')->dateTime('Y-m-d H:i')->sortable()->placeholder('—'),
        Tables\Columns\IconColumn::make('completed_at')->boolean()->label('انجام‌شده')
            ->getStateUsing(fn (LeadTask $r) => $r->completed_at !== null),
    ])->defaultSort('due_at')
        ->filters([
            Tables\Filters\Filter::make('open')->label('فقط بازها')->query(fn ($q) => $q->whereNull('completed_at'))->default(),
            Tables\Filters\Filter::make('overdue')->label('سررسید گذشته')->query(fn ($q) => $q->whereNull('completed_at')->where('due_at','<',now())),
            Tables\Filters\SelectFilter::make('priority')->label('اولویت')->options(LeadTask::PRIORITIES),
        ])
        ->actions([
            Actions\Action::make('complete')->label('انجام شد')->icon('heroicon-o-check')
                ->visible(fn (LeadTask $r) => $r->completed_at === null)
                ->action(fn (LeadTask $r) => $r->complete(auth()->id())),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListLeadTasks::route('/'), 'create' => Pages\CreateLeadTask::route('/create'), 'edit' => Pages\EditLeadTask::route('/{record}/edit')]; }
}
