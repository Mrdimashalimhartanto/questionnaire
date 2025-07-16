<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Questionnaire extends Cluster
{
    protected static ?string $navigationIcon = 'heroicon-s-book-open';

    protected static ?string $navigationGroup = 'All Questionnaire';

    protected static ?string $clusterBreadcrumb = 'Cluster';
}
