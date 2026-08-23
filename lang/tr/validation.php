<?php

declare(strict_types=1);

/*
 * Türkçe mesajlar. Uygulamanın yerel ayarı `tr` olduğunda Laravel bunları
 * kullanır; kendi metninizi yazmak için:
 *
 *     php artisan vendor:publish --tag=test-cards-lang
 */

return [

    'not_a_string' => ':attribute alanı bir kart numarası olmalıdır.',
    'empty' => ':attribute alanı zorunludur.',
    'non_digit' => ':attribute alanı yalnızca rakamlardan oluşmalıdır.',
    'unknown_network' => ':attribute alanı bilinen bir kart numarası olarak tanınmadı.',
    'bad_length' => ':attribute alanı :network için :lengths haneli olmalıdır.',
    'luhn_failed' => ':attribute alanı geçerli bir kart numarası değil. Hatalı yazılmış bir rakam olup olmadığını kontrol edin.',
    'brand_not_allowed' => ':attribute alanı şunlardan biri olmalıdır: :networks.',
    'rule' => ':attribute alanı geçerli bir kart numarası olmalıdır.',
    'rule_networks' => ':attribute alanı geçerli bir :networks kart numarası olmalıdır.',

];
