<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The client of the local semantic service (tools/ask_ml/server.py): BGE-M3 and TF-IDF search of the handbook, and
 * the choice of a saying that fits the moment.
 *
 * Optional by design: with no URL, or when the service does not answer within the timeout, every method returns null
 * and Ask works as before. After a failure the service is left alone for a minute, so a stopped service costs one
 * timeout, not one per question.
 */
class AskSemantic
{
    private const DOWN = 'ask-ml-down';

    /** The ensemble's part of the last search: its limit for the language and the likeliest chapter, or null. */
    public ?array $ensemble = null;

    public static function enabled(): bool
    {
        return (string) config('services.ask_ml.url') !== '' && ! Cache::has(self::DOWN);
    }

    /**
     * The topics nearest to a question for a role, best first.
     *
     * @return array<int, array{id:string,kind:string,dense:float,tfidf:float,rrf:float,dense_rank:int,tfidf_rank:int,via:string}>|null
     */
    public function search(string $role, string $lang, string $question, int $k = 5): ?array
    {
        $body = ['role' => $role, 'lang' => $lang, 'q' => mb_substr($question, 0, 500), 'k' => $k];
        // Set only by calibration runs of the evaluation harness (EVAL_HOLDOUT=1).
        if ($group = config('services.ask_ml.exclude_group')) {
            $body['exclude_group'] = (string) $group;
        }
        $r = $this->post('/search', $body);
        $this->ensemble = isset($r['ensemble']) && is_array($r['ensemble']) && config('services.ask_ml.ensemble') ? $r['ensemble'] : null;

        return isset($r['hits']) && is_array($r['hits']) ? $r['hits'] : null;
    }

    /**
     * The route of a message (talk, waiting, data, handbook, oos, clarify) from the light classifier of the service
     * (tools/ask_ml/train_router.py), with its probability and whether it passes the calibrated limit of the language.
     *
     * @return array{route:string,p:float,sure:bool,limit:float,probs:array<string,float>}|null
     */
    public function route(string $question, string $lang): ?array
    {
        $r = $this->post('/route', ['q' => mb_substr($question, 0, 500), 'lang' => $lang]);

        return isset($r['route'], $r['p']) ? $r : null;
    }

    /**
     * One saying for the moment, or null.
     *
     * @param  array{text?:string,lang?:string,hour?:int,mood?:string,occasion?:string,exclude?:array<int,string>}  $moment
     */
    public function saying(array $moment): ?array
    {
        $r = $this->post('/saying', $moment);

        return isset($r['item']) && is_array($r['item']) ? $r['item'] : null;
    }

    private function post(string $path, array $body): ?array
    {
        if (! self::enabled()) {
            return null;
        }
        try {
            $res = Http::timeout((float) config('services.ask_ml.timeout', 2.5))->connectTimeout(0.5)->acceptJson()
                ->post(rtrim((string) config('services.ask_ml.url'), '/').$path, $body);
            if ($res->successful()) {
                return $res->json();
            }
            Log::info('Ask semantic service answered '.$res->status());
        } catch (\Throwable $e) {
            Log::info('Ask semantic service not reachable: '.$e->getMessage());
        }
        Cache::put(self::DOWN, true, 60);

        return null;
    }
}
