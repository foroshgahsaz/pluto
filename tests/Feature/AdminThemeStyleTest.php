<?php

namespace Tests\Feature;

use App\Providers\Filament\AdminPanelProvider;
use Filament\Facades\Filament;
use Filament\Support\Enums\Width;
use Tests\TestCase;

class AdminThemeStyleTest extends TestCase
{
    public function test_admin_panel_uses_full_content_width(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertSame(Width::Full, $panel->getMaxContentWidth());
    }

    public function test_pluto_admin_theme_stylesheet_exists(): void
    {
        $path = public_path('css/pluto-dashboard.css');

        $this->assertFileExists($path);

        $css = (string) file_get_contents($path);

        $this->assertStringContainsString('--pluto-page-gutter: 40px', $css);
        $this->assertStringContainsString('.fi-panel-admin .fi-main', $css);
        $this->assertStringContainsString('.fi-panel-admin .fi-section', $css);
        $this->assertStringContainsString('.fi-panel-admin .fi-ta-ctn', $css);
        $this->assertStringContainsString("font-family: 'Abar Mid FaNum'", $css);
        $this->assertStringContainsString('/fonts/AbarMidFaNum-Regular.ttf', $css);
        $this->assertFileExists(public_path('fonts/AbarMidFaNum-Regular.ttf'));
        $this->assertStringContainsString('overflow: visible !important', $css);
        $this->assertStringContainsString('z-index: 80 !important', $css);
    }

    public function test_admin_panel_provider_is_registered(): void
    {
        $this->assertTrue(class_exists(AdminPanelProvider::class));
    }
}
