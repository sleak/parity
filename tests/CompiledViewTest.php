<?php

use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use Sleak\Parity\Component;
use Sleak\Parity\Tests\Fixtures\Components\ShellSlotTestComponent;
use Sleak\Parity\Tests\Fixtures\Components\ShellStructureTestComponent;
use Sleak\Parity\View\Component as ParityComponent;

function renderResolvedComponent(ParityComponent $component, string $slot, ?ComponentAttributeBag $attributes = null): string
{
    $data = $component->data();
    $data['attributes'] = $attributes ?? new ComponentAttributeBag;
    $data['slot'] = new HtmlString($slot);
    $data['__laravel_slots'] = ['__default' => $data['slot']];

    $resolved = $component->resolveView();
    $view = $resolved instanceof Closure ? $resolved($data) : $resolved;

    if ($view instanceof View) {
        return $view->with($data)->render();
    }

    return (string) $view;
}

function compiledBladeFiles(string $directory): array
{
    $files = glob($directory.'/*.blade.php');

    return $files === false ? [] : $files;
}

it('does not compile a new blade file for each unique render', function () {
    $directory = sys_get_temp_dir().'/parity-compiled-'.bin2hex(random_bytes(4));
    mkdir($directory);
    config(['view.compiled' => $directory]);

    $first = renderResolvedComponent(new ShellSlotTestComponent, 'slot-0');

    expect(compiledBladeFiles($directory))->toBeEmpty();

    $last = $first;

    foreach (range(1, 49) as $index) {
        $last = renderResolvedComponent(new ShellSlotTestComponent, 'slot-'.$index);
    }

    expect(compiledBladeFiles($directory))->toBeEmpty()
        ->and($first)->toContain('slot-0')
        ->and($first)->not->toContain('slot-49')
        ->and($last)->toContain('slot-49')
        ->and($last)->not->toContain('slot-0');

    $structured = renderResolvedComponent(new ShellStructureTestComponent, 'structured-slot');

    expect(compiledBladeFiles($directory))->toBeEmpty()
        ->and($structured)->toContain('structured-slot');
});

it('leaves blade syntax in the slot as text', function (ParityComponent $component) {
    $literal = "{{ \$secret }} @php echo 1; @endphp {!! 'x' !!}";

    $html = renderResolvedComponent($component, $literal);

    expect($html)->toContain($literal)
        ->and($html)->not->toContain('>1<');
})->with([
    'slot shell' => new ShellSlotTestComponent,
    'structure shell' => new ShellStructureTestComponent,
]);

it('keeps the schema tag when the element property is null', function () {
    $component = new class extends ParityComponent
    {
        public $element = null;

        public static function compose(): array
        {
            return Component::make('null-element', tag: 'article')
                ->classes('null-element')
                ->toSchema();
        }
    };

    $html = renderResolvedComponent(
        $component,
        'Body',
        new ComponentAttributeBag(['id' => 'from-caller']),
    );

    expect($html)->toContain('<article')
        ->and($html)->toContain('null-element')
        ->and($html)->toContain('id="from-caller"')
        ->and($html)->toContain('Body');
});
