<?php

namespace Packages\Occupancy\Livewire\Pages;

use Livewire\Attributes\Title;
use Livewire\Component;
use Packages\Occupancy\Contracts\OccupancyServiceContract;

#[Title('Occupancy')]
class OccupancyDirectory extends Component
{
    public function render()
    {
        $result = app(OccupancyServiceContract::class)->list();

        return view('occupancy::livewire.pages.occupancy-directory', [
            'occupancies' => $result->data,
        ]);
    }
}
