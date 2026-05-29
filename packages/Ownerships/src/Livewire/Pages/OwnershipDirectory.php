<?php

namespace Packages\Ownerships\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Ownerships\Contracts\OwnershipsServiceContract;

#[Title('Ownerships')]
class OwnershipDirectory extends Component
{
    public function render()
    {
        $result = app(OwnershipsServiceContract::class)->list();

        return view('ownerships::livewire.pages.ownership-directory', [
            'ownerships' => $result->data,
        ]);
    }
}
