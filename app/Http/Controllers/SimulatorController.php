<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SimulatorController extends Controller
{
    public function show(): View
    {
        return view('simulator.show');
    }
}
