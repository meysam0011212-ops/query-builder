<?php

use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});



Broadcast::channel('user.{id}', function (User $user, int $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('reports.{reportId}', function (User $user, int $reportId) {
    return $user->id === Report::query()->find($reportId)?->user_id;
});
