<?php

declare(strict_types=1);

/*
 * Messages for the TestCardNumber rule and the `test_card` string rule.
 *
 * Publish them with
 *
 *     php artisan vendor:publish --tag=test-cards-lang
 *
 * to reword or translate them. Each failure has its own message on purpose: a
 * mistyped digit and an unsupported network are different problems for the
 * person filling in the form, and collapsing both into "invalid card number" is
 * why card fields feel broken.
 */

return [

    'not_a_string' => 'The :attribute field must be a card number.',
    'empty' => 'The :attribute field is required.',
    'non_digit' => 'The :attribute field must contain digits only.',
    'unknown_network' => 'The :attribute field is not a recognised card number.',
    'bad_length' => 'The :attribute field must be :lengths digits for :network.',
    'luhn_failed' => 'The :attribute field is not a valid card number. Check for a mistyped digit.',
    'brand_not_allowed' => 'The :attribute field must be one of: :networks.',
    'rule' => 'The :attribute field must be a valid card number.',
    'rule_networks' => 'The :attribute field must be a valid :networks card number.',

];
