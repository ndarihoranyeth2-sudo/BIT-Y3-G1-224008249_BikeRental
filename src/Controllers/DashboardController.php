<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\{Bike, Customer, Rental, User};
use App\Support\{Auth, View};

/**
 * One route, two different dashboards:
 *  - admin: business overview (revenue, utilisation, top bikes, accounts)
 *  - staff: front-desk console (who is out, returns, bikes ready to rent)
 */
final class DashboardController
{
    public function index(): void
    {
        Auth::require();
        Auth::isAdmin() ? $this->admin() : $this->staff();
    }

    private function admin(): void
    {
        $bikes      = new Bike();
        $rentals    = new Rental();
        $users      = new User();
        $bikeCounts = $bikes->countByStatus();
        $stats      = $rentals->stats();
        $customers  = (new Customer())->count();
        $series     = $rentals->revenueByDay(30);
        $top        = $rentals->topBikes(5);
        $recent     = $rentals->recent(6);
        $maintenance = $bikes->search('', 'maintenance');
        $admins     = $users->countAdmins();
        $staffCount = $users->countStaff();
        View::render('dashboard/admin', compact(
            'bikeCounts', 'stats', 'customers', 'series', 'top', 'recent', 'maintenance', 'admins', 'staffCount'
        ));
    }

    private function staff(): void
    {
        $bikes      = new Bike();
        $rentals    = new Rental();
        $bikeCounts = $bikes->countByStatus();
        $active     = $rentals->activeList();
        $ready      = $bikes->available();
        $today      = $rentals->todayCounts();
        View::render('dashboard/staff', compact('bikeCounts', 'active', 'ready', 'today'));
    }
}
