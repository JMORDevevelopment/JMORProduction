<?php

use App\Support\MetaKeywords;

test('it splits stored keywords on commas alone and trims each one', function () {
    expect(MetaKeywords::split('alpha,beta , gamma'))
        ->toBe(['alpha', 'beta', 'gamma']);
});

test('it drops empty keywords', function () {
    expect(MetaKeywords::split('alpha,, ,beta,'))
        ->toBe(['alpha', 'beta']);
});

test('it accepts an already split list', function () {
    expect(MetaKeywords::split(['alpha', ' beta ', '']))
        ->toBe(['alpha', 'beta']);
});

test('it handles a null value', function () {
    expect(MetaKeywords::split(null))->toBe([]);
});

test('it joins to the canonical comma space format', function () {
    expect(MetaKeywords::join('alpha,beta , gamma'))
        ->toBe('alpha, beta, gamma');
});

test('joining a canonical value leaves it byte identical', function (string $value) {
    expect(MetaKeywords::join($value))->toBe($value);
})->with([
    'single keyword' => 'alpha',
    'comma space list' => 'alpha, beta, gamma',
    'empty value' => '',
    'keyword containing spaces' => 'store your data, monopoly',
    'long list' => 'community, technology, sticky, buildingcommunity',
]);
