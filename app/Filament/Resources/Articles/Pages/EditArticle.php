<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Enums\ArticleStatus;
use App\Filament\Concerns\GuardsAuthorizedSiteId;
use App\Filament\Resources\Articles\ArticleResource;
use App\Livewire\Admin\ArticleEditInsightsPanel;
use App\Models\Article;
use App\Services\Editorial\ArticleEditLockService;
use App\Services\Editorial\ArticleRevisionRecorder;
use App\Services\Editorial\StoreArticleFeaturedImage;
use App\Services\Editorial\SyncArticleGallery;
use App\Services\Editorial\SyncArticleKeywords;
use App\Services\Editorial\SyncArticleSyndicationChannels;
use App\Services\Editorial\TransitionArticleStatus;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use App\Forms\Components\JalaliDateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditArticle extends EditRecord
{
    use GuardsAuthorizedSiteId;

    protected static string $resource = ArticleResource::class;

    public bool $editLockBlocked = false;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-article-form-page',
    ];

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->applyEditLock();
    }

    public function destroy(): void
    {
        $user = auth()->user();
        if ($user) {
            app(ArticleEditLockService::class)->release($this->getRecord(), $user);
        }

        parent::destroy();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Livewire::make(ArticleEditInsightsPanel::class, fn (): array => [
                'articleId' => $this->getRecord()->getKey(),
            ]),
            $this->getFormContentComponent(),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    protected function applyEditLock(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        /** @var Article $article */
        $article = $this->getRecord();
        $locks = app(ArticleEditLockService::class);

        if ($locks->isLockedByOther($article, $user)) {
            $this->editLockBlocked = true;
            $this->form->disabled();

            return;
        }

        $locks->acquire($article, $user);
        $this->editLockBlocked = false;
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Article $record */
        $record = $this->getRecord();
        $data['keyword_list'] = $record->keywords()->pluck('keyword')->all();
        $data['gallery_media_ids'] = $record->attachments()->orderBy('sort_order')->pluck('media_id')->all();
        $data['syndication_channel_ids'] = $record->syndicationChannels()->pluck('site_syndication_channels.id')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();
        if ($user && app(ArticleEditLockService::class)->isLockedByOther($this->getRecord(), $user)) {
            throw ValidationException::withMessages([
                'title' => 'این خبر توسط کاربر دیگری در حال ویرایش است.',
            ]);
        }

        $data['site_id'] = $this->getRecord()->site_id;
        $data = $this->guardSiteId($data, 'articles.update', sanitizeBody: true);
        $data['updated_by'] = auth()->id();
        unset($data['featured_image'], $data['keyword_list'], $data['status'], $data['gallery_media_ids'], $data['syndication_channel_ids']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Article $record */
        $featuredImage = $this->form->getState()['featured_image'] ?? null;
        $state = $this->form->getState();
        $keywords = $state['keyword_list'] ?? [];
        $galleryIds = $state['gallery_media_ids'] ?? [];
        $syndicationIds = $state['syndication_channel_ids'] ?? [];

        $record = parent::handleRecordUpdate($record, $data);

        app(SyncArticleGallery::class)->handle($record, is_array($galleryIds) ? $galleryIds : []);
        app(SyncArticleSyndicationChannels::class)->handle($record, is_array($syndicationIds) ? $syndicationIds : []);
        app(SyncArticleKeywords::class)->handle($record, is_array($keywords) ? $keywords : []);
        app(StoreArticleFeaturedImage::class)->handle($record, is_string($featuredImage) ? $featuredImage : null, auth()->user());
        app(ArticleRevisionRecorder::class)->record($record, auth()->user(), 'ویرایش خبر');

        activity('editorial')
            ->causedBy(auth()->user())
            ->performedOn($record)
            ->withProperties(['site_id' => $record->site_id])
            ->log('article.updated');

        return $record->fresh();
    }

    protected function getHeaderActions(): array
    {
        /** @var Article $article */
        $article = $this->getRecord();
        $user = auth()->user();
        $transitions = app(TransitionArticleStatus::class);

        return [
            Action::make('submit')
                ->label('ارسال برای بررسی')
                ->visible(fn () => $article->status === ArticleStatus::Draft && $user?->can('submit', $article))
                ->requiresConfirmation()
                ->action(function () use ($transitions, $article): void {
                    $transitions->submit(auth()->user(), $article);
                    $this->refreshFormData(['status', 'rejection_reason']);
                    Notification::make()->title('خبر برای بررسی ارسال شد')->success()->send();
                }),

            Action::make('approve')
                ->label('تأیید')
                ->color('success')
                ->visible(fn () => $article->status === ArticleStatus::InReview && $user?->can('approve', $article))
                ->requiresConfirmation()
                ->action(function () use ($transitions, $article): void {
                    $transitions->approve(auth()->user(), $article);
                    $this->refreshFormData(['status', 'editor_id', 'rejection_reason']);
                    Notification::make()->title('خبر تأیید شد')->success()->send();
                }),

            Action::make('reject')
                ->label('رد')
                ->color('danger')
                ->visible(fn () => $article->status === ArticleStatus::InReview && $user?->can('reject', $article))
                ->form([
                    Textarea::make('rejection_reason')->label('دلیل رد')->required(),
                ])
                ->action(function (array $data) use ($transitions, $article): void {
                    $transitions->reject(auth()->user(), $article, $data['rejection_reason']);
                    $this->refreshFormData(['status', 'rejection_reason', 'editor_id']);
                    Notification::make()->title('خبر رد شد')->warning()->send();
                }),

            Action::make('returnToDraft')
                ->label('بازگشت به پیش‌نویس')
                ->visible(fn () => $article->status === ArticleStatus::Rejected && $user?->can('update', $article))
                ->action(function () use ($transitions, $article): void {
                    $transitions->returnRejectedToDraft(auth()->user(), $article);
                    $this->refreshFormData(['status', 'rejection_reason']);
                    Notification::make()->title('به پیش‌نویس بازگشت')->success()->send();
                }),

            Action::make('publishNow')
                ->label('انتشار فوری')
                ->color('success')
                ->visible(fn () => in_array($article->status, [ArticleStatus::Approved, ArticleStatus::Scheduled], true) && $user?->can('publish', $article))
                ->requiresConfirmation()
                ->action(function () use ($transitions, $article): void {
                    $transitions->publishNow(auth()->user(), $article);
                    $this->refreshFormData(['status', 'published_at', 'scheduled_for']);
                    Notification::make()->title('خبر منتشر شد')->success()->send();
                }),

            Action::make('schedule')
                ->label('زمان‌بندی انتشار')
                ->visible(fn () => $article->status === ArticleStatus::Approved && $user?->can('schedule', $article))
                ->form([
                    JalaliDateTimePicker::make('scheduled_for')->label('زمان انتشار')->required(),
                ])
                ->action(function (array $data) use ($transitions, $article): void {
                    $when = $data['scheduled_for'] instanceof \DateTimeInterface
                        ? \DateTimeImmutable::createFromInterface($data['scheduled_for'])
                        : new \DateTimeImmutable((string) $data['scheduled_for']);
                    $transitions->schedule(auth()->user(), $article, $when);
                    $this->refreshFormData(['status', 'scheduled_for']);
                    Notification::make()->title('انتشار زمان‌بندی شد')->success()->send();
                }),

            Action::make('cancelSchedule')
                ->label('لغو زمان‌بندی')
                ->visible(fn () => $article->status === ArticleStatus::Scheduled && $user?->can('schedule', $article))
                ->action(function () use ($transitions, $article): void {
                    $transitions->cancelSchedule(auth()->user(), $article);
                    $this->refreshFormData(['status', 'scheduled_for']);
                    Notification::make()->title('زمان‌بندی لغو شد')->success()->send();
                }),

            Action::make('archive')
                ->label('بایگانی')
                ->visible(fn () => $article->status === ArticleStatus::Published && $user?->can('archive', $article))
                ->requiresConfirmation()
                ->action(function () use ($transitions, $article): void {
                    $transitions->archive(auth()->user(), $article);
                    $this->refreshFormData(['status']);
                    Notification::make()->title('خبر بایگانی شد')->success()->send();
                }),

            Action::make('unpublish')
                ->label('لغو انتشار')
                ->color('warning')
                ->visible(fn () => $article->status === ArticleStatus::Published && $user?->can('publish', $article))
                ->requiresConfirmation()
                ->action(function () use ($transitions, $article): void {
                    $transitions->unpublishToDraft(auth()->user(), $article);
                    $this->refreshFormData(['status', 'published_at', 'scheduled_for']);
                    Notification::make()->title('خبر به پیش‌نویس برگشت')->success()->send();
                }),

            DeleteAction::make()
                ->visible(fn () => $user?->can('delete', $article)),
        ];
    }
}
