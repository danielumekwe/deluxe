<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

class Demo
{
    /** Changes demo visitors cannot make (route names, any method except GET/HEAD). */
    public const LOCKED_ROUTES = [
        'profile.*',
        'admin.settings.*',
        'admin.license.*',
        'admin.users.*',
        'admin.tracking-statuses.*',
        'admin.branches.destroy',
        'admin.merchants.destroy',
        'admin.comm.mail.*', 'admin.comm.sms.*', 'admin.comm.whatsapp.*',
        'admin.comm.templates.update', 'admin.comm.templates.toggle', 'admin.comm.templates.restore',
        'admin.comm.chat.settings.*', 'admin.comm.logs.*',
        'team.update', 'team.destroy',
    ];

    public const ACCOUNTS = [
        'admin@delix.test' => 'Administrator',
        'manager@delix.test' => 'Branch manager',
        'staff@delix.test' => 'Branch staff',
        'merchant@delix.test' => 'Merchant',
        'merchantstaff@delix.test' => 'Merchant staff',
        'rider@delix.test' => 'Rider',
    ];

    public static function enabled(): bool
    {
        return (bool) config('demo.enabled');
    }

    /** The site owner: an admin created by you (not a seeded demo account). Never restricted, kept on reset. */
    public static function isOwner(?User $user): bool
    {
        return $user !== null
            && $user->role === Role::Admin
            && ! str_ends_with(strtolower($user->email), config('demo.account_domain'));
    }

    public static function restricts(?User $user): bool
    {
        return static::enabled() && $user !== null && ! static::isOwner($user);
    }
}
