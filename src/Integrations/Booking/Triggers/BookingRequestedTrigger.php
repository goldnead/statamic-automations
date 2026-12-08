<?php

namespace Goldnead\StatamicAutomations\Integrations\Booking\Triggers;

use Goldnead\StatamicAutomations\Context\AutomationContext;
use Goldnead\StatamicAutomations\Contracts\AutomationTrigger;
use Goldnead\StatamicAutomations\Integrations\Booking\Concerns\FlattensBookings;

class BookingRequestedTrigger implements AutomationTrigger
{
    use FlattensBookings;

    public static function handle(): string
    {
        return 'booking.requested';
    }

    public static function label(): string
    {
        return 'Booking Requested';
    }

    public static function description(): ?string
    {
        return 'Triggered when a booking is requested and awaits confirmation.';
    }

    public static function group(): string
    {
        return 'Booking';
    }

    public static function supportsTestMode(): bool
    {
        return true;
    }

    public static function schema(): array
    {
        return self::endpointFilterSchema();
    }

    public static function outputSchema(): array
    {
        return [
            'booking' => self::bookingOutputSchema(),
        ];
    }

    public function matches(object|array $event, array $config): bool
    {
        return $this->matchesEndpoint($event, $config);
    }

    public function buildContext(object|array $event, array $config): AutomationContext
    {
        return AutomationContext::make([
            'booking' => $this->bookingOf($event),
        ]);
    }
}
