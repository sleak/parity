<?php

use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use Sleak\Parity\Config\ConfigCollector;
use Sleak\Parity\Tests\Fixtures\Colocated\SiblingCard\SiblingCard;

beforeEach(function () {
    ConfigCollector::forgetCache();

    config([
        'parity.components.path' => __DIR__.'/Fixtures/Colocated',
        'parity.components.namespace' => 'Sleak\\Parity\\Tests\\Fixtures\\Colocated',
        'parity.components.locations' => [],
    ]);
});

it('maps only StudlyName.php files to classes', function (string $file, ?string $expected) {
    expect(ConfigCollector::classFromFile('/app/Components', 'App\\Components', $file))->toBe($expected);
})->with([
    'flat class' => ['/app/Components/Ui/Button.php', 'App\\Components\\Ui\\Button'],
    'folder class' => ['/app/Components/Ui/Button/Button.php', 'App\\Components\\Ui\\Button\\Button'],
    'blade view' => ['/app/Components/Ui/Button/button.blade.php', null],
    'script' => ['/app/Components/Ui/Button/button.js', null],
    'style' => ['/app/Components/Ui/Button/button.css', null],
    'lowercase php' => ['/app/Components/Ui/Button/render.php', null],
    'kebab folder' => ['/app/Components/ui-kit/Button.php', null],
]);

it('discovers folder components without including their views or scripts', function () {
    $collector = new ConfigCollector;
    $collector->rediscover();

    expect($collector->classFor('sibling-card'))->toBe(SiblingCard::class);
});

it('discovers extra locations from config and at runtime', function () {
    config(['parity.components.locations' => [
        __DIR__.'/Fixtures/Extra' => 'Sleak\\Parity\\Tests\\Fixtures\\Extra',
    ]]);

    $collector = new ConfigCollector;
    $collector->rediscover();

    expect($collector->classFor('sibling-card'))->not->toBeNull()
        ->and($collector->classFor('extra-badge'))->toBe('Sleak\\Parity\\Tests\\Fixtures\\Extra\\ExtraBadge');

    config(['parity.components.locations' => []]);

    $runtime = new ConfigCollector;
    $runtime->addLocation(__DIR__.'/Fixtures/Extra', 'Sleak\\Parity\\Tests\\Fixtures\\Extra');
    $runtime->rediscover();

    expect($runtime->classFor('extra-badge'))->not->toBeNull();
});

it('renders a view that sits next to the component class', function () {
    $render = (new SiblingCard)->render();

    $data = [
        'attributes' => new ComponentAttributeBag,
        'slot' => new HtmlString('Card body'),
    ];

    $html = $render instanceof Closure
        ? (string) $render($data)
        : (string) $render->with($data)->render();

    expect($html)->toContain('data-sibling-view="true"')
        ->and($html)->toContain('Card body')
        ->and($html)->not->toContain('<article');
});
