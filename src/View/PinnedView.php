<?php

namespace Sleak\Parity\View;

use Illuminate\Contracts\View\View as ViewContract;

/**
 * A view whose prepared data survives the extra with() Laravel applies
 * when a component closure returns a View.
 */
final class PinnedView implements ViewContract
{
    /** @param  array<string, mixed>  $pinned */
    public function __construct(
        private ViewContract $view,
        private array $pinned,
    ) {}

    public function render()
    {
        $this->view->with($this->pinned);

        return $this->view->render();
    }

    /**
     * @param  string|array<string, mixed>  $key
     * @param  mixed  $value
     * @return $this
     */
    public function with($key, $value = null)
    {
        $this->view->with($key, $value);
        $this->view->with($this->pinned);

        return $this;
    }

    public function name()
    {
        return $this->view->name();
    }

    /** @return array<string, mixed> */
    public function getData()
    {
        return array_merge($this->view->getData(), $this->pinned);
    }

    public function __toString(): string
    {
        return $this->render();
    }
}
