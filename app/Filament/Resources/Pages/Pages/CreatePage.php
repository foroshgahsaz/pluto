<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\PageStatus;
use App\Filament\Concerns\GuardsAuthorizedSiteId;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Schemas\PageBlocks;
use App\Support\Security\PageBlocksSanitizer;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

class CreatePage extends CreateRecord
{
    use GuardsAuthorizedSiteId;

    protected static string $resource = PageResource::class;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-page-builder-page',
    ];

    public function getTitle(): string|Htmlable
    {
        return request()->boolean('home') ? 'ساخت صفحه اصلی' : parent::getTitle();
    }

    protected function afterFill(): void
    {
        if (! request()->boolean('home')) {
            return;
        }

        $state = $this->form->getRawState() ?? [];

        $this->form->fill([
            ...$state,
            'is_home' => true,
            'title' => filled($state['title'] ?? null) ? $state['title'] : 'صفحه اصلی',
            'slug' => filled($state['slug'] ?? null) ? $state['slug'] : 'home',
            'status' => PageStatus::Published->value,
            'blocks' => filled($state['blocks'] ?? null) ? $state['blocks'] : PageBlocks::starterHomeBlocks(),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->guardSiteId($data, 'pages.manage', sanitizeBody: true);
        $data['blocks'] = app(PageBlocksSanitizer::class)->clean($data['blocks'] ?? null);

        return $data;
    }
}
