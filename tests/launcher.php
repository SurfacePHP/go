<?php

declare(strict_types=1);

use Surface\App;

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$folder = sys_get_temp_dir().'/surface-go-'.bin2hex(random_bytes(8));
mkdir($folder, 0700);
putenv("SURFACE_DATA_DIR=$folder");
$file = "$folder/preferences.json";
try {
    file_put_contents($file, json_encode(['theme' => 'dark', 'recent' => [
        'http://127.0.0.1:8765/', '127.0.0.1:8765', 'http://localhost:4321',
        'http://localhost:1234?token=secret', 'https://example.org:80', [], 5,
    ]]));
    require dirname(__DIR__).'/app.php';
    $secret = str_repeat('a', 43);
    $uri = 'surfacego://connect?'.http_build_query(['server' => Servers::USB, 'token' => $secret]);
    check(Servers::pairing($uri) === [Servers::USB, $secret], 'QR pairing');
    foreach ([$uri.'a', 'https://example.org', str_replace('127.0.0.1', '8.8.8.8', $uri)] as $bad) {
        try {
            Servers::pairing($bad);
            throw new RuntimeException('Invalid QR accepted');
        } catch (InvalidArgumentException) {}
    }
    check(count(Servers::history(array_map(fn ($i) => "localhost:$i", range(1, 9)))) === 5, 'History bound');
    check($recent->get() === [Servers::USB, 'http://localhost:4321'], 'History migration');
    $home = json_decode(App::snapshot(), true, flags: JSON_THROW_ON_ERROR);
    check($home['colorScheme'] === 'dark', 'Theme migration');
    check(empty($home['watchScreen']), 'Launcher consumed preview screen subscription');
    $click = static fn ($id) => App::dispatch($id, 'click');
    $click('recent-0-pin');
    $click('pinned-0');
    check($manual->get() && $address->get() === Servers::USB, 'Pinned address');
    App::dispatch('token', 'change', $secret);
    $click('nav-tools');
    check($token->get() === '', 'Token retained after navigation');
    $click('usb-connect');
    check($address->get() === Servers::USB, 'USB preset');
    App::dispatch('token', 'change', 'invalid');
    check(str_contains($click('connect'), '43 letters'), 'Token validation');
    $click('nav-settings');
    $click('clear-history');
    $click('cancel-clear');
    check(count($recent->get()) === 1, 'Premature history deletion');
    $click('clear-history');
    $click('clear-history');
    $saved = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    check($saved === ['theme' => 'dark', 'recent' => [], 'pinned' => [Servers::USB]], 'Stored preferences');
    $click('nav-home');
    $click('pinned-0-pin');
    check($recent->get() === [Servers::USB] && !$pinned->get(), 'Unpin');
    echo "Launcher checks passed\n";
} finally {
    if (is_file($file)) {
        unlink($file);
    }
    rmdir($folder);
}
