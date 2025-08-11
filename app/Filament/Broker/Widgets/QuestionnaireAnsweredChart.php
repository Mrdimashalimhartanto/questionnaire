<?php

namespace App\Filament\Broker\Widgets;

use App\Models\QuestionnaireInstance;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class QuestionnaireAnsweredChart extends ChartWidget
{
    protected static ?string $heading = 'Questionnaire Answered';

    protected static string $color = 'success';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $year = now()->year;

        // Ambil jumlah answered per bulan
        $counts = QuestionnaireInstance::query()
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->whereYear('created_at', $year)
            ->where('is_answered', true) // kalau pakai status: ->where('status', 'answered')
            ->groupBy('month')
            ->pluck('total', 'month'); // hasil: [1 => 10, 2 => 5, ...]

        // Susun array untuk 12 bulan
        $data = [];
        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $data[] = (int) ($counts[$m] ?? 0);
            $labels[] = Carbon::create()->month($m)->isoFormat('MMM'); // Jan, Feb, ...
        }

        return [
            'datasets' => [
                [
                    'label' => 'Questionnaire Answered',
                    'data' => $data,
                    'backgroundColor' => '#36A2EB',
                    'borderColor' => '#9BD0F5',
                    'fill' => false,
                    'tension' => 0.3,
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
