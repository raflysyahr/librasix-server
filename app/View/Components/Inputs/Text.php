<?php

namespace App\View\Components\Inputs;

use Illuminate\View\Component;

class Text extends Component
{
    public function __construct(
        public string $name,
        public string $label = '',
        public string $type = 'text',
        public bool $required = false,
        public bool $disabled = false,
        public $value = null,
        public string $placeholder = ''
    ) {}

    public function render()
    {
        return view('components.inputs.text');
    }
}