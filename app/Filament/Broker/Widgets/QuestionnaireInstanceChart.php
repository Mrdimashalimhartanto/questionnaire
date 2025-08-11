<?php

namespace App\Filament\Broker\Widgets;

use App\Models\QuestionnaireInstance;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class QuestionnaireInstanceChart extends ChartWidget
{
    protected static ?string $heading = 'Chart';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $year = now()->year;

        // Ambil jumlah Questionnaire Instance per bulan
        $counts = QuestionnaireInstance::query()
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->whereYear('created_at', $year)
            ->groupBy('month')
            ->pluck('total', 'month'); // hasil: [1 => 10, 2 => 5, ...]

        // Susun data 12 bulan (isi 0 kalau tidak ada data)
        $data = [];
        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $data[] = (int) ($counts[$m] ?? 0);
            $labels[] = Carbon::create()->month($m)->isoFormat('MMM'); // Jan, Feb, ...
        }

        return [
            'datasets' => [
                [
                    'label' => "Questionnaire Instance created ($year)",
                    'data' => $data,
                    'tension' => 0.25,
                    'fill' => false,
                    'borderColor' => '#36A2EB',
                    'backgroundColor' => '#9BD0F5',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
