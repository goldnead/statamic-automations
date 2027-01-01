<?php

namespace Goldnead\StatamicAutomations\Integrations\Booking\Concerns;

/**
 * Turns the booking a booking event carries into a plain array.
 *
 * `endpoint` is the field to notice. A site runs several booking endpoints at
 * once — a free consultation and a paid lesson are different funnels with
 * different secrets — and they share the same booking event fields. A flow
 * that does not filter on it will send the paid-lesson mail to somebody who
 * booked a free call, which is why the filter is on all booking triggers and the
 * field is in every context.
 */
trait FlattensBookings
{
    /**
     * The booking, flattened.
     *
     * `scheduled_at` and `timezone` are separate on purpose, as they are in the
     * addon: the instant is UTC and the timezone is the one the person booked
     * in. A mail that prints the instant without the timezone tells somebody in
     * Vancouver the wrong hour.
     *
     * @return array<string, mixed>
     */
    protected function bookingOf(object|array $event, string $key = 'booking'): array
    {
        $booking = $this->propertyOf($event, $key);

        if (is_array($booking)) {
            return $booking;
        }

        if (! is_object($booking)) {
            return [];
        }

        return [
            'id' => $booking->id ?? null,
            'endpoint' => $booking->endpoint ?? null,
            'external_id' => $booking->external_id ?? null,
            'status' => $booking->status ?? null,
            'scheduled_at' => $this->dateOf($booking->scheduled_at ?? null),
            'timezone' => $booking->timezone ?? null,
            'duration_minutes' => $booking->duration_minutes ?? null,
            'name' => $booking->name ?? null,
            'email' => $booking->email ?? null,
            'meeting_url' => $booking->meeting_url ?? null,
            'cancelled_at' => $this->dateOf($booking->cancelled_at ?? null),
            ...$this->eventTypeOf($event, $booking),
            ...$this->eventFieldsOf($event, $booking),
        ];
    }

    /**
     * What the event knows beyond the row. Only a cancellation has
     * `byGuest`, only a reschedule has `previousExternalId`. Who cancelled
     * stays null for a provider's booking and for a request that ran out.
     *
     * @return array<string, string|null>
     */
    private function eventFieldsOf(object|array $event, object $booking): array
    {
        $meta = is_array($booking->meta ?? null) ? $booking->meta : [];
        $byGuest = $this->propertyOf($event, 'byGuest');
        $native = str_starts_with((string) ($booking->endpoint ?? ''), 'native:');
        $reason = $byGuest === null ? ''
            : mb_substr(trim((string) ($meta['cancel_reason'] ?? $this->propertyOf($event, 'payload')['cancellationReason'] ?? '')), 0, 500);
        // Older booking releases send no `expired`: their `rejected` may be a
        // request that ran out, so nobody is named then.
        $expired = $this->propertyOf($event, 'expired');
        $unknown = $expired || ($expired === null && ($booking->status ?? null) === 'rejected');
        $zoomId = ($booking->type_snapshot['conference_provider'] ?? null) === 'zoom' ? ($meta['conference']['id'] ?? null) : null;

        return [
            'cancellation_reason' => $reason === '' ? null : $reason,
            'cancelled_by' => $byGuest === null || ! $native || $unknown
                ? null : ($byGuest ? 'guest' : 'host'),
            'previous_external_id' => $this->propertyOf($event, 'previousExternalId'),
            'previous_scheduled_at' => $this->dateOf($this->propertyOf($event, 'previousScheduledAt')),
            'conference_id' => $zoomId === null ? null : (string) $zoomId,
        ];
    }

    /**
     * What was booked and what the guest answered. Only the addon's own
     * (`native:`) bookings have it; for a provider's booking the fields are
     * empty, because its payload is the raw webhook and not ours to read.
     *
     * `snapshot()` is the event type as it was when the guest booked, and the
     * current one for bookings from before the addon kept a snapshot.
     *
     * Two values are made safe to compare. The addon stores "no price" as null,
     * which no numeric condition matches, so a free event type says 0. And a
     * checkbox says `yes` or `no`: condition values are strings, and against a
     * real boolean `equals "no"` would match exactly the guests who agreed.
     *
     * @return array<string, mixed>
     */
    private function eventTypeOf(object|array $event, object $booking): array
    {
        $native = str_starts_with((string) ($booking->endpoint ?? ''), 'native:');
        $type = $native && method_exists($booking, 'snapshot') ? $booking->snapshot() : null;
        $answers = $native ? ($this->propertyOf($event, 'payload')['answers'] ?? null) : null;

        return [
            'event_type' => $type->handle ?? null,
            'event_title' => $type->title ?? null,
            'price_cents' => $type === null ? null : ($type->price_cents ?? 0),
            'currency' => $type->currency ?? null,
            'answers' => array_map(
                fn (mixed $value) => is_bool($value) ? ($value ? 'yes' : 'no') : $value,
                is_array($answers) ? array_column($answers, 'value', 'handle') : [],
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected static function bookingOutputSchema(): array
    {
        return [
            'id' => 'string',
            'endpoint' => 'string',
            'external_id' => 'string',
            'status' => 'string',
            'scheduled_at' => 'string',
            'timezone' => 'string',
            'duration_minutes' => 'integer',
            'name' => 'string',
            'email' => 'string',
            'meeting_url' => 'string',
            'cancelled_at' => 'string',
            'event_type' => 'string',
            'event_title' => 'string',
            'price_cents' => 'integer',
            'currency' => 'string',
            'answers' => 'array',
            'cancellation_reason' => 'string',
            'cancelled_by' => 'string',
            'previous_external_id' => 'string',
            'previous_scheduled_at' => 'string',
            'conference_id' => 'string',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function endpointFilterSchema(): array
    {
        return [
            [
                'handle' => 'endpoint',
                'label' => 'Endpoint',
                'type' => 'text',
                'required' => false,
                'help' => 'The booking endpoint, as configured in the booking addon. Leave empty for every endpoint.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function matchesEndpoint(object|array $event, array $config): bool
    {
        $endpoint = $config['endpoint'] ?? null;

        if (! $endpoint) {
            return true;
        }

        return ($this->bookingOf($event)['endpoint'] ?? null) === $endpoint;
    }

    protected function propertyOf(object|array $event, string $key): mixed
    {
        return is_array($event) ? ($event[$key] ?? null) : ($event->{$key} ?? null);
    }

    protected function dateOf(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DATE_ATOM);
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
