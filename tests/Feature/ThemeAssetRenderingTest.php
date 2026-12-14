<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\TestCase;

class ThemeAssetRenderingTest extends TestCase
{
    public function test_login_renders_when_theme_assets_are_missing_from_the_public_path(): void
    {
        $this->app->usePublicPath(sys_get_temp_dir().'/cityimam-missing-assets-'.Str::uuid());

        $this->assertFileDoesNotExist(public_path('css/app-theme.css'));
        $this->assertFileDoesNotExist(public_path('js/app-theme.js'));

        $this->get(route('login.form'))
            ->assertOk()
            ->assertSee(asset('css/app-theme.css'), false)
            ->assertSee(asset('js/app-theme.js'), false)
            ->assertSee(asset('vendor/flatpickr/flatpickr.min.css'), false)
            ->assertSee(asset('vendor/flatpickr/flatpickr.min.js'), false)
            ->assertSee(asset('js/app-dates.js'), false);
    }
}
