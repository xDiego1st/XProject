<?php

namespace Database\Seeders;

use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use Illuminate\Database\Seeder;

class DinamisFormStatusSeeder extends Seeder
{
    public function run(): void
    {
        $forms = Form::all();

        foreach ($forms as $form) {
            StatusHelper::seedDefaultStatusesForForm($form->id);
        }
    }
}
