<?php

use Goldnead\StatamicAutomations\Integrations\Booking\Triggers\BookingCancelledTrigger;
use Goldnead\StatamicAutomations\Integrations\Booking\Triggers\BookingRescheduledTrigger;

function eventBooking(array $with = []): object
{
    return (object) ($with + ['id' => 1, 'endpoint' => 'native:probe', 'meta' => [], 'type_snapshot' => null]);
}

it('flattens who cancelled and why', function () {
    $event = (object) ['booking' => eventBooking(['meta' => ['cancel_reason' => 'krank']]), 'payload' => [], 'byGuest' => true];

    $booking = (new BookingCancelledTrigger)->buildContext($event, [])->all()['booking'];

    expect($booking['cancellation_reason'])->toBe('krank')
        ->and($booking['cancelled_by'])->toBe('guest')
        ->and($booking['previous_external_id'])->toBeNull();
});

it('does not guess who cancelled an expired or a provider booking', function (array $booking, array $extra, ?string $reason) {
    $event = (object) (['booking' => eventBooking($booking), 'byGuest' => false] + $extra);

    $flat = (new BookingCancelledTrigger)->buildContext($event, [])->all()['booking'];

    expect($flat['cancelled_by'])->toBeNull()->and($flat['cancellation_reason'])->toBe($reason);
})->with([
    'expired' => [[], ['expired' => true, 'payload' => []], null],
    'provider' => [['endpoint' => 'beratung'], ['payload' => ['cancellationReason' => ' sick ']], 'sick'],
]);

it('names the host for a cancellation, but not for a rejection an older booking may have let expire', function () {
    $by = fn (string $status) => (new BookingCancelledTrigger)
        ->buildContext((object) ['booking' => eventBooking(['status' => $status]), 'payload' => [], 'byGuest' => false], [])
        ->all()['booking']['cancelled_by'];

    expect($by('cancelled'))->toBe('host')->and($by('rejected'))->toBeNull();
});

it('flattens the previous appointment and the zoom id', function () {
    $event = (object) [
        'booking' => eventBooking(['type_snapshot' => ['conference_provider' => 'zoom'], 'meta' => ['conference' => ['id' => '987']]]),
        'payload' => [],
        'previousExternalId' => 'old',
        'previousScheduledAt' => new DateTimeImmutable('2026-12-01T09:00:00+00:00'),
    ];

    $booking = (new BookingRescheduledTrigger)->buildContext($event, [])->all()['booking'];

    expect($booking['previous_external_id'])->toBe('old')
        ->and($booking['previous_scheduled_at'])->toBe('2026-12-01T09:00:00+00:00')
        ->and($booking['conference_id'])->toBe('987')
        ->and($booking['cancelled_by'])->toBeNull();
});
