<?php

namespace Database\Seeders;

use App\Models\Content\Text;
use App\Models\Scheduling\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Made-up data to develop with. Never real patients, and never on the live site.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        throw_if(app()->isProduction(), RuntimeException::class, 'The seeder makes an account with a known password.');

        User::factory()->withTwoFactor()->create([
            'name' => 'Test Practitioner',
            'email' => 'practice@example.com',
        ]);

        foreach ([
            'phone' => ['en' => '+297 000 0000'],
            'whatsapp' => ['en' => '+297 000 0000'],
            'email' => ['en' => 'practice@example.com'],
            'address' => ['en' => "Example Street 1\nOranjestad", 'nl' => "Voorbeeldstraat 1\nOranjestad"],
            'hours' => ['en' => 'Mon–Fri · 8:00–17:00', 'nl' => 'ma–vr · 8:00–17:00'],
        ] as $name => $value) {
            Text::create(['key' => "contact.{$name}", 'value' => $value]);
        }

        Service::factory()->createMany([
            [
                'name' => ['en' => 'First visit', 'nl' => 'Eerste afspraak'],
                'description' => [
                    'en' => 'We listen, examine how you move and make a plan together.',
                    'nl' => 'We luisteren, onderzoeken hoe je beweegt en maken samen een plan.',
                ],
                'minutes' => 45,
                'price' => 120,
            ],
            [
                'name' => ['en' => 'Follow-up treatment', 'nl' => 'Vervolgbehandeling'],
                'description' => [
                    'en' => 'Hands-on treatment and exercises you can do at home.',
                    'nl' => 'Behandeling en oefeningen voor thuis.',
                ],
                'minutes' => 30,
                'price' => 85,
            ],
            [
                'name' => ['en' => 'Shockwave therapy', 'nl' => 'Shockwavetherapie'],
                'description' => ['en' => 'For tendon complaints that will not settle.'],
                'minutes' => 30,
                'is_published' => false,
            ],
        ]);
    }
}
