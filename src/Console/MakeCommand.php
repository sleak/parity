<?php

namespace Sleak\Parity\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeCommand extends Command
{
    protected $signature = 'parity:make
                            {name : The component class name, optionally with a category (Ui/Button)}
                            {--category= : Category folder and namespace segment (Ui, Forms, ...)}
                            {--ui : Shortcut for --category=Ui}
                            {--view : Also create a Blade view next to the class}
                            {--flat : Write Category/Name.php without a component folder}';

    protected $description = 'Create a new Parity component in its own folder';

    public function handle(): int
    {
        [$category, $name] = $this->parseName((string) $this->argument('name'));

        if ($name === '') {
            $this->components->error('Give the component a class name, e.g. parity:make Ui/Button.');

            return self::FAILURE;
        }

        $kebab = Str::kebab($name);
        $flat = (bool) $this->option('flat');

        $segments = array_values(array_filter([$category, $flat ? null : $name]));
        $namespace = implode('\\', array_filter([
            trim((string) (config('parity.components.namespace') ?? 'App\\View\\Components'), '\\'),
            ...$segments,
        ]));
        $directory = implode(DIRECTORY_SEPARATOR, array_filter([
            rtrim((string) (config('parity.components.path') ?? app_path('View/Components')), '/\\'),
            ...array_map(fn (string $segment) => str_replace('\\', DIRECTORY_SEPARATOR, $segment), $segments),
        ]));

        $classPath = $directory.DIRECTORY_SEPARATOR.$name.'.php';
        $viewPath = $directory.DIRECTORY_SEPARATOR.$kebab.'.blade.php';
        $withView = (bool) $this->option('view');

        if ($withView && $flat) {
            $this->components->error('--view needs a component folder. Leave out --flat.');

            return self::FAILURE;
        }

        foreach (array_filter([$classPath, $withView ? $viewPath : null]) as $path) {
            if (File::exists($path)) {
                $this->components->error("File already exists: {$path}");

                return self::FAILURE;
            }
        }

        File::ensureDirectoryExists($directory);
        File::put($classPath, $this->stub($namespace, $kebab, $name));
        $this->components->info("Parity component created: {$classPath}");

        if ($withView) {
            File::put($viewPath, $this->viewStub());
            $this->components->info("View created: {$viewPath}");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: string|null, 1: string}
     */
    protected function parseName(string $input): array
    {
        $parts = array_values(array_filter(
            preg_split('#[/\\\\.]#', trim($input)) ?: [],
            fn (string $part) => $part !== '',
        ));

        $name = Str::studly((string) array_pop($parts));
        $category = $this->option('category') ?: ($this->option('ui') ? 'Ui' : null);

        if ($category === null && $parts !== []) {
            $category = implode('\\', array_map(fn (string $part) => Str::studly($part), $parts));
        }

        return [$category !== null ? Str::studly((string) $category) : null, $name];
    }

    protected function stub(string $namespace, string $kebab, string $name): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use Sleak\\Parity\\Component;
use Sleak\\Parity\\Node;
use Sleak\\Parity\\View\\Component as ParityComponent;

class {$name} extends ParityComponent
{
    public function __construct(
        public string \$size = 'md',
    ) {}

    public static function compose(): array
    {
        return Component::make('{$kebab}')
            ->classes('inline-flex items-center')
            ->match('size')
                ->case('sm')->classes('text-sm')->end()
                ->case('lg')->classes('text-lg')->end()
                ->default()->classes('text-base')->end()
                ->end()
            ->children([
                Node::make('content')->fragment()->slot(),
            ])
            ->toSchema();
    }
}

PHP;
    }

    protected function viewStub(): string
    {
        return <<<'BLADE'
{{-- Replaces the default shell. $attr holds the classes and attributes compose() built. --}}
<div {!! $attributes->merge($attr) !!}>
    {!! $content ?? $slot !!}
</div>

BLADE;
    }
}
