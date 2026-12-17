<?php

use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use Sleak\Parity\Builders\ConditionBuilder;
use Sleak\Parity\Component;
use Sleak\Parity\Config\ConfigCollector;
use Sleak\Parity\Editor\EditorConfigBuilder;
use Sleak\Parity\Exceptions\SchemaException;
use Sleak\Parity\Node;
use Sleak\Parity\Registries\TransformRegistry;
use Sleak\Parity\Render\SchemaRenderer;
use Sleak\Parity\Schema\SchemaValidator;
use Sleak\Parity\View\Component as ParityComponent;

class CtaTestComponent extends ParityComponent
{
    public function __construct(
        public string $element = 'span',
    ) {}

    /** @return array<string, mixed> */
    public static function compose(): array
    {
        return Component::make('cta-test', tag: 'span')
            ->derive('isInteractive', ConditionBuilder::in('element', ['a', 'button']))
            ->derive('mode', 'isInteractive', 'action', 'static')
            ->classes('cta')
            ->classes('cta--interactive')->when('isInteractive')
            ->attr('data-mode')->from('mode')->end()
            ->children([
                Node::make('hint', tag: 'span')
                    ->classes('sr-only')
                    ->text('(opens in new tab)', 'parity-test')
                    ->visible('isInteractive'),
                Node::make('escaped', tag: 'span')->text('<b>bold</b>'),
            ])
            ->toSchema();
    }
}

function renderCta(CtaTestComponent $component): string
{
    $data = $component->data();
    $data['attributes'] = new ComponentAttributeBag;
    $data['slot'] = new HtmlString('');
    $data['__laravel_slots'] = ['__default' => $data['slot']];

    $resolved = $component->resolveView();
    $view = $resolved instanceof Closure ? $resolved($data) : $resolved;

    return $view instanceof View ? $view->with($data)->render() : (string) $view;
}

it('writes text and derived entries into a valid schema', function () {
    $schema = CtaTestComponent::compose();

    expect($schema['children']['hint']['text'])->toBe(['value' => '(opens in new tab)', 'domain' => 'parity-test'])
        ->and($schema['derived'])->toBe([
            [
                'prop' => 'isInteractive',
                'condition' => ['prop' => 'element', 'operator' => 'in', 'value' => ['a', 'button']],
                'then' => true,
                'else' => false,
            ],
            [
                'prop' => 'mode',
                'condition' => ['prop' => 'isInteractive', 'operator' => 'truthy'],
                'then' => 'action',
                'else' => 'static',
            ],
        ])
        ->and((new SchemaValidator)->validate($schema))->toBe([]);
});

it('refuses a node with both text and richText', function () {
    Component::make('both')
        ->children([Node::make('label')->text('Fixed')->richText('label')])
        ->toSchema();
})->throws(SchemaException::class);

it('derives props in order before rendering, replacing a passed value', function () {
    $renderer = new SchemaRenderer(new TransformRegistry);
    $schema = CtaTestComponent::compose();

    $interactive = $renderer->renderComponent($schema, ['element' => 'a', 'isInteractive' => false], 'cta-test');
    $static = $renderer->renderComponent($schema, ['element' => 'span'], 'cta-test');

    expect($interactive['attributes']['class'])->toContain('cta--interactive')
        ->and($interactive['attributes']['data-mode'])->toBe('action')
        ->and($interactive['structure'])->toHaveKey('hint')
        ->and($static['attributes']['class'])->not->toContain('cta--interactive')
        ->and($static['attributes']['data-mode'])->toBe('static')
        ->and($static['structure'])->not->toHaveKey('hint');
});

it('renders static text escaped and translated at render time', function () {
    app('translator')->addLines(['*.(opens in new tab)' => '(öppnas i ny flik)'], 'sv', '*');

    $english = renderCta(new CtaTestComponent(element: 'a'));

    app()->setLocale('sv');
    $swedish = renderCta(new CtaTestComponent(element: 'a'));

    expect($english)->toContain('<span class="sr-only">')
        ->and($english)->toContain('(opens in new tab)')
        ->and($english)->toContain('&lt;b&gt;bold&lt;/b&gt;')
        ->and($english)->not->toContain('<b>bold</b>')
        ->and($swedish)->toContain('(öppnas i ny flik)')
        ->and(renderCta(new CtaTestComponent))->not->toContain('ny flik');
});

it('translates static text in the editor config without touching the stored schema', function () {
    app('translator')->addLines(['*.(opens in new tab)' => '(öppnas i ny flik)'], 'sv', '*');
    app()->setLocale('sv');

    $collector = app(ConfigCollector::class);
    $collector->register('cta-test', CtaTestComponent::compose());

    $config = app(EditorConfigBuilder::class)->build();

    expect($config['cta-test']['children']['hint']['text']['value'])->toBe('(öppnas i ny flik)')
        ->and($collector->get('cta-test')['children']['hint']['text']['value'])->toBe('(opens in new tab)');
});
