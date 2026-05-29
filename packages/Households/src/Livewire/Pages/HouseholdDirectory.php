<?php

namespace Packages\Households\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Households\Contracts\HouseholdsServiceContract;

#[Title('Households')]
class HouseholdDirectory extends Component
{
    public function render()
    {
        $result = app(HouseholdsServiceContract::class)->list();

        return view('households::livewire.pages.household-directory', [
            'households' => $result->data,
        ]);
    }
}
