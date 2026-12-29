<?php

namespace App\Models\Concerns;

use App\Models\Client;
use App\Models\User;

/**
 * A phone or browser belongs to whoever signed in on it last. Without this, a
 * shared phone kept getting the previous person's notifications.
 */
trait OwnsDeviceTokens
{
    protected static function bootOwnsDeviceTokens(): void
    {
        static::saved(function ($account) {
            foreach (['fcm_token_web', 'fcm_token_mobile'] as $column) {
                if (! $account->$column || ! ($account->wasRecentlyCreated || $account->wasChanged($column))) {
                    continue;
                }
                foreach ([User::class, Client::class] as $class) {
                    $class::where($column, $account->$column)
                        ->when($account instanceof $class, fn ($q) => $q->whereKeyNot($account->getKey()))
                        ->update([$column => null]);
                }
            }
        });
    }
}
