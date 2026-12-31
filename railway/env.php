<?php
// Writes Castopod's .env from the service variables. Upstream's start script does the same, but
// prints the finished file with every password into the logs, and leaves some values unquoted.
$v = fn (string $name, string $default = ''): string => ($x = getenv($name)) === false || $x === '' ? $default : $x;
$env = [
    'app.baseURL'                => $v('CP_BASEURL') . '/',
    'media.baseURL'              => rtrim($v('CP_MEDIA_BASEURL', $v('CP_BASEURL')), '/') . '/',
    'admin.gateway'              => $v('CP_ADMIN_GATEWAY', 'cp-admin'),
    'auth.gateway'               => $v('CP_AUTH_GATEWAY', 'cp-auth'),
    'analytics.salt'             => $v('CP_ANALYTICS_SALT'),
    'database.default.hostname'  => $v('CP_DATABASE_HOSTNAME'),
    'database.default.port'      => $v('CP_DATABASE_PORT', '3306'),
    'database.default.database'  => $v('CP_DATABASE_NAME'),
    'database.default.username'  => $v('CP_DATABASE_USERNAME'),
    'database.default.password'  => $v('CP_DATABASE_PASSWORD'),
    'database.default.DBPrefix'  => $v('CP_DATABASE_PREFIX', 'cp_'),
    'cache.handler'              => $v('CP_REDIS_HOST') !== '' ? 'redis' : 'file',
];
if ($v('CP_DISABLE_HTTPS') === '1') {
    $env['app.forceGlobalSecureRequests'] = 'false';
} else {
    $env['cookie.secure'] = 'true';
}
if ($v('CP_REDIS_HOST') !== '') {
    $env += [
        'cache.redis.host'     => $v('CP_REDIS_HOST'),
        'cache.redis.password' => $v('CP_REDIS_PASSWORD'),
        'cache.redis.port'     => $v('CP_REDIS_PORT', '6379'),
        'cache.redis.database' => $v('CP_REDIS_DATABASE', '0'),
        // Without a limit an unreachable Redis would hold every page for a minute.
        'cache.redis.timeout'  => '2',
    ];
}
if ($v('CP_ENABLE_2FA') === 'true') {
    $env['auth.enable2FA'] = 'true';
}
if ($v('CP_MEDIA_FILE_MANAGER') === 's3') {
    $env['media.fileManager'] = 's3';
    foreach (['endpoint' => 'ENDPOINT', 'key' => 'KEY', 'secret' => 'SECRET', 'region' => 'REGION', 'bucket' => 'BUCKET',
        'protocol' => 'PROTOCOL', 'pathStyleEndpoint' => 'PATH_STYLE_ENDPOINT', 'keyPrefix' => 'KEY_PREFIX'] as $key => $name) {
        if ($v("CP_MEDIA_S3_{$name}") !== '') {
            $env["media.s3.{$key}"] = $v("CP_MEDIA_S3_{$name}");
        }
    }
}
if ($v('CP_EMAIL_SMTP_HOST') !== '') {
    $env += [
        'email.protocol'   => 'smtp',
        'email.SMTPHost'   => $v('CP_EMAIL_SMTP_HOST'),
        'email.SMTPUser'   => $v('CP_EMAIL_SMTP_USERNAME'),
        'email.SMTPPass'   => $v('CP_EMAIL_SMTP_PASSWORD'),
        'email.SMTPPort'   => $v('CP_EMAIL_SMTP_PORT', '587'),
        'email.SMTPCrypto' => $v('CP_EMAIL_SMTP_CRYPTO', 'tls'),
        'email.fromEmail'  => $v('CP_EMAIL_FROM'),
    ];
}
$out = '';
foreach ($env as $key => $value) {
    if (preg_match('/[\r\n]|\$\{/', $value)) {
        fwrite(STDERR, "the value for {$key} holds a line break or \${, which Castopod's settings file can't store\n");
        exit(1);
    }
    $out .= $key . '="' . addcslashes($value, '"\\') . "\"\n";
}
umask(0277);
@unlink($argv[1]);
exit(file_put_contents($argv[1], $out) === false ? 1 : 0);
