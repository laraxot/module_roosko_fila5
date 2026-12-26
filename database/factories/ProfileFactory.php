<?php

declare(strict_types=1);

namespace Modules\Roosko\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Roosko\Models\Profile;

/**
 * Profilo utente di Roosko con dati palesemente di test.
 *
 * Con `xra.main_module` = Roosko, Xot risolve `Profile::factory()` (anche quello di User) su questa
 * classe. Senza di essa `GetFactoryAction` ne generava una vuota dentro il modulo a ogni esecuzione
 * dei test, lasciando un file non versionato e profili senza dati.
 *
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /** @var class-string<Profile> */
    protected $model = Profile::class;

    /**
     * Solo i campi di `Profile::$fillable`: `user_id` lo imposta chi crea il profilo per un utente.
     *
     * @return array{email: string, first_name: string, last_name: string, slug: string}
     */
    public function definition(): array
    {
        $variant = ['Uno', 'Due', 'Tre'][$this->faker->numberBetween(0, 2)];
        $firstName = 'NomeTest'.$variant;
        $lastName = 'CognomeTest'.$variant;

        return [
            'email' => $this->faker->unique()->safeEmail(),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'slug' => Str::slug($firstName.' '.$lastName.' '.$this->faker->unique()->randomNumber(6)),
        ];
    }
}
