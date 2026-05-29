<?php

namespace Packages\Properties\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Properties\Contracts\PropertiesServiceContract;

#[Title('Properties')]
class PropertyDirectory extends Component
{
    public function render()
    {
        $result = app(PropertiesServiceContract::class)->list();

        return view('properties::livewire.pages.property-directory', [
            'properties' => $result->data,
        ]);
    }
}
