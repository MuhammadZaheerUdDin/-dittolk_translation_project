<?php

namespace App\Console\Commands;
//ini_set('memory_limit', '1024M');

use App\Models\Tags;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedTranslationsLarge extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    //    protected $signature = 'app:seed-translations-large';
    protected $signature = 'seed:translations {count=100000}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->argument('count');
        $this->info("Seeding {$count} translation records...");

        // Prepare some tags
        $tagNames = ['mobile', 'desktop', 'web', 'payment', 'auth'];
        $tagIds = [];
        foreach ($tagNames as $name) {
            $tagIds[] = Tags::firstOrCreate(['name' => $name])->id;
        }

        $locales = ['en', 'fr', 'es', 'de', 'ar'];

        $batch = [];
        $batchSize = 2000; // bulk insert size
        $faker = \Faker\Factory::create();

        for ($i = 0; $i < $count; $i++) {
            $key = 'key.' . $faker->unique()->regexify('[A-Za-z0-9]{10}');
            $locale = $locales[array_rand($locales)];
            $batch[] = [
                'key' => $key,
                'locale' => $locale,
                'content' => $faker->sentence(8),
                'meta' => json_encode(['seed' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) >= $batchSize) {
                DB::table('translations')->insert($batch);
                $batch = [];
                $this->info("Inserted {$i} items...");
            }
        }

        if (!empty($batch)) {
            DB::table('translations')->insert($batch);
        }

        // assign tags randomly (bulk)
        $this->info('Assigning tags...');
        $translations = DB::table('translations')->select('id')->get();
        $pivotBatch = [];
        foreach ($translations as $t) {
            $countTags = rand(1, 3);
            $picked = array_rand($tagIds, $countTags);
            if (!is_array($picked)) {
                $picked = [$picked];
            }
            foreach ($picked as $k) {
                $pivotBatch[] = [
                    'translation_id' => $t->id,
                    'tag_id' => $tagIds[$k],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (count($pivotBatch) >= $batchSize) {
                DB::table('tag_translations')->insertOrIgnore($pivotBatch);
                $pivotBatch = [];
            }
        }

        if (count($pivotBatch)) {
            DB::table('tag_translations')->insert($pivotBatch);
        }

        $this->info('Seeding complete.');
    }
}
