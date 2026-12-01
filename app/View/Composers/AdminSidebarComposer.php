<?php

namespace App\View\Composers;

use App\Enums\ServiceRequestStatus;
use App\Models\ProfessionalApplication;
use App\Models\ServiceRequest;
use App\Support\Company;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

/**
 * Contadores discretos de pendências exibidos no menu lateral do administrador.
 */
class AdminSidebarComposer
{
    public function compose(View $view): void
    {
        $view->with('sidebarBadges', $this->counts());
    }

    private function counts(): array
    {
        $request = request();
        if ($request->attributes->has('admin_sidebar_badges')) {
            return $request->attributes->get('admin_sidebar_badges');
        }

        $badges = ['requests' => 0, 'applications' => 0];

        if (Company::id()) {
            try {
                $badges = [
                    'requests' => ServiceRequest::where('status', ServiceRequestStatus::Pending)->count(),
                    'applications' => ProfessionalApplication::pending()->count(),
                ];
            } catch (QueryException) {
                // Banco indisponível ou sem migrations
            }
        }

        $request->attributes->set('admin_sidebar_badges', $badges);

        return $badges;
    }
}
