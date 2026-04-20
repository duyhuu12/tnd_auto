<?php

function smtp_config(): array
{
    $provider = 'gmail';
    $host = 'smtp.gmail.com';
    $port = 465;
    $username = 'dinhhuuduy46@gmail.com';
    $password = 'hsos elrb qthw akdi';
    $fromEmail = 'dinhhuuduy46@gmail.com';
    $fromName = 'TND AUTO';
    $secure = 'ssl';

    return [
        'enabled' => $username !== '' && $password !== '' && $fromEmail !== '',
        'provider' => $provider,
        'host' => $host,
        'port' => $port,
        'username' => $username,
        'password' => $password,
        'from_email' => $fromEmail,
        'from_name' => $fromName,
        'secure' => $secure,
    ];
}
