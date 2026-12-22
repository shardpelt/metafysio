<?php

namespace Database\Seeders;

use App\Models\Content\Specialty;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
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
        ] as $name => $value) {
            Text::create(['key' => "contact.{$name}", 'value' => $value]);
        }

        foreach (range(1, 5) as $weekday) {
            OpeningHour::create(['weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '12:00']);
            OpeningHour::create(['weekday' => $weekday, 'opens_at' => '13:00', 'closes_at' => '17:00']);
        }

        $services = Service::factory()->createMany([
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

        // This week and the next, within the opening hours.
        $monday = PracticeClock::now()->startOfWeek();

        foreach ([[0, '09:00'], [1, '10:30'], [3, '14:00'], [4, '08:00'], [7, '08:30'], [8, '13:00'], [9, '15:30']] as $i => [$day, $time]) {
            Appointment::factory()->for($services[$i % 2])->at("{$monday->addDays($day)->toDateString()} {$time}")->create();
        }

        // The six of the mockup (docs/design/mockup-2026-12.html).
        foreach ([
            ['Back & neck', 'Desk pain, stiff mornings, slipped discs. Targeted manual work plus strength.', 'Rug & nek', 'Pijn van het bureau, stijve ochtenden, een hernia. Gerichte behandeling en kracht.'],
            ['Sports rehab', 'Runners, divers, windsurfers, gym rats. Back to your sport, stronger.', 'Sportrevalidatie', 'Hardlopers, duikers, windsurfers, krachtsporters. Sterker terug naar je sport.'],
            ['Neuro therapy', 'Stroke, nerve issues and balance. Retrain the brain–body connection.', 'Neurotherapie', 'Beroerte, zenuwklachten en evenwicht. Train de verbinding tussen brein en lichaam.'],
            ['Post-surgery', 'Guided recovery after knee, hip, shoulder and spine procedures.', 'Na een operatie', 'Begeleid herstel na een operatie aan knie, heup, schouder of rug.'],
            ['Manual & dry needling', 'Hands-on release for tension, trigger points and joint mobility.', 'Manueel & dry needling', 'Behandeling met de handen van spanning, triggerpoints en stijve gewrichten.'],
            ['Movement coaching', 'Posture, breathing and programs you can do anywhere on the island.', 'Bewegingscoaching', 'Houding, ademhaling en oefeningen die je overal op het eiland kunt doen.'],
        ] as $i => [$name, $summary, $naam, $samenvatting]) {
            Specialty::factory()->for($services->first())->create([
                'name' => ['en' => $name, 'nl' => $naam],
                'summary' => ['en' => $summary, 'nl' => $samenvatting],
                'body' => [
                    'en' => "This is where the practice explains what it does about it, in a few sentences.\n\nA second paragraph can say what helps, and how long it usually takes.",
                    'nl' => "Hier legt de praktijk in een paar zinnen uit wat ze eraan doet.\n\nEen tweede alinea kan vertellen wat helpt, en hoe lang het meestal duurt.",
                ],
                'position' => $i + 1,
            ]);
        }
    }
}
