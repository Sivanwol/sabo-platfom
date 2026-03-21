<?php

namespace Tests\Unit\Filament\Auth;

use App\Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Alignment;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    #[Test]
    public function login_page_uses_expected_shell_configuration(): void
    {
        $page = new TestableLoginPage;

        $this->assertSame(Alignment::Center, Login::$formActionsAlignment);
        $this->assertFalse($page->hasLogo());
        $this->assertSame('filament.auth.pages.login', $page->viewName());
        $this->assertSame('sabo-auth-body', $page->bodyAttributes()['class']);
        $this->assertSame(__('backoffice.auth.login.meta_title'), (string) $page->getTitle());
    }

    #[Test]
    public function login_page_uses_hebrew_form_labels_and_placeholders(): void
    {
        $page = new TestableLoginPage;
        $email = $page->emailField();

        $this->assertInstanceOf(TextInput::class, $email);
        $this->assertSame(__('backoffice.auth.login.fields.email_label'), $email->getLabel());
        $this->assertSame(__('backoffice.auth.login.fields.email_placeholder'), $email->getPlaceholder());
    }
}

class TestableLoginPage extends Login
{
    public function bodyAttributes(): array
    {
        return $this->extraBodyAttributes;
    }

    public function emailField(): TextInput
    {
        return $this->getEmailFormComponent();
    }

    public function viewName(): string
    {
        return $this->view;
    }
}
