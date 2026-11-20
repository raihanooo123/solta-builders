<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->hidden(fn (User $record): bool => $record->is(auth()->user()) || self::isLastOwner($record)),
        ];
    }

    /**
     * Role and admin flag are not mass assignable: set them explicitly. You
     * can't demote yourself, and there must always be an owner.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $demoted = ($data['role'] ?? null) instanceof UserRole ? $data['role'] !== UserRole::Owner : ($data['role'] ?? 'owner') !== UserRole::Owner->value;

        if ($record->isOwner() && $demoted && ($record->is(auth()->user()) || self::isLastOwner($record))) {
            throw ValidationException::withMessages(['data.role' => 'There must always be an owner, and you can’t remove your own owner role.']);
        }

        $record->forceFill($data)->save();

        return $record;
    }

    private static function isLastOwner(User $user): bool
    {
        return $user->isOwner() && User::query()->where('role', UserRole::Owner)->count() === 1;
    }
}
