<?php
namespace App\Filament\Resources\Leads;
use App\Filament\Resources\Leads\Pages;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\User;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
use Illuminate\Support\Facades\Route;
class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'لیدها (CRM)';
    protected static ?string $modelLabel = 'لید';
    protected static ?string $pluralModelLabel = 'لیدها';
    protected static ?string $slug = 'leads';
    protected static ?int $navigationSort = 9;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    public static function getNavigationBadge(): ?string
    {
        try { $n = Lead::where('status', 'new')->count(); } catch (\Throwable) { return null; }
        return $n ? (string) $n : null;
    }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\TextInput::make('name')->label('نام')->maxLength(190),
        Forms\Components\TextInput::make('company')->label('شرکت')->maxLength(190),
        Forms\Components\TextInput::make('email')->label('ایمیل')->email()->maxLength(190),
        Forms\Components\TextInput::make('phone')->label('تلفن')->maxLength(40),
        Forms\Components\Select::make('source')->label('منبع')->options(Lead::SOURCES)->default('manual')->required(),
        Forms\Components\Select::make('type')->label('نوع')->options(Lead::TYPES)->default('contact')->required(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(Lead::STATUSES)->default('new')->required(),
        Forms\Components\Select::make('stage_id')->label('مرحله خط لوله فروش')->nullable()->searchable()
            ->options(fn () => \Illuminate\Support\Facades\Schema::hasTable('lead_stages')
                ? LeadStage::active()->pluck('name','id') : []),
        Forms\Components\Select::make('assigned_to')->label('مسئول پیگیری')->nullable()->searchable()
            ->options(fn () => User::whereIn('role', ['admin', 'editor', 'shop_manager'])->pluck('name', 'id')),
        Forms\Components\TagsInput::make('tags')->label('برچسب‌ها')->columnSpanFull(),
        Forms\Components\TextInput::make('subject')->label('موضوع')->maxLength(255)->columnSpanFull(),
        Forms\Components\Textarea::make('message')->label('پیام')->rows(4)->columnSpanFull(),
        Forms\Components\Textarea::make('notes')->label('یادداشت داخلی')->rows(3)->columnSpanFull(),
        Forms\Components\DateTimePicker::make('last_contacted_at')->label('آخرین تماس')->nullable(),
        Placeholder::make('payload_view')->label('داده خام منبع')
            ->content(fn (?Lead $record) => $record?->payload
                ? json_encode($record->payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '—')
            ->columnSpanFull(),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('name')->label('نام')->searchable()
            ->formatStateUsing(fn ($state, Lead $r) => $state ?: $r->displayName()),
        Tables\Columns\TextColumn::make('phone')->label('تلفن')->searchable()->placeholder('—'),
        Tables\Columns\TextColumn::make('email')->label('ایمیل')->searchable()->placeholder('—')->toggleable(),
        Tables\Columns\TextColumn::make('source')->label('منبع')->badge()
            ->formatStateUsing(fn ($s) => Lead::SOURCES[$s] ?? $s),
        Tables\Columns\TextColumn::make('type')->label('نوع')
            ->formatStateUsing(fn ($s) => Lead::TYPES[$s] ?? $s)->toggleable(),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => Lead::STATUSES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'new' => 'warning', 'won' => 'success', 'lost', 'spam' => 'danger', default => 'info' }),
        Tables\Columns\TextColumn::make('stage.name')->label('مرحله فروش')->badge()->placeholder('—'),
        Tables\Columns\TextColumn::make('assignee.name')->label('مسئول')->placeholder('—'),
        Tables\Columns\TextColumn::make('tags')->label('برچسب‌ها')->badge()->toggleable(),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
    ])->defaultSort('created_at', 'desc')
        ->filters([
            Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options(Lead::STATUSES),
            Tables\Filters\SelectFilter::make('stage_id')->label('مرحله فروش')
                ->options(fn () => \Illuminate\Support\Facades\Schema::hasTable('lead_stages')
                    ? LeadStage::active()->pluck('name','id') : []),
            Tables\Filters\SelectFilter::make('source')->label('منبع')->options(Lead::SOURCES),
            Tables\Filters\SelectFilter::make('type')->label('نوع')->options(Lead::TYPES),
            Tables\Filters\SelectFilter::make('assigned_to')->label('مسئول')
                ->options(fn () => User::whereIn('role', ['admin', 'editor', 'shop_manager'])->pluck('name', 'id')),
        ])
        ->headerActions([
            Actions\Action::make('exportCsv')->label('خروجی CSV')->icon('heroicon-o-arrow-down-tray')
                ->url(fn () => Route::has('admin.exports.leads') ? route('admin.exports.leads') : url('/admin/exports/leads'))
                ->openUrlInNewTab(),
        ])
        ->actions([
            Actions\Action::make('markContacted')->label('تماس گرفته شد')->icon('heroicon-o-phone')
                ->visible(fn (Lead $r) => $r->status === 'new')
                ->action(fn (Lead $r) => $r->update(['status' => 'contacted', 'last_contacted_at' => now()])),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([
            Actions\BulkActionGroup::make([
                Actions\BulkAction::make('assign')->label('واگذاری به مسئول')
                    ->form([Forms\Components\Select::make('assigned_to')->label('مسئول')->required()
                        ->options(fn () => User::whereIn('role', ['admin', 'editor', 'shop_manager'])->pluck('name', 'id'))])
                    ->action(fn ($records, array $data) => $records->each->update(['assigned_to' => $data['assigned_to']])),
                Actions\BulkAction::make('setStatus')->label('تغییر وضعیت')
                    ->form([Forms\Components\Select::make('status')->label('وضعیت')->options(Lead::STATUSES)->required()])
                    ->action(fn ($records, array $data) => $records->each->update(['status' => $data['status']])),
                Actions\DeleteBulkAction::make(),
            ]),
        ]); }
    public static function getPages(): array { return ['index' => Pages\ListLeads::route('/'), 'create' => Pages\CreateLead::route('/create'), 'edit' => Pages\EditLead::route('/{record}/edit')]; }
    public static function getGloballySearchableAttributes(): array { return ['name','email','phone','company','subject']; }
}
