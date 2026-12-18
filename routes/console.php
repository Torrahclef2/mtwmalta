<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mtw:admin', function () {
    $name = $this->ask('Administrator name');
    $email = mb_strtolower(trim((string) $this->ask('Email address')));
    $password = $this->secret('Password (at least 12 characters)');
    $validator = Validator::make(compact('name', 'email', 'password'), [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:254|unique:users,email',
        'password' => 'required|string|min:12',
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }
    $user = new User;
    $user->name = $name;
    $user->email = $email;
    $user->password = $password;
    $user->is_admin = true;
    $user->save();
    $this->info('Administrator created. Sign in at /login.');

    return 0;
})->purpose('Create an authorised MTW organiser with a securely entered password');
