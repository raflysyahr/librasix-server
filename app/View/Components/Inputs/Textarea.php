<?php

namespace App\View\Components\Inputs;

use Illuminate\View\Component;

class Textarea extends Component
{
    public function __construct(
        public string $name,
        public string $label = '',
        public bool $required = false,
        public int $rows = 4,
        public $value = null,
        public string $placeholder = ''
    ) {}

    public function render()
    {
        return view('components.inputs.textarea');
    }
}