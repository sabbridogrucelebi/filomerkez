<?php

namespace App\Http\Controllers;

use App\Services\WorkPanelService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, WorkPanelService $panel): View
    {
        $user = $request->user();

        return view('dashboard', $panel->build($user) + [
            'shortcuts' => $this->shortcuts($user),
        ]);
    }

    private function shortcuts($user): array
    {
        return array_values(array_filter([
            ['fuels.create', 'Yakıt gir', 'fuel-pump', route('fuels.create')],
            ['trips.view', 'Puantaj yap', 'high-speed-train', route('trips.index')],
            ['maintenances.create', 'Bakım gir', 'hammer-and-wrench', route('maintenances.create')],
            ['penalties.create', 'Ceza gir', 'police-car-light', route('traffic-penalties.create')],
            ['expenses.view', 'Gider gir', 'receipt', route('expenses.index', ['yeni' => 1])],
            ['payrolls.view', 'Maaşlar', 'money-with-wings', route('payrolls.index')],
        ], fn ($item) => $user->hasPermission($item[0])));
    }
}
