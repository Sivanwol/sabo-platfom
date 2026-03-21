<?php

namespace Tests\Unit\Unit\Filament\Pages;

use App\Filament\Pages\Dashboard;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    #[Test]
    public function dashboard_page_uses_the_custom_placeholder_view_and_labels(): void
    {
        $page = new TestableDashboardPage;

        $this->assertSame('filament.pages.dashboard', $page->viewName());
        $this->assertSame(__('backoffice.dashboard.title'), $page->getTitle());
        $this->assertSame(__('backoffice.dashboard.navigation'), Dashboard::getNavigationLabel());
    }
}

class TestableDashboardPage extends Dashboard
{
    public function viewName(): string
    {
        return $this->view;
    }
}
