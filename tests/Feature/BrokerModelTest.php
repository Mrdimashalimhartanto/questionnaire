<?php

use App\Models\Broker;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can create a broker and auto-generates broker_id, api_key, and secret_key', function () {
    $broker = Broker::create([
        'broker_name' => 'Test Broker',
    ]);

    expect($broker->broker_id)->toStartWith('BRK-')
        ->and($broker->api_key)->not->toBeEmpty()
        ->and(strlen($broker->api_key))->toBe(32)
        ->and($broker->secret_key)->not->toBeEmpty()
        ->and(strlen($broker->secret_key))->toBe(64)
        ->and($broker->broker_name)->toBe('Test Broker');
});

it('auto-increments broker_id correctly', function () {
    Broker::create(['broker_name' => 'Broker 1']);
    Broker::create(['broker_name' => 'Broker 2']);

    $latestBroker = Broker::orderByDesc('id')->first(); // fix here
    expect($latestBroker->broker_id)->toBe('BRK-00002');
});

it('has relationship with questionnaire instances', function () {
    $broker = Broker::create([
        'broker_name' => 'Relation Broker',
    ]);
    
    // Buat dummy questionnaire template agar foreign key valid
    Questionnaire::create([
        'questionnaire_id' => 'QTC-00001',
        'questionnaire_name' => 'Template 1',
        'questionnaire_description' => 'Deskripsi contoh',
        'questionnaire_json' => [],
    ]);

    $questionnaire = QuestionnaireInstance::create([
        'broker_id' => $broker->id,
        'template_id' => 'QTC-00001', // foreign key harus cocok
        'external_id' => 'testingdimas2045',
        'is_answered' => 0,
        'questionnaire_name' => 'TELE UW CJPKP BCA'
    ]);

    expect($broker->questionnaireInstances)->toHaveCount(1);
    expect($broker->questionnaireInstances->first()->id)->toBe($questionnaire->id);
});

