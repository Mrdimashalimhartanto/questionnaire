<?php

namespace App\Filament\Widgets;

use App\Models\QuestionnaireLog;
use Filament\Widgets\ChartWidget;

class QuestionnaireLogChart extends ChartWidget
{
    protected static ?string $heading = 'Questionnaire Log';

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        // Mengambil jumlah questionnaire berdasarkan bulan
        $data = QuestionnaireLog::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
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
                    'label' => 'Total Questionnaire Log',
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
