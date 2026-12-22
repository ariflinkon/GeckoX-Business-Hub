<?php

namespace Tests\Feature;

use Tests\TestCase;

class BuiltStylesTest extends TestCase
{
    /** Tailwind reads "_" in such a class as a space, so the rule never matched and the bKash number stayed hidden. */
    public function test_the_payment_box_opens_for_the_chosen_method(): void
    {
        $css = file_get_contents(glob(public_path('build/assets/app-*.css'))[0]);
        $this->assertStringContainsString(':has(:is(input:checked)) .group-has-\[input\:checked\]\:block', $css);
        $this->assertStringNotContainsString(':has(:is())', $css);
        $this->assertStringContainsString('group-has-[input:checked]:block', file_get_contents(resource_path('views/site/partials/payment-methods.blade.php')));
    }
}
