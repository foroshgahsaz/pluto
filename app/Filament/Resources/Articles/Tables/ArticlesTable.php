<?php

namespace App\Filament\Resources\Articles\Tables;

use App\Enums\ArticleFormat;
use App\Enums\ArticleStatus;
use App\Models\Author;
use App\Support\PersianDate;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable()->limit(40),
                TextColumn::make('format')
                    ->label('نوع')
                    ->badge()
                    ->formatStateUsing(fn (ArticleFormat|string $state): string => $state instanceof ArticleFormat ? $state->label() : ArticleFormat::from($state)->label()),
                TextColumn::make('short_code')
                    ->label('لینک کوتاه')
                    ->toggleable()
                    ->copyable()
                    ->copyableState(fn ($record) => $record->shortLinkUrl())
                    ->placeholder('—'),
                TextColumn::make('site.name')->label('سایت')->sortable(),
                TextColumn::make('category.name')->label('دسته'),
                TextColumn::make('author.display_name')->label('نویسنده')->toggleable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (ArticleStatus|string $state): string => $state instanceof ArticleStatus ? $state->label() : ArticleStatus::from($state)->label()),
                IconColumn::make('is_featured')->label('ویژه')->boolean(),
                IconColumn::make('is_selected')->label('منتخب')->boolean(),
                TextColumn::make('updated_at')
                    ->label('آخرین ویرایش')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => PersianDate::format($state, 'Y/m/d H:i')),
                TextColumn::make('published_at')
                    ->label('انتشار')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => PersianDate::format($state, 'Y/m/d H:i')),
                TextColumn::make('scheduled_for')
                    ->label('زمان‌بندی')
                    ->toggleable()
                    ->formatStateUsing(fn ($state): string => PersianDate::format($state, 'Y/m/d H:i')),
            ])
            ->filters([
                SelectFilter::make('format')
                    ->label('نوع خبر')
                    ->options(collect(ArticleFormat::cases())->mapWithKeys(
                        fn (ArticleFormat $f): array => [$f->value => $f->label()]
                    )),
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options(collect(ArticleStatus::cases())->mapWithKeys(
                        fn (ArticleStatus $status): array => [$status->value => $status->label()]
                    )),
                SelectFilter::make('site_id')
                    ->label('سایت')
                    ->relationship('site', 'name'),
                SelectFilter::make('author_id')
                    ->label('نویسنده')
                    ->options(fn (): array => Author::query()
                        ->withoutGlobalScopes()
                        ->orderBy('display_name')
                        ->pluck('display_name', 'id')
                        ->all())
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
