<?php

declare(strict_types=1);

require_once getenv('SURFACE_AUTOLOAD') ?: dirname(__DIR__, 2).'/autoload.php';
require_once __DIR__.'/vendor/autoload.php';

use Surface\{App, Button, Column, Input, Nsh, Row, Signal, Storage, Text};
use Surface\QrScanner\QrScanner;

$versionFile = __DIR__.'/vendor/surface-version.txt';
define('SURFACE_GO_VERSION', is_file($versionFile) ? trim(file_get_contents($versionFile)) : 'dev');
$storage = new Storage('surface-go');
$preferences = [];
try {
    $preferences = $storage->exists('preferences.json') ? $storage->readJson('preferences.json') : [];
} catch (Throwable) {}
$theme = new Signal(in_array($preferences['theme'] ?? '', ['system', 'light', 'dark'], true) ? $preferences['theme'] : 'system', key: false);
$history = is_array($preferences['recent'] ?? null) ? $preferences['recent'] : [];
$recent = new Signal(array_slice(array_values(array_filter($history, 'is_string')), 0, 5), key: false);
$page = new Signal('home', key: false);
$manual = new Signal(false, key: false);
$address = new Signal('http://127.0.0.1:8765', key: false);
$token = new Signal('', key: false);
$status = new Signal('', key: false);
$scanning = new Signal(false, key: false);
$save = static function () use ($storage, $theme, $recent, $status): void {
    try {
        $storage->writeJson('preferences.json', ['theme' => $theme->get(), 'recent' => $recent->get()]);
    } catch (Throwable $error) {
        $status->set($error->getMessage());
    }
};
App::colorScheme($theme->get() === 'system' ? null : $theme->get());

$connect = static function () use ($address, $token, $recent, $status, $save, $page, $manual): void {
    try {
        $server = trim($address->get());
        App::connectPreview($server, trim($token->get()), showHome: true);
        $recent->set(array_slice(array_values(array_unique([$server, ...$recent->get()])), 0, 5));
        $token->set('');
        $manual->set(false);
        $page->set('home');
        $status->set('');
        $save();
    } catch (Throwable $error) {
        $status->set($error->getMessage());
    }
};
$scan = static function () use ($address, $token, $status, $scanning, $connect): void {
    $scanning->set(true);
    $status->set('');
    try {
        QrScanner::scan()->then(
            static function (?string $code) use ($address, $token, $status, $scanning, $connect): void {
                $scanning->set(false);
                if ($code === null) {
                    return;
                }
                try {
                    $parts = parse_url($code);
                    if (($parts['scheme'] ?? '') !== 'surfacego' || ($parts['host'] ?? '') !== 'connect') {
                        throw new InvalidArgumentException('This is not a Surface Go pairing QR code.');
                    }
                    parse_str($parts['query'] ?? '', $fields);
                    if (!is_string($fields['server'] ?? null) || !is_string($fields['token'] ?? null)) {
                        throw new InvalidArgumentException('Invalid Surface Go pairing QR code.');
                    }
                    $address->set($fields['server']);
                    $token->set($fields['token']);
                    $connect();
                } catch (Throwable $error) {
                    $status->set($error->getMessage());
                }
            },
            static function (Throwable $error) use ($status, $scanning): void {
                $scanning->set(false);
                $status->set($error->getMessage());
            },
        );
    } catch (Throwable $error) {
        $scanning->set(false);
        $status->set($error->getMessage());
    }
};

$buttonStyle = 'h-12 w-full rounded-xl items-center justify-center font-medium';
$cardStyle = 'w-full rounded-2xl border border-border bg-card p-4 gap-3';
$fieldStyle = 'h-12 w-full rounded-xl px-3 border border-input bg-background';

App::run(static function () use ($page, $manual, $address, $token, $recent, $theme, $status, $scanning, $connect, $scan, $save, $buttonStyle, $cardStyle, $fieldStyle): Column {
    $home = $page->get() === 'home';
    $sections = [];
    if ($home && $manual->get()) {
        $sections[] = new Text('manual-title', 'Connect manually', class: 'text-3xl font-semibold');
        $sections[] = new Column('manual-card', [
            new Text('address-label', 'Server address', class: 'text-sm font-medium'),
            new Input('address', $address->get(), $address->set(...), placeholder: 'http://192.168.1.10:8765', class: $fieldStyle),
            new Text('token-label', 'Pairing token', class: 'text-sm font-medium'),
            new Input('token', $token->get(), $token->set(...), placeholder: 'Enter token', class: $fieldStyle, masked: true),
            new Button('connect', 'Connect', $connect, class: "$buttonStyle bg-primary text-primary-foreground"),
            new Button('manual-back', 'Back to Home', static fn () => $manual->set(false), class: "$buttonStyle bg-secondary text-secondary-foreground"),
        ], class: $cardStyle);
    } elseif ($home) {
        $sections[] = new Column('welcome', [
            new Text('welcome-eyebrow', 'DEVELOPMENT CLIENT', class: 'text-xs font-semibold text-muted-foreground'),
            new Text('welcome-title', 'Your next app starts here.', class: 'text-3xl font-semibold text-foreground'),
            new Text('welcome-description', 'Preview native PHP apps on your device with instant updates.', class: 'text-sm text-muted-foreground'),
        ], class: 'gap-3 py-3');
        $sections[] = new Column('connect-card', [
            new Text('connect-title', 'Connect to a project', class: 'text-xl font-semibold'),
            new Text('connect-description', 'Start a development server on your computer.', class: 'text-sm text-muted-foreground'),
            new Column('command-card', [
                new Text('command-prefix', 'TERMINAL', class: 'text-xs text-muted-foreground'),
                new Text('command', '$ surface go .', class: 'font-mono text-base font-semibold'),
            ], class: 'bg-muted rounded-xl p-3 gap-1'),
            new Button('scan', $scanning->get() ? 'Opening camera...' : 'Scan QR code', $scan,
                disabled: $scanning->get(), class: "$buttonStyle bg-primary text-primary-foreground"),
            new Button('manual-toggle', 'Enter server manually',
                static fn () => $manual->set(true), class: "$buttonStyle bg-secondary text-secondary-foreground"),
        ], class: $cardStyle);
        $history = [];
        foreach ($recent->get() as $index => $server) {
            $history[] = new Button("recent-$index", $server, static function () use ($address, $token, $manual, $server): void {
                $address->set($server);
                $token->set('');
                $manual->set(true);
            }, class: "$buttonStyle bg-secondary text-secondary-foreground");
        }
        $sections[] = new Column('recent-card', [
            new Text('recent-title', 'Recently opened', class: 'text-lg font-semibold'),
            ...($history ?: [new Text('recent-empty', 'Projects you connect to will appear here.', class: 'text-sm text-muted-foreground')]),
        ], class: $cardStyle);
        $sections[] = new Text('network-hint', 'Connect your device and computer to the same Wi-Fi network.', class: 'text-xs text-muted-foreground');
    } else {
        $choices = [];
        foreach (['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'] as $value => $label) {
            $choices[] = new Button("theme-$value", $label, static function () use ($theme, $value, $save): void {
                $theme->set($value);
                App::colorScheme($value === 'system' ? null : $value);
                $save();
            }, class: 'flex-1 h-11 rounded-lg items-center justify-center '.($theme->get() === $value ? 'bg-primary text-primary-foreground' : 'bg-secondary text-secondary-foreground'));
        }
        $sections[] = new Text('settings-title', 'Settings', class: 'text-3xl font-semibold');
        $sections[] = new Column('appearance-card', [
            new Text('appearance-title', 'Appearance', class: 'text-lg font-semibold'),
            new Text('appearance-description', 'Choose the theme of the development client.', class: 'text-sm text-muted-foreground'),
            new Row('theme-choices', $choices, class: 'gap-2'),
        ], class: $cardStyle);
        $sections[] = new Column('history-settings', [
            new Text('history-title', 'Project history', class: 'text-lg font-semibold'),
            new Text('history-description', 'Only server addresses are remembered. Pairing tokens are never saved.', class: 'text-sm text-muted-foreground'),
            new Button('clear-history', 'Clear recent projects', static function () use ($recent, $save): void {
                $recent->set([]);
                $save();
            }, disabled: $recent->get() === [], class: "$buttonStyle bg-secondary text-secondary-foreground"),
        ], class: $cardStyle);
        $sections[] = new Column('about-card', [
            new Text('about-title', 'About Surface Go', class: 'text-lg font-semibold'),
            new Text('about-version', 'Version '.SURFACE_GO_VERSION.' • Public preview', class: 'text-sm text-muted-foreground'),
            new Text('about-runtime', 'PHP + native NSH renderer', class: 'text-sm'),
            new Text('about-plugins', 'Native plugin availability depends on your platform.', class: 'text-sm'),
            new Text('about-connection', 'Local connections use HTTP. Pair only with a trusted development server.', class: 'text-xs text-muted-foreground'),
        ], class: $cardStyle);
    }
    if ($status->get() !== '') {
        array_splice($sections, $home && !$manual->get() ? 2 : 1, 0, [
            new Text('status', $status->get(), class: 'text-sm text-destructive'),
        ]);
    }
    return new Column('surface-go', [
        new Row('header', [
            new Column('logo', [new Text('logo-text', 'S', class: 'text-xl font-semibold text-primary-foreground')], class: 'w-10 h-10 rounded-xl bg-primary items-center justify-center'),
            new Column('brand', [
                new Text('title', 'Surface Go', class: 'text-xl font-semibold'),
                new Text('subtitle', 'Native developer tools', class: 'text-xs text-muted-foreground'),
            ], class: 'flex-1 gap-1'),
            new Text('beta', 'BETA', class: 'text-xs font-semibold text-muted-foreground'),
        ], class: 'px-5 py-3 gap-3 items-center border-b border-border'),
        new Nsh('page-scroll', 'Scroll', children: [
            new Column('page-content', $sections, class: 'w-full p-5 gap-4'),
        ], class: 'flex-1 min-h-0 w-full'),
        new Row('navigation', [
            new Button('nav-home', 'Home', static function () use ($page, $manual): void {
                $page->set('home');
                $manual->set(false);
            }, class: 'flex-1 h-12 rounded-xl items-center justify-center '.($home ? 'bg-secondary text-foreground' : 'text-muted-foreground')),
            new Button('nav-settings', 'Settings', static fn () => $page->set('settings'), class: 'flex-1 h-12 rounded-xl items-center justify-center '.(!$home ? 'bg-secondary text-foreground' : 'text-muted-foreground')),
        ], class: 'w-full px-4 pt-3 gap-2 border-t border-border bg-background '.(
            method_exists(App::class, 'screen') ? 'pb-3' : 'pb-[calc(env(safe-area-inset-bottom)+12px)]'
        )),
    ], class: 'flex-1 w-full bg-background text-foreground');
}, 'Surface Go', 480, 800);
