<?php

namespace App\Filament\Resources\QuestionnaireResource\Pages;

use App\Filament\Resources\QuestionnaireResource;
use App\Filament\Resources\QuestionnaireResource\Widgets\QuestionnaireStats;
use App\Filament\Resources\QuestionnaireResource\Widgets\QuestionnaireStatsOverviewWidget;
use App\Models\Questionnaire;
use Filament\Actions;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListQuestionnaires extends ListRecords
{
    protected static string $resource = QuestionnaireResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            // 'in_progress' => ListRecords\Tab::make()
            //     ->badge(Questionnaire::where('status', Questionnaire::IN_PROGRESS->value)->count())
            //     ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Questionnaire::IN_PROGRESS->value)),
            // 'completed' => ListRecords\Tab::make()
            //     ->badge(Questionnaire::where('status', Questionnaire::COMPLETED->value)->count())
            //     ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Questionnaire::COMPLETED->value)),
            // 'canceled' => ListRecords\Tab::make()
            //     ->badge(Questionnaire::where('status', Questionnaire::CANCELED->value)->count())
            //     ->modifyQueryUsing(fn(Builder $query) => $query->where('status', Questionnaire::CANCELED->value)),
            'Created' => ListRecords\Tab::make()
                ->badge(Questionnaire::where('is_created', true)->count())
                ->modifyQueryUsing(fn(Builder $query) => $query->where('is_created', true)),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            QuestionnaireStatsOverviewWidget::make()
        ];
    }

}
