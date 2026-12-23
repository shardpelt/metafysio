<?php

use App\Models\Dossier\Episode;
use App\Models\Intake\Intake;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Support\Facades\File;

test('the whole dossier of one patient is one file, with nothing of anyone else', function () {
    $this->travelTo('2027-01-11 12:00');
    $this->actingAsStaff();
    $patient = Patient::factory()->create(['name' => 'Ana Example', 'guardian_name' => 'Her Father']);
    $episode = Episode::factory()->for($patient)->create(['diagnosis' => 'Capsulitis <b>left</b>', 'referral' => 'Dr. Example']);
    $visit = Appointment::factory()->for($patient)->for($episode)->at('2027-01-08 09:00')->create(['name' => 'A. Example', 'answers' => [
        ['question' => 'When?', 'answer' => 'In May'], ['question' => 'When?', 'answer' => 'Last week'],
    ]]);
    Intake::create(['appointment_id' => $visit->id, 'name' => 'Shockwave', 'answers' => [['question' => 'Since when?', 'answer' => 'A year']]]);
    Episode::factory()->for(Patient::factory()->create(['name' => 'Someone Else']))->create(['diagnosis' => 'Not theirs']);

    $this->get(route('practice.patients.export', $patient))
        ->assertDownload('dossier-2027-01-11.html')
        ->assertSeeInOrder(['Ana Example', 'Her Father', 'Capsulitis <b>left</b>', 'Dr. Example', '8 January 2027, 9:00 AM', 'A. Example', 'In May', 'Last week', 'Shockwave', 'A year'])
        ->assertDontSee('Someone Else')->assertDontSee('Not theirs');
});

test('every field about a person is in the file', function (string $model, string $variable) {
    $file = str_replace('?->', '->', File::get(resource_path('views/dossier.blade.php')));

    // Ids say nothing to a patient; what they point to is in it.
    foreach (preg_grep('/_id$/', (new $model)->getHidden(), PREG_GREP_INVERT) as $field) {
        expect($file)->toContain("{$variable}->{$field}");
    }
})->with([
    [Patient::class, '$patient'],
    [Episode::class, '$episode'],
    [Appointment::class, '$appointment'],
    [Intake::class, 'intake'],
]);
