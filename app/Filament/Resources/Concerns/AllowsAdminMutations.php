<?php

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;

trait AllowsAdminMutations
{
    public static function canCreate(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canForceDeleteAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canReorder(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canReplicate(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canRestore(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canRestoreAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }
}
