<?php

namespace App\Filament\Admin\Widgets;

use App\Models\CouponCheckout;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStatsOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Overview';

    protected int|string|array $columnSpan = 'full';

    /**
     * Two cards per row on desktop, stacked on mobile.
     */
    protected int|array|null $columns = ['@lg' => 2];

    protected function getStats(): array
    {
        return [
            Stat::make('Total Orders', Order::count())
                ->description('All orders placed')
                ->icon('heroicon-o-briefcase')
                ->extraAttributes(['class' => 'jmo-stat jmo-stat--amber']),

            Stat::make('New Orders', Order::where('status', 1)->count())
                ->description('Waiting to be processed')
                ->icon('heroicon-o-arrow-trending-up')
                ->extraAttributes(['class' => 'jmo-stat jmo-stat--green']),

            Stat::make('Total Users', User::count())
                ->description('Registered customers')
                ->icon('heroicon-o-users')
                ->extraAttributes(['class' => 'jmo-stat jmo-stat--cyan']),

            Stat::make('Gift Cards', CouponCheckout::where('status', 1)->count())
                ->description('Active gift cards')
                ->icon('heroicon-o-gift')
                ->extraAttributes(['class' => 'jmo-stat jmo-stat--orange']),
        ];
    }
}
