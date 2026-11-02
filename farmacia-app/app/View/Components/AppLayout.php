<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        $user = request()->user();

        return view('layouts.app', [
            'currentUserName' => $user->name,
            'currentRoleLabel' => $user->role->label(),
            'navigationModules' => $user->role->navigation(),
        ]);
    }
}
