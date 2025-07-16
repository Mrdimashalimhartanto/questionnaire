<?php

namespace App\Filament\Widgets;


use Kenepa\MultiWidget\MultiWidget;

class DashboardStats extends MultiWidget
{

    protected static ?string $heading = 'All Stats';
    protected static ?int $sort = 4;
    // public array $widgets = [
    //     StatsOverview::class,
    //     QuestionnaireChart::class,
    //     QuestionnaireLogChart::class,
    // ];
}
