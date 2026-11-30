<?php

use App\Jobs\ProcessAdvisorActivity;
use App\Models\Activity;
use App\Models\Dealer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
    Queue::fake();

    $dealer = Dealer::create([
        'dynamics_id' => 'advisor-dealer',
        'account_number' => 'advisor-account',
        'dealer_guid' => 'advisor-guid',
        'name' => 'Kia Advisor Dealer',
    ]);

    $this->booking = [
        'dealer_id' => $dealer->id,
        'type' => 'advisor',
        'payload' => [
            'name' => 'Test Person',
            'email' => 'test@example.com',
            'topics' => ['Køb af bil'],
        ],
    ];
});

it('accepts an advisor enquiry without a date or time when disabled', function ($dateFields) {
    $this->booking['payload']['date'] = '2026-12-10';
    $this->booking['payload']['time'] = '10:00';

    $response = $this->postJson('/api/advisor/book', [
        ...$this->booking,
        ...$dateFields,
        'enable_date_time' => false,
    ])->assertOk()->assertJsonPath('success', true);

    $activity = Activity::findOrFail($response->json('id'));
    expect($activity->date)->toBeNull()
        ->and($activity->time)->toBeNull()
        ->and($activity->data['date'])->toBeNull()
        ->and($activity->data['time'])->toBeNull();

    Queue::assertPushed(ProcessAdvisorActivity::class);

    config(['services.power_automate.advisor_webhook_url' => 'https://advisor.example.test/webhook']);
    Http::fake(['advisor.example.test/*' => Http::response([], 200)]);
    (new ProcessAdvisorActivity($activity))->handle();

    Http::assertSent(fn ($request) => $request['bookingDate'] === ''
        && $request['bookingTimeofDay'] === ''
        && $request['bookingCustomTimeSelction'] === false);
})->with([
    'null values' => [['date' => null, 'time' => null]],
    'empty strings' => [['date' => '', 'time' => '']],
    'omitted fields' => [[]],
]);

it('preserves scheduled bookings with the default or enabled date time step', function ($flags) {
    $response = $this->postJson('/api/advisor/book', [
        ...$this->booking,
        ...$flags,
        'date' => '2026-12-10',
        'time' => '10:00',
    ])->assertOk();

    $activity = Activity::findOrFail($response->json('id'));
    expect(Carbon::parse($activity->date)->toDateString())->toBe('2026-12-10')
        ->and($activity->time)->toStartWith('10:00')
        ->and($activity->data['date'])->toBe('2026-12-10')
        ->and($activity->data['time'])->toBe('10:00');

    config(['services.power_automate.advisor_webhook_url' => 'https://advisor.example.test/webhook']);
    Http::fake(['advisor.example.test/*' => Http::response([], 200)]);
    (new ProcessAdvisorActivity($activity))->handle();

    Http::assertSent(fn ($request) => $request['bookingDate'] === '10-12-2026'
        && $request['bookingTimeofDay'] === '10:00'
        && $request['bookingCustomTimeSelction'] === true);
})->with([
    'default' => [[]],
    'explicitly enabled' => [['enable_date_time' => true]],
]);

it('still rejects missing or invalid dates for scheduled bookings', function ($fields, $errors) {
    $this->postJson('/api/advisor/book', [...$this->booking, ...$fields])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);

    expect(Activity::count())->toBe(0);
    Queue::assertNothingPushed();
})->with([
    'missing by default' => [[], ['date', 'time']],
    'missing when enabled' => [['enable_date_time' => true], ['date', 'time']],
    'missing time' => [['date' => '2026-12-10'], ['time']],
    'invalid date and time' => [['date' => 'invalid', 'time' => 'invalid'], ['date', 'time']],
    'invalid flag' => [['enable_date_time' => 'invalid'], ['enable_date_time']],
]);
