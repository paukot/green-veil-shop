<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Models\AdminUser;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use SensitiveParameter;

/**
 * The admin's own profile. The shared demo account sees it read-only: its sign-in details are
 * public, so changing its email, password or two-factor setup would lock other visitors out.
 */
class EditProfile extends BaseEditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->disabled(fn (): bool => $this->isDemoAccount())
            ->components([
                Text::make('The demo account’s profile is read-only, so its sign-in details keep working for every visitor.')
                    ->visible(fn (): bool => $this->isDemoAccount()),
                FileUpload::make('avatar_url')
                    ->label('Avatar Photo')
                    ->avatar()
                    ->image()
                    ->disk('public')
                    ->directory('avatars')
                    ->maxSize(2048),
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                TextEntry::make('role_info')
                    ->label('Assigned Role')
                    ->state(function (): HtmlString {
                        $user = $this->getUser();
                        $roleName = e($user instanceof AdminUser ? ($user->adminRole->name ?? 'No Role') : 'No Role');
                        $perms = e($user instanceof AdminUser ? implode(', ', $user->adminRole->permissions ?? []) : 'none');

                        return new HtmlString("<span class=\"font-semibold text-primary-600 dark:text-primary-400\">{$roleName}</span> <span class=\"text-xs text-gray-500 dark:text-gray-400\">({$perms})</span>");
                    }),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]);
    }

    #[Unexposed]
    public function getMultiFactorAuthenticationContentComponent(): ?Component
    {
        return $this->isDemoAccount() ? null : parent::getMultiFactorAuthenticationContentComponent();
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return $this->isDemoAccount() ? [$this->getCancelFormAction()] : parent::getFormActions();
    }

    /**
     * Refuses the save outright for the demo account, whatever the request sends.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        if ($this->isDemoAccount()) {
            Notification::make()->title('The demo account cannot be changed.')->warning()->send();

            throw new Halt;
        }

        return parent::handleRecordUpdate($record, $data);
    }

    private function isDemoAccount(): bool
    {
        $user = $this->getUser();

        return $user instanceof AdminUser && $user->isDemo();
    }
}
