<?php
namespace App\Filament\Customer\Pages;

use Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

/**
 * v15 customer-panel login: username + password set by the builder for this
 * site (email also accepted). Styled by filament/customer/theme.blade.php.
 */
class CustomerLogin extends Login
{
    public function getHeading(): string
    {
        return 'ورود به پنل مدیریت سایت';
    }

    public function getSubheading(): ?string
    {
        return 'با نام کاربری و رمزی که برای سایت شما تعیین شده وارد شوید.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('username')
                ->label('نام کاربری')
                ->required()
                ->autocomplete('username')
                ->autofocus()
                ->extraInputAttributes(['dir' => 'ltr', 'style' => 'text-align:left']),
            $this->getPasswordFormComponent(),
            $this->getRememberFormComponent(),
        ]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.username' => 'نام کاربری یا رمز عبور درست نیست.',
        ]);
    }
}
