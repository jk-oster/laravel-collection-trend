<?php

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

it('does not advertise a facade alias without a resolvable class', function () {
    $composer = json_decode(
        (string) file_get_contents(__DIR__.'/../composer.json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    expect($composer['extra']['laravel'] ?? [])->not->toHaveKey('aliases');
});
