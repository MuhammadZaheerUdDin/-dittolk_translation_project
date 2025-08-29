<?php

namespace App\Http\Controllers;

use App\Models\Translation;
use App\Models\Tags;
use Illuminate\Http\Request;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Models\User;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TranslationController extends Controller
{
    // protected TranslationService $translationService;

    /**
     * Show the form for creating a new resource.
     */


    public function index(Request $request): JsonResponse
    {
        // filters: tag, key, q(content or key), locale
        $q = $request->query('q');
        $locale = $request->query('locale');
        $tag = $request->query('tag');
        $perPage = min((int)$request->query('per_page', 50), 500);

        $builder = Translation::query();

        if ($locale) {
            $builder->where('locale', $locale);
        }

        if ($q) {
            // Prefer fulltext if available; fallback to like
                $builder->where(function ($b) use ($q) {
                    $b->where('content', 'like', "%{$q}%")
                        ->orWhere('key', 'like', "%{$q}%");
                });
        }

        if ($tag) {
            $builder->whereHas('tags', function ($t) use ($tag) {
                $t->where('name', $tag);
            });
        }

        $results = $builder->with('tags')->paginate($perPage);

        return response()->json($results);
    }

    public function show(Translation $translation): JsonResponse
    {
        $translation->load('tags');
        return response()->json($translation);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => 'required|string|max:191',
            'locale' => 'required|string|max:10',
            'content' => 'required|string',
            'tags' => 'array',
            'tags.*' => 'string'
        ]);

        DB::transaction(function () use ($data, &$translation) {
            $translation = Translation::updateOrCreate(
                ['key' => $data['key'], 'locale' => $data['locale']],
                ['content' => $data['content'], 'meta' => $data['meta'] ?? null]
            );

            if (!empty($data['tags'])) {
                $tagModels = [];
                foreach ($data['tags'] as $tagName) {
                    $tagModels[] = Tag::firstOrCreate(['name' => $tagName]);
                }
                $translation->tags()->sync(collect($tagModels)->pluck('id')->all());
            }
        });

        return response()->json($translation->load('tags'), 201);
    }

    public function update(Request $request, Translation $translation): JsonResponse
    {
        $data = $request->validate([
            'content' => 'sometimes|required|string',
            'tags' => 'sometimes|array',
            'tags.*' => 'string',
        ]);

        DB::transaction(function () use ($data, $translation) {
            if (isset($data['content'])) {
                $translation->content = $data['content'];
            }
            if (isset($data['meta'])) {
                $translation->meta = $data['meta'];
            }
            $translation->save();

            if (array_key_exists('tags', $data)) {
                $tagIds = [];
                foreach ($data['tags'] as $tagName) {
                    $tagIds[] = Tags::firstOrCreate(['name' => $tagName])->id;
                }
                $translation->tags()->sync($tagIds);
            }
        });

        return response()->json($translation->load('tags'));
    }

    public function destroy(Translation $translation): JsonResponse
    {
        $translation->delete();
        return response()->json(['message' => 'deleted']);
    }

    /**
     * Streamed JSON export for frontend.
     *
     * Query params:
     * - locale (optional) : returns only that locale
     * - tags (comma separated) : filter by tags
     * - structure=flat|nested (default nested)
     */
//    public function export(Request $request): StreamedResponse
//    {
//        $locale = $request->query('locale');
//        $tags = $request->query('tags');
//        $structure = $request->query('structure', 'nested'); // nested by locale
//
//        $query = Translation::query()->select(['key', 'locale', 'content']);
//
//        if ($locale) {
//            $query->where('locale', $locale);
//        }
//        if ($tags) {
//            $tagsArr = explode(',', $tags);
//            $query->whereHas('tags', fn ($q) => $q->whereIn('name', $tagsArr));
//        }
//
//        // Stream via LazyCollection and echo chunks to keep memory low
//        $response = new StreamedResponse(function () use ($query, $structure) {
//            // open JSON
//            if ($structure === 'flat') {
//                // emit array of objects
//                echo '[';
//                $first = true;
//                $query->orderBy('key')->lazyById(1000)->each(function ($row) use (&$first) {
//                    $json = json_encode([
//                        'key' => $row->key,
//                        'locale' => $row->locale,
//                        'content' => $row->content,
//                    ]);
//                    if (!$first) {
//                        echo ',';
//                    }
//                    echo $json;
//                    $first = false;
//                });
//                echo ']';
//            } else {
//                // nested by locale: {"en":{"key1":"v","key2":"v2"},"fr":{...}}
//                echo '{';
//                $firstLocale = true;
//
//                // group by locale efficiently by querying distinct locales first
//                $locales = $query->clone()->distinct()->pluck('locale');
//
//                foreach ($locales as $locale) {
//                    if (!$firstLocale) {
//                        echo ',';
//                    }
//                    echo json_encode($locale) . ':';
//                    echo '{';
//                    $firstKey = true;
//                    $query->clone()->where('locale', $locale)->orderBy('key')->lazyById(1000)->each(function ($row) use (&$firstKey) {
//                        if (!$firstKey) {
//                            echo ',';
//                        }
//                        // keys may contain dots; keep them as keys
//                        echo json_encode($row->key) . ':' . json_encode($row->content);
//                        $firstKey = false;
//                    });
//                    echo '}';
//                    $firstLocale = false;
//                }
//
//                echo '}';
//            }
//        });
//
//        // Headers to prevent caching; always return fresh data
//        $response->headers->set('Content-Type', 'application/json; charset=utf-8');
//        $response->headers->set('Cache-Control', 'no-store, must-revalidate');
//        return $response;
//    }


    public function export(Request $request): StreamedResponse
    {
        $query = DB::table('translations')
            ->select('key', 'locale', 'content');
        $locale = $request->query('locale');
        $tags = $request->query('tags');
        if ($locale) {
            $query->where('locale', $locale);
        }

        if ($tags) {
            $tagsArr = explode(',', $tags);

            $query->join('tag_translations', 'translations.id', '=', 'tag_translations.translation_id')
                ->join('tags', 'tags.id', '=', 'tag_translations.tag_id')
                ->whereIn('tags.name', $tagsArr);
        }

        $rows = $query->orderBy('locale')->orderBy('key')->get();
        $result = [];
        foreach ($rows as $row) {
            $result[$row->locale][$row->key] = $row->content;
        }
        //        print_r(count($rows));
        return response()->stream(function () use ($result) {
            echo json_encode($result);
        }, 200, ['Content-Type' => 'application/json']);
    }


}
