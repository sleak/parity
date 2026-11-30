<?php

use App\View\Components\ProbeButton\ProbeButton;
use App\View\Components\Ui\ProbeChip\ProbeChip;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->componentsPath = app_path('View/Components');
});

afterEach(function () {
    foreach (['ProbeButton', 'ProbeButton.php', 'Ui', 'Forms', 'Probe'] as $entry) {
        $path = $this->componentsPath.'/'.$entry;

        if (File::isDirectory($path)) {
            File::deleteDirectory($path);
        } elseif (File::exists($path)) {
            File::delete($path);
        }
    }
});

it('scaffolds a component in its own folder with a valid match chain', function () {
    $this->artisan('parity:make', ['name' => 'ProbeButton'])
        ->assertSuccessful();

    $path = $this->componentsPath.'/ProbeButton/ProbeButton.php';

    expect($path)->toBeFile()
        ->and(File::get($path))->toContain('namespace App\\View\\Components\\ProbeButton;')
        ->and(File::get($path))->toContain("->case('sm')->classes('text-sm')->end()");

    require_once $path;

    $schema = ProbeButton::compose();

    expect($schema['name'])->toBe('probe-button')
        ->and($schema)->toHaveKey('matches')
        ->and($schema['matches'])->not->toBeEmpty();
});

it('reads the category from the name or from --ui', function () {
    $this->artisan('parity:make', ['name' => 'Forms/ProbeToggle'])->assertSuccessful();
    $this->artisan('parity:make', ['name' => 'ProbeChip', '--ui' => true])->assertSuccessful();

    $toggle = $this->componentsPath.'/Forms/ProbeToggle/ProbeToggle.php';
    $chip = $this->componentsPath.'/Ui/ProbeChip/ProbeChip.php';

    expect(File::get($toggle))->toContain('namespace App\\View\\Components\\Forms\\ProbeToggle;')
        ->and(File::get($chip))->toContain('namespace App\\View\\Components\\Ui\\ProbeChip;');

    require_once $chip;

    expect(ProbeChip::compose()['name'])->toBe('probe-chip');
});

it('creates a sibling view with --view', function () {
    $this->artisan('parity:make', ['name' => 'ProbeBadge', '--category' => 'Ui', '--view' => true])
        ->assertSuccessful();

    $view = $this->componentsPath.'/Ui/ProbeBadge/probe-badge.blade.php';

    expect($view)->toBeFile()
        ->and(File::get($view))->toContain('$attributes->merge($attr)');
});

it('keeps the flat layout with --flat', function () {
    $this->artisan('parity:make', ['name' => 'Probe/ProbeFlat', '--flat' => true])
        ->assertSuccessful();

    $path = $this->componentsPath.'/Probe/ProbeFlat.php';

    expect($path)->toBeFile()
        ->and(File::get($path))->toContain('namespace App\\View\\Components\\Probe;');
});

it('refuses to overwrite an existing component', function () {
    $this->artisan('parity:make', ['name' => 'Ui/ProbeTwice'])->assertSuccessful();
    $this->artisan('parity:make', ['name' => 'Ui/ProbeTwice'])->assertFailed();
});

it('follows the configured components path and namespace', function () {
    $custom = $this->componentsPath.'/Probe/Custom';

    config([
        'parity.components.path' => $custom,
        'parity.components.namespace' => 'Acme\\Ui',
    ]);

    $this->artisan('parity:make', ['name' => 'Ui/ProbeCustom'])->assertSuccessful();

    expect(File::get($custom.'/Ui/ProbeCustom/ProbeCustom.php'))
        ->toContain('namespace Acme\\Ui\\Ui\\ProbeCustom;');
});
