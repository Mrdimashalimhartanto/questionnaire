<?php

namespace App\Filament\Widgets;

use App\Models\Questionnaire;
use Filament\Widgets\ChartWidget;

class QuestionnaireChart extends ChartWidget
{
    protected static ?string $heading = 'Data Questionnaire';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        // Mengambil jumlah questionnaire berdasarkan bulan
        $data = Questionnaire::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Menyiapkan array untuk semua bulan (default 0)
        $monthlyData = array_fill(1, 12, 0);

        // Mengisi data dari database
        foreach ($data as $month => $count) {
            $monthlyData[$month] = $count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Questionnaire',
                    'data' => array_values($monthlyData),
                ],
            ],
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
