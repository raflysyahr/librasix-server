<?php

namespace App\View\Components\Inputs;

use Illuminate\View\Component;

class Select extends Component
{
    public function __construct(
        public string $name,
        public string $label = '',
        public bool $required = false
    ) {}

    public function render()
    {
        return view('components.inputs.select');
    }
}