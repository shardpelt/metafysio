<?php

namespace Database\Seeders;

use App\Enums\Dossier\Region;
use App\Enums\Dossier\Side;
use App\Enums\Scheduling\AppointmentStatus;
use App\Enums\StaffRole;
use App\Models\Contact\Message;
use App\Models\Content\Specialty;
use App\Models\Content\Text;
use App\Models\Dossier\Complaint;
use App\Models\Dossier\Episode;
use App\Models\Intake\Questionnaire;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Models\Scheduling\TimeOff;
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

        // One of each role, all with the same password and codes.
        [$lead, $colleague] = User::factory()->withTwoFactor()->createMany([
            ['name' => 'Test Practitioner', 'email' => 'practice@example.com', 'role' => StaffRole::Lead],
            ['name' => 'Second Practitioner', 'email' => 'colleague@example.com', 'role' => StaffRole::Practitioner],
            ['name' => 'Test Owner', 'email' => 'owner@example.com', 'role' => StaffRole::Owner],
        ]);

        foreach ([
            'phone' => ['en' => '+297 000 0000'],
            'whatsapp' => ['en' => '+297 000 0000'],
            'email' => ['en' => 'practice@example.com'],
            'address' => ['en' => "Example Street 1\nOranjestad", 'nl' => "Voorbeeldstraat 1\nOranjestad", 'pap' => "Caya Ehempel 1\nOranjestad"],
        ] as $name => $value) {
            Text::create(['key' => "contact.{$name}", 'value' => $value]);
        }

        foreach (range(1, 5) as $weekday) {
            OpeningHour::create(['practitioner_id' => $lead->id, 'weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '12:00']);
            OpeningHour::create(['practitioner_id' => $lead->id, 'weekday' => $weekday, 'opens_at' => '13:00', 'closes_at' => '17:00']);
        }

        foreach ([2, 4] as $weekday) {
            OpeningHour::create(['practitioner_id' => $colleague->id, 'weekday' => $weekday, 'opens_at' => '10:00', 'closes_at' => '19:00']);
        }

        $services = Service::factory()->createMany([
            [
                'name' => ['en' => 'First visit', 'nl' => 'Eerste afspraak', 'pap' => 'Prome cita'],
                'description' => [
                    'en' => 'We listen, examine how you move and make a plan together.',
                    'nl' => 'We luisteren, onderzoeken hoe je beweegt en maken samen een plan.',
                    'pap' => 'Nos ta scucha, examina con bo ta move y hunto nos ta traha un plan.',
                ],
                'minutes' => 45,
                'price' => 120,
                'questions' => [
                    ['text' => ['en' => 'What can we help you with?', 'nl' => 'Waarmee kunnen we je helpen?', 'pap' => 'Con nos por yuda bo?'], 'kind' => 'text'],
                    ['text' => ['en' => 'Did a doctor send you?', 'nl' => 'Heeft een arts je gestuurd?', 'pap' => 'Un dokter a manda bo?'], 'kind' => 'yes_no', 'required' => true],
                ],
            ],
            [
                'name' => ['en' => 'Follow-up treatment', 'nl' => 'Vervolgbehandeling', 'pap' => 'Siguiente tratamento'],
                'description' => [
                    'en' => 'Hands-on treatment and exercises you can do at home.',
                    'nl' => 'Behandeling en oefeningen voor thuis.',
                    'pap' => 'Tratamento cu man y ehercicio cu bo por haci na cas.',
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

        // Only to show how it works: what to ask is up to the practitioner (question P9).
        $services[0]->questionnaire()->associate(Questionnaire::create(['name' => 'Before the first visit', 'questions' => [
            ['text' => ['en' => 'Where does it hurt?', 'nl' => 'Waar doet het pijn?', 'pap' => 'Unda ta haci dolor?'], 'kind' => 'choices', 'required' => true, 'options' => [
                'en' => "Neck\nShoulder\nBack\nHip or knee\nSomewhere else", 'nl' => "Nek\nSchouder\nRug\nHeup of knie\nErgens anders", 'pap' => "Nek\nSchouder\nLomba\nHeup of rudia\nOtro caminda",
            ]],
            ['text' => ['en' => 'Where then?', 'nl' => 'Waar dan?', 'pap' => 'Unda anto?'], 'kind' => 'line', 'when' => 'Somewhere else'],
            ['text' => ['en' => 'Since when?', 'nl' => 'Sinds wanneer?', 'pap' => 'For di ki dia?'], 'kind' => 'line'],
            ['text' => ['en' => 'Were you ever operated on for it?', 'nl' => 'Ben je er ooit aan geopereerd?', 'pap' => 'Bo a haya operacion pa esaki un biaha?'], 'kind' => 'yes_no', 'required' => true],
            ['text' => ['en' => 'When was that, and what was done?', 'nl' => 'Wanneer was dat, en wat is er gedaan?', 'pap' => 'Ki dia, y kico nan a haci?'], 'kind' => 'text', 'when' => 'yes'],
        ]]))->save();

        // This week and the next, within the opening hours.
        $monday = PracticeClock::now()->startOfWeek();

        foreach ([[0, '09:00'], [1, '10:30'], [3, '14:00'], [4, '08:00'], [7, '08:30'], [8, '13:00'], [9, '15:30']] as $i => [$day, $time]) {
            Appointment::factory()->for($services[$i % 2])->for($lead, 'practitioner')->at("{$monday->addDays($day)->toDateString()} {$time}")->create();
        }

        // Common ones, to show how it works: the practitioner's own list is question P12.
        foreach ([
            [Region::Head, ['Tension headache', 'Jaw pain', 'Dizziness when turning']],
            [Region::Neck, ['Neck pain', 'Whiplash', 'Nerve pain down the arm']],
            [Region::Shoulder, ['Frozen shoulder', 'Rotator cuff tendon', 'After an operation']],
            [Region::Elbow, ['Tennis elbow', 'Golfer’s elbow']],
            [Region::Hand, ['Carpal tunnel', 'Trigger finger', 'Wrist sprain']],
            [Region::Chest, ['Bruised rib', 'After a heart operation']],
            [Region::UpperBack, ['Upper back pain', 'Stiff upper back']],
            [Region::LowerBack, ['Low back pain', 'Slipped disc', 'Sciatica']],
            [Region::Abdomen, ['Abdominal strain', 'Abdominal muscles apart after pregnancy']],
            [Region::Pelvis, ['Pelvic pain in pregnancy', 'Pelvic floor']],
            [Region::Hip, ['Hip osteoarthritis', 'Groin strain']],
            [Region::Thigh, ['Hamstring strain', 'Quadriceps strain']],
            [Region::Knee, ['Runner’s knee', 'Cruciate ligament', 'Meniscus', 'Knee osteoarthritis']],
            [Region::LowerLeg, ['Shin splints', 'Calf strain']],
            [Region::Foot, ['Ankle sprain', 'Heel pain', 'Achilles tendon']],
            [Region::Whole, ['Balance', 'After a stroke']],
        ] as [$region, $names]) {
            foreach ($names as $name) {
                Complaint::create(['region' => $region, 'name' => $name]);
            }
        }

        // Two who were treated before; their next visit is booked, and nobody linked that yet.
        foreach (Appointment::query()->with('service')->oldest('starts_at')->limit(2)->get() as $appointment) {
            $patient = Patient::create([...$appointment->only(['name', 'date_of_birth', 'email', 'phone', 'locale'])]);
            Appointment::factory()->for($patient)->for($appointment->service)->for($lead, 'practitioner')
                ->at(PracticeClock::local($appointment->starts_at)->subWeek()->format('Y-m-d H:i'))
                ->create([...$patient->only(['name', 'date_of_birth', 'email', 'phone']), 'status' => AppointmentStatus::Attended]);
            Episode::factory()->for($patient)->for(Complaint::query()->where('name', 'Frozen shoulder')->sole())
                ->create(['side' => Side::Left, 'opened_on' => $monday->subWeek()->toDateString()])
                ->appointments()->saveMany($patient->appointments);
        }

        // A Saturday morning extra, a day off for one, and a day off for everyone.
        $day = fn (int $number) => $monday->addDays($number)->toDateString();
        $lead->extraHours()->create(['date' => $day(12), 'opens_at' => '09:00', 'closes_at' => '12:00']);
        TimeOff::create(['practitioner_id' => $lead->id, 'starts_at' => PracticeClock::utc("{$day(16)} 00:00"), 'ends_at' => PracticeClock::utc("{$day(17)} 23:59"), 'note' => 'Course']);
        TimeOff::create(['starts_at' => PracticeClock::utc("{$day(22)} 00:00"), 'ends_at' => PracticeClock::utc("{$day(22)} 23:59"), 'note' => 'Public holiday']);

        foreach ([[1, '10:30'], [3, '17:00'], [8, '11:00']] as [$day, $time]) {
            Appointment::factory()->for($services[1])->for($colleague, 'practitioner')->at("{$monday->addDays($day)->toDateString()} {$time}")->create();
        }

        Message::factory()->create(['text' => 'Do you also treat runners? And is there parking near the practice?']);

        // The six of the mockup (docs/design/mockup-2026-12.html).
        foreach ([
            ['Back & neck', 'Desk pain, stiff mornings, slipped discs. Targeted manual work plus strength.', 'Rug & nek', 'Pijn van het bureau, stijve ochtenden, een hernia. Gerichte behandeling en kracht.', 'Lomba y nek', 'Dolor di sinta na bureau, mainta stijf, hernia. Tratamento cu man y ehercicio di forsa.'],
            ['Sports rehab', 'Runners, divers, windsurfers, gym rats. Back to your sport, stronger.', 'Sportrevalidatie', 'Hardlopers, duikers, windsurfers, krachtsporters. Sterker terug naar je sport.', 'Rehabilitacion pa deporte', 'Coredo, buceador, windsurfer, gym. Bek na bo deporte, mas fuerte.'],
            ['Neuro therapy', 'Stroke, nerve issues and balance. Retrain the brain–body connection.', 'Neurotherapie', 'Beroerte, zenuwklachten en evenwicht. Train de verbinding tussen brein en lichaam.', 'Neuroterapia', 'Derame, problema di nervio y balansa. Train e conexion entre cerebro y curpa.'],
            ['Post-surgery', 'Guided recovery after knee, hip, shoulder and spine procedures.', 'Na een operatie', 'Begeleid herstel na een operatie aan knie, heup, schouder of rug.', 'Despues di operacion', 'Recuperacion cu guia despues di operacion na rudia, heup, schouder of lomba.'],
            ['Manual & dry needling', 'Hands-on release for tension, trigger points and joint mobility.', 'Manueel & dry needling', 'Behandeling met de handen van spanning, triggerpoints en stijve gewrichten.', 'Manual y dry needling', 'Tratamento cu man pa tension, trigger point y gewricht stijf.'],
            ['Movement coaching', 'Posture, breathing and programs you can do anywhere on the island.', 'Bewegingscoaching', 'Houding, ademhaling en oefeningen die je overal op het eiland kunt doen.', 'Coaching di movemento', 'Postura, rosea y ehercicio cu bo por haci unda cu ta riba e isla.'],
        ] as $i => [$name, $summary, $naam, $samenvatting, $nomber, $resumen]) {
            Specialty::factory()->for($services->first())->create([
                'name' => ['en' => $name, 'nl' => $naam, 'pap' => $nomber],
                'summary' => ['en' => $summary, 'nl' => $samenvatting, 'pap' => $resumen],
                'body' => [
                    'en' => "This is where the practice explains what it does about it, in a few sentences.\n\nA second paragraph can say what helps, and how long it usually takes.",
                    'nl' => "Hier legt de praktijk in een paar zinnen uit wat ze eraan doet.\n\nEen tweede alinea kan vertellen wat helpt, en hoe lang het meestal duurt.",
                    'pap' => "Aki e practica ta splica den un par di frase kico e ta haci na esaki.\n\nUn di dos parti por conta kico ta yuda, y cuanto tempo e ta tuma normalmente.",
                ],
                'position' => $i + 1,
            ]);
        }
    }
}
