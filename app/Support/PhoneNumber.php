<?php

namespace App\Support;

/** What we take for a phone number: loosely, because people write them in many ways and staff read them. */
final class PhoneNumber
{
    public const string RULE = 'regex:/^[\d +().-]{7,30}$/';
}
