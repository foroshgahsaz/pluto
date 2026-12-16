<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\JalaliColumn;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('site.name')->label('سایت'),
                TextColumn::make('title')->label('عنوان')->searchable(),
                TextColumn::make('slug')->label('اسلاگ'),
                IconColumn::make('is_home')
                    ->label('صفحه اصلی')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedHome)
                    ->falseIcon(Heroicon::OutlinedMinus),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn ($state) => $state instanceof PageStatus ? $state->label() : (string) $state)
                    ->badge(),
                TextColumn::make('updated_at')->label('به‌روزرسانی')->sortable()->formatStateUsing(JalaliColumn::formatter()),
            ])
            ->filters([
                SelectFilter::make('site_id')->label('سایت')->relationship('site', 'name'),
                SelectFilter::make('status')->label('وضعیت')->options(
                    collect(PageStatus::cases())->mapWithKeys(
                        fn (PageStatus $s) => [$s->value => $s->label()]
                    )->all()
                ),
                TernaryFilter::make('is_home')->label('فقط صفحه اصلی'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedHomeModern)
            ->emptyStateHeading('صفحه اصلی را از اینجا بسازید')
            ->emptyStateDescription('ظاهر سایت ← پیج‌بیلدر صفحات ← ساخت صفحه اصلی. برای هر زیرسایت یک صفحه جدا با سوئیچ «صفحه اصلی این سایت» بسازید.')
            ->emptyStateActions([
                Action::make('createHome')
                    ->label('ساخت صفحه اصلی')
                    ->icon(Heroicon::OutlinedHome)
                    ->url(PageResource::getUrl('create').'?home=1'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
