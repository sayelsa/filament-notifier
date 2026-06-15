<?php

namespace Usamamuneerchaudhary\Notifier\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Usamamuneerchaudhary\Notifier\Models\NotificationChannel;

class NotificationChannelPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:NotificationChannel');
    }

    public function view(AuthUser $authUser, NotificationChannel $notificationChannel): bool
    {
        return $authUser->can('View:NotificationChannel');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:NotificationChannel');
    }

    public function update(AuthUser $authUser, NotificationChannel $notificationChannel): bool
    {
        return $authUser->can('Update:NotificationChannel');
    }

    public function delete(AuthUser $authUser, NotificationChannel $notificationChannel): bool
    {
        return $authUser->can('Delete:NotificationChannel');
    }

    public function restore(AuthUser $authUser, NotificationChannel $notificationChannel): bool
    {
        return $authUser->can('Restore:NotificationChannel');
    }

    public function forceDelete(AuthUser $authUser, NotificationChannel $notificationChannel): bool
    {
        return $authUser->can('ForceDelete:NotificationChannel');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:NotificationChannel');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:NotificationChannel');
    }

    public function replicate(AuthUser $authUser, NotificationChannel $notificationChannel): bool
    {
        return $authUser->can('Replicate:NotificationChannel');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:NotificationChannel');
    }
}
