<?php

use App\Models\Stream;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('stream.{streamId}', function ($user, $streamId) {
    $stream = Stream::find($streamId);

    if (! $stream) {
        return false;
    }

    // Public streams are accessible to everyone
    if ($stream->is_public) {
        return true;
    }

    // Private streams require authentication
    return $user && $user->id === $stream->tenant_id;
});
