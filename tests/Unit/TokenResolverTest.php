<?php

namespace Goldnead\StatamicAutomations\Tests\Unit;

use Goldnead\StatamicAutomations\Context\AutomationContext;
use Goldnead\StatamicAutomations\Engine\TokenResolver;
use Goldnead\StatamicAutomations\Tests\TestCase;

class TokenResolverTest extends TestCase
{
    private function resolver(): TokenResolver
    {
        return new TokenResolver;
    }

    public function test_resolves_simple_token(): void
    {
        $context = AutomationContext::make([
            'lead' => ['email' => 'jane@example.com'],
        ]);

        $resolved = $this->resolver()->resolve('Hello {{ lead.email }}', $context);

        $this->assertSame('Hello jane@example.com', $resolved);
    }

    public function test_resolves_nested_tokens(): void
    {
        $context = AutomationContext::make([
            'webhook' => ['payload' => ['customer' => ['name' => 'ACME']]],
        ]);

        $resolved = $this->resolver()->resolve(
            'Customer: {{ webhook.payload.customer.name }}',
            $context,
        );

        $this->assertSame('Customer: ACME', $resolved);
    }

    public function test_missing_tokens_become_empty_strings(): void
    {
        $context = AutomationContext::make([]);

        $resolved = $this->resolver()->resolve('Hello {{ lead.full_name }}!', $context);

        $this->assertSame('Hello !', $resolved);
    }

    public function test_walks_nested_arrays(): void
    {
        $context = AutomationContext::make(['form' => ['email' => 'a@b.de']]);

        $resolved = $this->resolver()->resolve([
            'subject' => 'New: {{ form.email }}',
            'body' => ['greeting' => 'Hi {{ form.email }}'],
        ], $context);

        $this->assertSame('New: a@b.de', $resolved['subject']);
        $this->assertSame('Hi a@b.de', $resolved['body']['greeting']);
    }

    public function test_single_token_returns_structured_value(): void
    {
        $context = AutomationContext::make(['data' => ['list' => [1, 2, 3]]]);

        $resolved = $this->resolver()->resolve('{{ data.list }}', $context);

        $this->assertSame([1, 2, 3], $resolved);
    }

    public function test_redacts_sensitive_keys(): void
    {
        $resolver = $this->resolver();

        $redacted = $resolver->redact([
            'lead' => [
                'email' => 'jane@example.com',
                'password' => 'super-secret',
                'api_key' => 'sk_live_abc',
            ],
            'token' => 'tk_xyz',
            'safe' => 'visible',
        ], ['password', 'token', 'api_key']);

        $this->assertSame('jane@example.com', $redacted['lead']['email']);
        $this->assertSame('***REDACTED***', $redacted['lead']['password']);
        $this->assertSame('***REDACTED***', $redacted['lead']['api_key']);
        $this->assertSame('***REDACTED***', $redacted['token']);
        $this->assertSame('visible', $redacted['safe']);
    }

    public function test_default_patterns_redact_api_key_header_spellings(): void
    {
        $redacted = $this->resolver()->redact([
            'headers' => ['X-Api-Key' => 'k1', 'Api-Key' => 'k2', 'apikey' => 'k3', 'Accept' => 'application/json'],
        ]);

        $this->assertSame('***REDACTED***', $redacted['headers']['X-Api-Key']);
        $this->assertSame('***REDACTED***', $redacted['headers']['Api-Key']);
        $this->assertSame('***REDACTED***', $redacted['headers']['apikey']);
        $this->assertSame('application/json', $redacted['headers']['Accept']);
    }

    public function test_if_block_is_evaluated_not_left_raw(): void
    {
        $text = 'Hallo{{ if stimmanalyse.first_name }} {{ stimmanalyse.first_name }}{{ /if }},';

        $mit = AutomationContext::make(['stimmanalyse' => ['first_name' => 'Anna']]);
        $ohne = AutomationContext::make(['stimmanalyse' => ['first_name' => '']]);
        $fehlt = AutomationContext::make([]);

        $this->assertSame('Hallo Anna,', $this->resolver()->resolveString($text, $mit));
        $this->assertSame('Hallo,', $this->resolver()->resolveString($text, $ohne));
        $this->assertSame('Hallo,', $this->resolver()->resolveString($text, $fehlt));
    }

    public function test_if_else_and_unless_and_nesting(): void
    {
        $text = 'A{{ if a }}1{{ if b }}2{{ else }}3{{ /if }}{{ else }}4{{ /if }}|{{ unless a }}u{{ /unless }}';

        $this->assertSame('A12|', $this->resolver()->resolveString($text, AutomationContext::make(['a' => 'x', 'b' => 'y'])));
        $this->assertSame('A13|', $this->resolver()->resolveString($text, AutomationContext::make(['a' => 'x'])));
        $this->assertSame('A4|u', $this->resolver()->resolveString($text, AutomationContext::make([])));
    }

    public function test_if_truthiness_matches_antlers_for_zero_and_empty_array(): void
    {
        $text = '{{ if v }}ja{{ else }}nein{{ /if }}';

        foreach ([0, '0', false, null, '', []] as $leer) {
            $this->assertSame('nein', $this->resolver()->resolveString($text, AutomationContext::make(['v' => $leer])));
        }
        $this->assertSame('ja', $this->resolver()->resolveString($text, AutomationContext::make(['v' => ['x']])));
    }

    public function test_a_regex_failure_in_if_blocks_is_logged_not_swallowed(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        $old = ini_set('pcre.backtrack_limit', '10');
        try {
            $this->resolver()->resolveString('{{ if a }}'.str_repeat('x', 500).'{{ /if }}', AutomationContext::make(['a' => 'x']));
        } finally {
            ini_set('pcre.backtrack_limit', (string) $old);
        }

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once();
    }

    public function test_text_without_conditionals_is_untouched(): void
    {
        $this->assertSame('Hi Bob', $this->resolver()->resolveString('Hi {{ n }}', AutomationContext::make(['n' => 'Bob'])));
    }
}
