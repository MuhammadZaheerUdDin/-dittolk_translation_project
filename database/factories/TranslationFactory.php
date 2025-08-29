<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TranslationFactory extends Factory
{
    public function definition()
    {
        $key = $this->faker->unique()->words(3, true); // e.g. "auth.login.title"
        $key = Str::slug($key, '.');

        $locales = ['en', 'fr', 'es', 'de', 'ar']; // extendable

        $locale = $this->faker->randomElement($locales);

        return [
            'key' => $key,
            'locale' => $locale,
            'content' => $this->faker->sentence(6),
            'meta' => json_encode(['created_by' => 'factory']),
        ];
    }
}
