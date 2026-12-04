<?php

namespace App\Filament\Resources\Sites\RelationManagers;

use App\Enums\SyndicationPlatform;
use App\Filament\Support\JalaliColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class SyndicationChannelsRelationManager extends RelationManager
{
    protected static string $relationship = 'syndicationChannels';

    protected static ?string $title = 'انتشار در پیام‌رسان‌ها';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->isGlobalOperator() ?? false;
    }

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->isGlobalOperator() ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('platform')
                ->label('پلتفرم')
                ->options(collect(SyndicationPlatform::cases())->mapWithKeys(
                    fn (SyndicationPlatform $p) => [$p->value => $p->label()]
                ))
                ->required()
                ->disabledOn('edit')
                ->unique(
                    table: 'site_syndication_channels',
                    column: 'platform',
                    modifyRuleUsing: fn (Unique $rule) => $rule->where(
                        'site_id',
                        $this->getOwnerRecord()->getKey()
                    ),
                ),
            TextInput::make('label')
                ->label('عنوان نمایشی')
                ->maxLength(120),
            Toggle::make('is_enabled')
                ->label('فعال')
                ->helperText('فقط مدیر کل سامانه پیام‌رسان هر استان را تعریف می‌کند. خبرنگاران در فرم خبر انتخاب می‌کنند به کدام‌یک ارسال شود.')
                ->default(false),
            TextInput::make('bot_token')
                ->label('توکن ربات')
                ->password()
                ->revealable()
                ->maxLength(500),
            TextInput::make('chat_id')
                ->label('شناسه گفت‌وگو / کانال')
                ->helperText('برای تلگرام و بله معمولاً عددی منفی برای کانال است.')
                ->maxLength(120),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('platform')
                    ->label('پلتفرم')
                    ->formatStateUsing(fn ($state) => $state instanceof SyndicationPlatform ? $state->label() : (string) $state)
                    ->badge(),
                TextColumn::make('label')->label('عنوان')->placeholder('—'),
                IconColumn::make('is_enabled')->label('فعال')->boolean(),
                TextColumn::make('chat_id')->label('کانال')->placeholder('—'),
                TextColumn::make('updated_at')->label('آخرین تغییر')->formatStateUsing(JalaliColumn::formatter()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['site_id'] = $this->getOwnerRecord()->getKey();

                        return $data;
                    })
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}