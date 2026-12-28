<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('creator.{creatorId}', function ($user, $creatorId) {
    return $user->creator !== null && (int) $user->creator->id === (int) $creatorId;
});
