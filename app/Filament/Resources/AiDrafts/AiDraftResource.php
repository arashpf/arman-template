<?php
namespace App\Filament\Resources\AiDrafts;
use App\Filament\Resources\AiDrafts\Pages;
use App\Models\AiDraft;
use App\Models\Article;
use App\Models\Product;
use App\Services\Ai\ContentAssistant;
use Filament\Notifications\Notification;
use Filament\Actions; use Filament\Forms; use Filament\Resources\Resource;
use Filament\Schemas\Schema; use Filament\Tables; use Filament\Tables\Table;
/** Arman v5 growth panel resource. */
class AiDraftResource extends Resource
{
    protected static ?string $model = AiDraft::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationLabel = 'پیش‌نویس‌های هوش مصنوعی';
    protected static ?string $modelLabel = 'پیش‌نویس AI';
    protected static ?string $pluralModelLabel = 'پیش‌نویس‌های AI';
    protected static ?string $slug = 'ai-drafts';
    protected static ?int $navigationSort = 39;
    protected static string|\UnitEnum|null $navigationGroup = 'پیشرفته';
    /** v17: hidden from the builder menu to keep it clean; route still works. */
    public static function shouldRegisterNavigation(): bool { return false; }
    public static function canAccess(): bool
    {
        // Visible when the assistant is on, or while drafts await review.
        try { return ContentAssistant::enabled() || AiDraft::where('status','pending')->exists(); }
        catch (\Throwable) { return false; }
    }
    public static function getNavigationBadge(): ?string
    {
        try { $n = AiDraft::where('status','pending')->count(); } catch (\Throwable) { return null; }
        return $n ? (string) $n : null;
    }
    public static function form(Schema $schema): Schema { return $schema->components([
        Forms\Components\Select::make('type')->label('نوع')->options(AiDraft::TYPES)->required(),
        Forms\Components\Select::make('status')->label('وضعیت')->options(AiDraft::STATUSES)->default('pending')->disabled()->dehydrated(false),
        Forms\Components\TextInput::make('title')->label('عنوان')->maxLength(250)->columnSpanFull(),
        Forms\Components\Textarea::make('body')->label('متن پیش‌نویس (قابل ویرایش قبل از تأیید)')->rows(12)->columnSpanFull(),
        Forms\Components\TextInput::make('meta_title')->label('متا تایتل')->maxLength(250)->columnSpanFull(),
        Forms\Components\Textarea::make('meta_description')->label('متا دیسکریپشن')->rows(2)->maxLength(500)->columnSpanFull(),
        Forms\Components\Textarea::make('prompt')->label('پرامپت ارسال‌شده')->rows(3)->disabled()->dehydrated(false)->columnSpanFull(),
        Forms\Components\TextInput::make('model')->label('مدل')->disabled()->dehydrated(false),
    ])->columns(2); }
    public static function table(Table $table): Table { return $table->columns([
        Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable()->limit(60),
        Tables\Columns\TextColumn::make('type')->label('نوع')->badge()->formatStateUsing(fn ($s) => AiDraft::TYPES[$s] ?? $s),
        Tables\Columns\TextColumn::make('status')->label('وضعیت')->badge()
            ->formatStateUsing(fn ($s) => AiDraft::STATUSES[$s] ?? $s)
            ->color(fn ($s) => match ($s) { 'pending' => 'warning', 'approved','applied' => 'success', 'rejected' => 'danger', default => 'gray' }),
        Tables\Columns\TextColumn::make('model')->label('مدل')->placeholder('—')->toggleable(),
        Tables\Columns\TextColumn::make('created_at')->label('تاریخ')->dateTime('Y-m-d H:i')->sortable(),
    ])->defaultSort('created_at','desc')
        ->headerActions([
            Actions\Action::make('generate')->label('تولید پیش‌نویس جدید')->icon('heroicon-o-sparkles')
                ->visible(fn () => ContentAssistant::enabled() && ContentAssistant::hasApiKey())
                ->form([
                    Forms\Components\Select::make('type')->label('نوع')->options(AiDraft::TYPES)->required(),
                    Forms\Components\Textarea::make('topic')->label('موضوع / اطلاعات قطعی محصول')->rows(4)->required()
                        ->helperText('فقط واقعیت‌ها را بنویسید؛ خروجی پیش‌نویس است و بدون تأیید شما منتشر نمی‌شود.'),
                ])
                ->action(function (array $data): void {
                    try {
                        ContentAssistant::generate($data['type'], $data['topic'], [], auth()->id());
                        Notification::make()->title('پیش‌نویس ساخته شد و در انتظار تأیید شماست')->success()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('تولید انجام نشد')->body($e->getMessage())->danger()->send();
                    }
                }),
        ])
        ->actions([
            Actions\Action::make('approve')->label('تأیید')->icon('heroicon-o-check')->color('success')
                ->visible(fn (AiDraft $r) => $r->status === 'pending')
                ->action(fn (AiDraft $r) => $r->update(['status'=>'approved','reviewed_by'=>auth()->id(),'reviewed_at'=>now()])),
            Actions\Action::make('reject')->label('رد')->icon('heroicon-o-x-mark')->color('danger')
                ->visible(fn (AiDraft $r) => $r->status === 'pending')
                ->action(fn (AiDraft $r) => $r->update(['status'=>'rejected','reviewed_by'=>auth()->id(),'reviewed_at'=>now()])),
            Actions\Action::make('applyArticle')->label('ساخت مقاله پیش‌نویس')->icon('heroicon-o-document-plus')
                ->visible(fn (AiDraft $r) => $r->status === 'approved' && $r->type === 'article')
                ->requiresConfirmation()->modalHeading('مقاله به‌صورت پیش‌نویس (منتشرنشده) ساخته شود؟')
                ->action(function (AiDraft $r): void {
                    $article = Article::create([
                        'title' => $r->title ?: 'بدون عنوان', 'body' => $r->body,
                        'meta_title' => $r->meta_title, 'meta_description' => $r->meta_description,
                        'is_published' => false, 'site_id' => $r->site_id,
                    ]);
                    $r->update(['status'=>'applied','applied_type'=>'articles','applied_id'=>$article->id]);
                    Notification::make()->title('مقاله پیش‌نویس ساخته شد؛ انتشار با شماست')->success()->send();
                }),
            Actions\Action::make('applyProduct')->label('اعمال روی محصول')->icon('heroicon-o-shopping-bag')
                ->visible(fn (AiDraft $r) => $r->status === 'approved' && in_array($r->type, ['product_description','seo_meta'], true))
                ->form([Forms\Components\Select::make('product_id')->label('محصول')->required()->searchable()
                    ->options(fn () => Product::pluck('title','id'))])
                ->action(function (AiDraft $r, array $data): void {
                    $product = Product::findOrFail($data['product_id']);
                    $product->update(array_filter([
                        'description' => $r->type === 'product_description' ? $r->body : null,
                        'meta_title' => $r->meta_title,
                        'meta_description' => $r->meta_description,
                    ], fn ($v) => filled($v)));
                    $r->update(['status'=>'applied','applied_type'=>'products','applied_id'=>$product->id]);
                    Notification::make()->title('روی محصول اعمال شد')->success()->send();
                }),
            Actions\EditAction::make(), Actions\DeleteAction::make(),
        ])
        ->bulkActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => Pages\ListAiDrafts::route('/'), 'create' => Pages\CreateAiDraft::route('/create'), 'edit' => Pages\EditAiDraft::route('/{record}/edit')]; }
}
