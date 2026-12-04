<?php

namespace App\Services\Dashboard;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use App\Support\PersianDate;
use App\Support\Tenancy\SiteScope;
class RoleKpiService
{
    public function __construct(
        protected AdminDashboardService $dashboard,
    ) {}

    /**
     * @return list<array{key:string,label:string,value:string,hint:string}>
     */
    public function cardsFor(User $user): array
    {
        $role = $this->primaryRoleKey($user);
        $siteIds = $this->dashboard->siteIds($user);
        $monthStart = now()->startOfMonth();

        return match ($role) {
            'journalist' => $this->journalistCards($user, $siteIds, $monthStart),
            'copy_editor' => $this->copyEditorCards($user, $siteIds, $monthStart),
            'editor_in_chief' => $this->editorInChiefCards($user, $siteIds, $monthStart),
            'regional_admin' => $this->regionalAdminCards($user, $siteIds, $monthStart),
            default => $this->defaultCards($user, $siteIds, $monthStart),
        };
    }

    protected function primaryRoleKey(User $user): string
    {
        if ($user->isGlobalOperator()) {
            return 'regional_admin';
        }

        $priority = ['regional_admin', 'editor_in_chief', 'copy_editor', 'journalist'];
        $names = $user->roles->pluck('name')->all();

        foreach ($priority as $key) {
            if (in_array($key, $names, true)) {
                return $key;
            }
        }

        return 'default';
    }

    /**
     * @param  list<int>  $siteIds
     * @return list<array{key:string,label:string,value:string,hint:string}>
     */
    protected function journalistCards(User $user, array $siteIds, \DateTimeInterface $monthStart): array
    {
        $base = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('created_by', $user->id);

        $drafts = (clone $base)->where('status', ArticleStatus::Draft)->count();
        $inReview = (clone $base)->where('status', ArticleStatus::InReview)->count();
        $publishedMonth = (clone $base)
            ->where('status', ArticleStatus::Published)
            ->where('published_at', '>=', $monthStart)
            ->count();

        return [
            $this->card('drafts', 'پیش‌نویس‌های من', $drafts, 'خبرهای در دست نگارش'),
            $this->card('in_review', 'در صف بررسی', $inReview, 'منتظر تأیید تحریریه'),
            $this->card('published_month', 'منتشرشده این ماه', $publishedMonth, 'خبرهای منتشرشده با نام شما'),
        ];
    }

    /**
     * @param  list<int>  $siteIds
     * @return list<array{key:string,label:string,value:string,hint:string}>
     */
    protected function copyEditorCards(User $user, array $siteIds, \DateTimeInterface $monthStart): array
    {
        $queue = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('status', ArticleStatus::InReview)
            ->count();

        $touched = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('editor_id', $user->id)
            ->where('updated_at', '>=', $monthStart)
            ->count();

        $approvedMonth = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('editor_id', $user->id)
            ->where('status', ArticleStatus::Published)
            ->where('published_at', '>=', $monthStart)
            ->count();

        return [
            $this->card('review_queue', 'صف بررسی', $queue, 'خبرهای منتظر تأیید/رد'),
            $this->card('touched_month', 'ویرایش این ماه', $touched, 'خبرهایی که شما در تحریریه لمس کردید'),
            $this->card('published_month', 'انتشار این ماه', $approvedMonth, 'خبرهای منتشرشده پس از تأیید شما'),
        ];
    }

    /**
     * @param  list<int>  $siteIds
     * @return list<array{key:string,label:string,value:string,hint:string}>
     */
    protected function editorInChiefCards(User $user, array $siteIds, \DateTimeInterface $monthStart): array
    {
        $scheduled = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('status', ArticleStatus::Scheduled)
            ->count();

        $publishedMonth = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('status', ArticleStatus::Published)
            ->where('published_at', '>=', $monthStart)
            ->count();

        $approved = Article::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->whereIn('site_id', $siteIds)
            ->where('status', ArticleStatus::Approved)
            ->count();

        return [
            $this->card('scheduled', 'زمان‌بندی‌شده', $scheduled, 'در صف انتشار خودکار'),
            $this->card('approved', 'آماده انتشار', $approved, 'تأییدشده و منتظر زمان‌بندی/انتشار'),
            $this->card('published_month', 'منتشرشده این ماه', $publishedMonth, 'کل انتشار سایت‌های مجاز'),
        ];
    }

    /**
     * @param  list<int>  $siteIds
     * @return list<array{key:string,label:string,value:string,hint:string}>
     */
    protected function regionalAdminCards(User $user, array $siteIds, \DateTimeInterface $monthStart): array
    {
        $stats = $this->dashboard->headlineStats($user);

        return [
            $this->card('active_sites', 'سایت فعال', $stats['active_sites'], 'زیرسایت‌های در دسترس شما'),
            $this->card('published', 'خبر منتشرشده', $stats['published'], 'کل خبرهای منتشرشده'),
            $this->card('views', 'بازدید ثبت‌شده', $stats['views'], 'مجموع بازدید صفحات خبر'),
        ];
    }

    /**
     * @param  list<int>  $siteIds
     * @return list<array{key:string,label:string,value:string,hint:string}>
     */
    protected function defaultCards(User $user, array $siteIds, \DateTimeInterface $monthStart): array
    {
        $stats = $this->dashboard->headlineStats($user);

        return [
            $this->card('published', 'خبر منتشرشده', $stats['published'], 'در محدوده دسترسی شما'),
            $this->card('users', 'کاربر فعال', $stats['users'], 'کاربران مرتبط با سایت‌ها'),
            $this->card('views', 'بازدید', $stats['views'], 'آمار تجمیعی بازدید'),
        ];
    }

    /**
     * @return array{key:string,label:string,value:string,hint:string}
     */
    protected function card(string $key, string $label, int $value, string $hint): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'value' => PersianDate::persianDigits(number_format($value)),
            'hint' => $hint,
        ];
    }

    public function roleLabel(User $user): string
    {
        return match ($this->primaryRoleKey($user)) {
            'journalist' => 'خبرنگار',
            'copy_editor' => 'ویراستار',
            'editor_in_chief' => 'سردبیر',
            'regional_admin' => 'مدیر منطقه‌ای',
            default => 'کاربر',
        };
    }
}