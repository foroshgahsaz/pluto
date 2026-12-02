<?php

namespace Tests\Feature;

use Tests\TestCase;

class LivewireAssetsPublishedTest extends TestCase
{
    public function test_livewire_frontend_assets_are_present_for_paas_static_serving(): void
    {
        $this->assertFileExists(public_path('vendor/livewire/manifest.json'));
        $this->assertFileExists(public_path('vendor/livewire/livewire.min.js'));

        $manifest = json_decode((string) file_get_contents(public_path('vendor/livewire/manifest.json')), true);

        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('/livewire.js', $manifest);
    }
}
