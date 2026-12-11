<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Handbook;
use App\Support\Translator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * The knowledge database of Ask 48Source (storage/app/ask-knowledge.sqlite): everything on the site, by account.
 *
 *   accounts       every account, name first, with its role                       (who)
 *   records        every document and named thing on the site, once               (what)
 *   facts          the fields of each record: names, people, dates, amounts, ...  (the text people typed)
 *   scope_records  which records each account can see; accounts that see the same records share a scope
 *   texts          the handbook texts each role has, in English, Azerbaijani and Russian
 *   record_fts     one searchable text per record for the retrieval step (AskRag): its kind in the three languages,
 *                  then the labels of its facts in the three languages with the values (the internal facts in a
 *                  column of their own, searched only for the roles that see them)
 *
 * What an account can see is decided by the site's own rules (the models' visibleTo scopes and the role
 * permissions), never copied by hand. The assistant still checks every record live before it answers, so a
 * database built an hour ago never shows something that is no longer allowed.
 *
 *   php artisan assistant:knowledge                 build (a few seconds)
 *   php artisan assistant:knowledge --tree=<email>  print one account's tree: account > module > type > record > fields
 *   php artisan assistant:knowledge --export        write every account's tree, by role: storage/app/ask-knowledge/<role>/<name>.json
 */
class AssistantKnowledge extends Command
{
    protected $signature = 'assistant:knowledge {--tree= : Print the tree of one account (email or id)} {--export : Write every account tree, by role} {--lang=en : Language of the tree labels (en, az, ru)}';

    protected $description = 'Build the knowledge database of Ask 48Source: every record of the site by account, with names, dates and texts';

    public const FILE = 'app/ask-knowledge.sqlite';

    public function handle(): int
    {
        if ($this->option('tree') !== null || $this->option('export')) {
            return $this->trees();
        }
        $t = microtime(true);
        $file = storage_path(self::FILE);
        $tmp = $file.'.building';
        @unlink($tmp);
        $db = new PDO('sqlite:'.$tmp);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA journal_mode=OFF; PRAGMA synchronous=OFF;');
        $db->exec(<<<'SQL'
            CREATE TABLE meta(key TEXT PRIMARY KEY, value TEXT);
            CREATE TABLE accounts(user_id INTEGER PRIMARY KEY, name TEXT, role TEXT, role_label TEXT, department TEXT, company TEXT, store TEXT, scope_id INTEGER, records INTEGER);
            CREATE TABLE records(rk TEXT PRIMARY KEY, type TEXT, module TEXT, type_label TEXT, ref_id INTEGER, key TEXT, name TEXT, route TEXT, updated_at TEXT);
            CREATE TABLE facts(rk TEXT, field TEXT, label TEXT, kind TEXT, value TEXT, folded TEXT, ref_id INTEGER, iso TEXT, internal INTEGER DEFAULT 0);
            CREATE TABLE scopes(scope_id INTEGER PRIMARY KEY, hash TEXT UNIQUE, records INTEGER);
            CREATE TABLE scope_records(scope_id INTEGER, rk TEXT);
            CREATE TABLE texts(role TEXT, lang TEXT, section TEXT, ref TEXT, text TEXT, folded TEXT);
            SQL);

        $k = app(\App\Services\AskKnowledge::class);
        $types = \App\Services\AskKnowledge::types();
        $names = $this->names();
        $insR = $db->prepare('INSERT INTO records VALUES (?,?,?,?,?,?,?,?,?)');
        $insF = $db->prepare('INSERT INTO facts VALUES (?,?,?,?,?,?,?,?,?)');
        $db->beginTransaction();
        $counts = [];
        foreach ($types as $type => $def) {
            $cols = array_unique(array_merge(['id', $def['key'], 'updated_at', 'currency'], isset($def['name']) ? [$def['name']] : [], array_keys($def['fields'])));
            $cols = array_values(array_filter($cols, fn ($c) => \Illuminate\Support\Facades\Schema::hasColumn($def['table'], $c)));
            $q = DB::table($def['table'])->select($cols);
            if (\Illuminate\Support\Facades\Schema::hasColumn($def['table'], 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            if ($type === 'person') {
                $q->where('role', '!=', 'owner');
            }
            foreach ($q->orderBy('id')->cursor() as $row) {
                $row = (array) $row;
                $rk = $type.':'.$row['id'];
                $key = (string) ($row[$def['key']] ?? '');
                $insR->execute([$rk, $type, $def['module'], $def['label'], $row['id'], $key, isset($def['name']) ? (string) ($row[$def['name']] ?? '') : $key, $def['route'], $row['updated_at'] ?? null]);
                $insF->execute([$rk, $def['key'], $def['key'] === 'number' ? 'Number' : 'Name', $def['key'] === 'number' ? 'code' : ($type === 'person' ? 'person' : 'name'), $key, self::fold($key), null, null, 0]);
                foreach ($def['fields'] as $col => $field) {
                    [$label, $kind] = $field;
                    $v = $row[$col] ?? null;
                    if ($v === null || $v === '') {
                        continue;
                    }
                    [$value, $ref, $iso] = $this->value($kind, $v, $names, $def, $type, (string) ($row['currency'] ?? 'AZN'));
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $insF->execute([$rk, $col, $label, $kind, $value, self::fold($value), $ref, $iso, (int) ($field[2] ?? false)]);
                }
                $counts[$type] = ($counts[$type] ?? 0) + 1;
            }
        }
        $db->commit();

        // One text per record to search (AskRag). Labels in the three languages, so "kim qalib gəldi" and "кто
        // поставщик" meet the fact of an English label; values as written. Internal facts are not searched at all.
        $tr = [];
        $three = function (string $en) use (&$tr): string {
            return $tr[$en] ??= $en.' '.Translator::text($en, 'az').' '.Translator::text($en, 'ru');
        };
        $db->exec('CREATE VIRTUAL TABLE record_fts USING fts5(rk UNINDEXED, kind, body, inner, tokenize="unicode61 remove_diacritics 2")');
        $db->beginTransaction();
        $insX = $db->prepare('INSERT INTO record_fts(rk, kind, body, inner) VALUES (?,?,?,?)');
        $rows = $db->query('SELECT r.rk, r.type_label, f.label, f.kind, f.value, f.internal FROM records r JOIN facts f ON f.rk = r.rk ORDER BY r.rk, f.rowid');
        $rk = null;
        $kind = '';
        $parts = [[], []];
        $flush = function () use (&$rk, &$kind, &$parts, $insX) {
            if ($rk !== null) {
                $insX->execute([$rk, self::fold($kind), self::fold(implode(' ', $parts[0])), self::fold(implode(' ', $parts[1]))]);
            }
        };
        foreach ($rows as $row) {
            if ($row['rk'] !== $rk) {
                $flush();
                [$rk, $kind, $parts] = [$row['rk'], $three((string) $row['type_label']), [[], []]];
            }
            // Internal facts (a buyer's budget, who owns a request) in their own column: searched for sourcing roles only.
            $parts[(int) $row['internal']][] = $three((string) $row['label']).' '.(in_array($row['kind'], ['status', 'role'], true) ? $three((string) $row['value']) : $row['value']);
        }
        $flush();
        $rows = null;
        $db->commit();

        // Who sees what: the site's own scopes, per account; the same set of records is one scope.
        $db->beginTransaction();
        $insS = $db->prepare('INSERT INTO scopes VALUES (?,?,?)');
        $insSR = $db->prepare('INSERT INTO scope_records VALUES (?,?)');
        $insA = $db->prepare('INSERT INTO accounts VALUES (?,?,?,?,?,?,?,?,?)');
        $scopes = [];
        foreach (User::where('role', '!=', 'owner')->orderBy('name')->get() as $user) {
            $rks = [];
            foreach ($types as $type => $def) {
                foreach ($k->visibleIds($user, $type) as $id) {
                    $rks[] = $type.':'.$id;
                }
            }
            sort($rks);
            $hash = sha1(implode(',', $rks));
            if (! isset($scopes[$hash])) {
                $scopes[$hash] = count($scopes) + 1;
                $insS->execute([$scopes[$hash], $hash, count($rks)]);
                foreach ($rks as $rk) {
                    $insSR->execute([$scopes[$hash], $rk]);
                }
            }
            $insA->execute([$user->id, $user->name, $user->role, $user->roleLabel(), $user->department, $user->supplier_id ? ($names['company'][$user->supplier_id] ?? null) : null,
                $user->store_id ? ($names['store'][$user->store_id] ?? null) : null, $scopes[$hash], count($rks)]);
        }
        $db->commit();

        // The handbook texts each role has, in its three languages.
        $db->beginTransaction();
        $insT = $db->prepare('INSERT INTO texts VALUES (?,?,?,?,?,?)');
        foreach (array_keys(\App\Support\Perm::ROLES) as $role) {
            $standIn = User::where('role', $role)->first();
            if (! $standIn) {
                continue;
            }
            $book = Handbook::for($standIn);
            $rows = [];
            foreach ($book['pages'] as $p) {
                $rows[] = ['page', $p['id'], $p['name']];
                $rows[] = ['page', $p['id'], $p['what']];
                foreach ($p['can'] as $c) {
                    $rows[] = ['page', $p['id'], $c];
                }
            }
            foreach ($book['processes'] as $proc) {
                $rows[] = ['process', $proc['id'], $proc['name']];
                foreach ($proc['steps'] as $s) {
                    $rows[] = ['process', $proc['id'], is_string($s['text'] ?? null) ? $s['text'] : ($s['title'] ?? '')];
                }
            }
            foreach ($book['faq'] as $i => $f) {
                $rows[] = ['faq', (string) $i, $f['q']];
                $rows[] = ['faq', (string) $i, $f['a']];
            }
            foreach ($book['glossary'] as $g) {
                $rows[] = ['glossary', $g[0], $g[0].': '.$g[1]];
            }
            foreach ($rows as [$section, $ref, $en]) {
                if (! is_string($en) || trim($en) === '') {
                    continue;
                }
                foreach (['en', 'az', 'ru'] as $lang) {
                    $text = $lang === 'en' ? $en : Translator::text($en, $lang);
                    $insT->execute([$role, $lang, $section, $ref, $text, self::fold($text)]);
                }
            }
        }
        $db->commit();

        $db->exec('CREATE INDEX facts_rk ON facts(rk); CREATE INDEX facts_folded ON facts(folded); CREATE INDEX facts_iso ON facts(iso); CREATE INDEX facts_kind ON facts(kind, ref_id);
            CREATE INDEX sr_scope ON scope_records(scope_id, rk); CREATE INDEX sr_rk ON scope_records(rk); CREATE INDEX texts_role ON texts(role, lang);
            CREATE VIRTUAL TABLE facts_fts USING fts5(folded, content=facts, tokenize="unicode61 remove_diacritics 2");
            INSERT INTO facts_fts(rowid, folded) SELECT rowid, folded FROM facts;');
        $meta = ['built_at' => now()->toIso8601String(), 'source' => \App\Services\AskKnowledge::source(),
            'records' => (string) array_sum($counts), 'accounts' => (string) User::where('role', '!=', 'owner')->count(), 'scopes' => (string) count($scopes)];
        $ins = $db->prepare('INSERT INTO meta VALUES (?,?)');
        foreach ($meta as $k => $v) {
            $ins->execute([$k, $v]);
        }
        // Windows keeps the file open while any statement of the connection lives.
        $insR = $insF = $insS = $insSR = $insA = $insT = $insX = $flush = $ins = $db = null;
        gc_collect_cycles();
        @unlink($file);
        rename($tmp, $file);
        \App\Services\AskKnowledge::forget();

        foreach ($counts as $type => $n) {
            $this->line(sprintf('  %-12s %6d', $type, $n));
        }
        $this->info(sprintf('%d records, %d accounts in %d scopes, %s, %.1f s', array_sum($counts), $meta['accounts'], count($scopes), $this->size($file), microtime(true) - $t));

        return self::SUCCESS;
    }

    /** id => name lookups for the fields that point to another record. */
    private function names(): array
    {
        return [
            'person' => DB::table('users')->pluck('name', 'id')->all(),
            'company' => DB::table('suppliers')->pluck('name', 'id')->all(),
            'category' => DB::table('categories')->pluck('name', 'id')->all(),
            'store' => DB::table('stores')->pluck('name', 'id')->all(),
            'market' => DB::table('markets')->pluck('name', 'id')->all(),
            'currency' => [],
            // Links between documents, by number; and who won a request (the supplier of its order).
            'rfqno' => DB::table('rfqs')->pluck('number', 'id')->all(),
            'pono' => DB::table('purchase_orders')->pluck('number', 'id')->all(),
            'ctno' => DB::table('contracts')->pluck('number', 'id')->all(),
            // The contract of an order: named on the contract, or made from the same request.
            'ctbypo' => DB::table('purchase_orders as po')->join('contracts as c', 'c.rfq_id', '=', 'po.rfq_id')->whereNotNull('po.rfq_id')->pluck('c.number', 'po.id')->all()
                + DB::table('contracts')->whereNotNull('purchase_order_id')->pluck('number', 'purchase_order_id')->all(),
            'winner' => DB::table('purchase_orders as po')->join('suppliers as s', 's.id', '=', 'po.supplier_id')->whereNotNull('po.rfq_id')
                ->whereNotIn('po.status', ['cancelled'])->orderBy('po.id')->pluck('s.name', 'po.rfq_id')->all(),
        ];
    }

    /** @return array{0:?string,1:?int,2:?string} the text, the id it points to, the ISO date */
    private function value(string $kind, mixed $v, array $names, array $def, string $type, string $currency): array
    {
        return match ($kind) {
            'rfqno', 'pono', 'ctno', 'ctbypo', 'winner' => is_numeric($v) && isset($names[$kind][(int) $v]) ? [(string) $names[$kind][(int) $v], null, null] : [null, null, null],
            'person', 'company', 'category', 'store', 'market' => is_numeric($v) && isset($names[$kind === 'person' ? 'person' : $kind][(int) $v])
                ? [(string) $names[$kind === 'person' ? 'person' : $kind][(int) $v], (int) $v, null]
                : (is_numeric($v) ? [null, null, null] : [(string) $v, null, null]),
            'date' => (function () use ($v) {
                try {
                    $d = Carbon::parse((string) $v);

                    return [$d->format('d.m.Y'), null, $d->format('Y-m-d')];
                } catch (\Throwable) {
                    return [null, null, null];
                }
            })(),
            'money' => [\App\Support\Money::format((int) $v, $currency), (int) $v, null],
            'status' => [isset($def['model']) && defined($def['model'].'::STATUSES') ? ($def['model']::STATUSES[$v] ?? (string) $v) : (string) $v, null, null],
            'role' => [\App\Support\Perm::ROLES[$v] ?? (string) $v, null, null],
            default => [mb_substr((string) $v, 0, 300), null, null],
        };
    }

    /** Lower case, the Azerbaijani letters folded, as the assistant reads questions. */
    public static function fold(string $s): string
    {
        $s = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s));

        return strtr($s, ['ə' => 'e', 'ı' => 'i', 'ö' => 'o', 'ü' => 'u', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g', 'ё' => 'е']);
    }

    private function size(string $file): string
    {
        return round(filesize($file) / 1048576, 1).' MB';
    }

    /** One account's tree, or every account's tree by role. */
    private function trees(): int
    {
        $k = app(\App\Services\AskKnowledge::class);
        if (! $k->available()) {
            $this->error('Build the knowledge database first: php artisan assistant:knowledge');

            return self::FAILURE;
        }
        $lang = in_array($this->option('lang'), ['en', 'az', 'ru'], true) ? $this->option('lang') : 'en';
        if ($who = $this->option('tree')) {
            $user = User::where('email', $who)->orWhere('id', is_numeric($who) ? (int) $who : 0)->first();
            if (! $user) {
                $this->error('No such account.');

                return self::FAILURE;
            }
            $this->line(json_encode($k->tree($user, $lang), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }
        $dir = storage_path('app/ask-knowledge');
        $n = 0;
        foreach (User::where('role', '!=', 'owner')->orderBy('role')->orderBy('name')->get() as $user) {
            @mkdir($dir.'/'.$user->role, 0777, true);
            $name = trim((string) preg_replace('~[^\pL\pN]+~u', '-', $user->name), '-').'-'.$user->id;
            file_put_contents($dir.'/'.$user->role.'/'.$name.'.json', json_encode($k->tree($user, $lang), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $n++;
        }
        $this->info("$n account trees written to $dir, one folder per role.");

        return self::SUCCESS;
    }
}
