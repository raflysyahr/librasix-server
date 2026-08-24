<?php

namespace App\View\Components\Inputs;

use Illuminate\View\Component;

class Label extends Component
{
    public function __construct(public string $for, public bool $required = false)
    {
    }

    public function render()
    {
        return view('components.inputs.label');
    }
}