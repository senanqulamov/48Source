<?php

namespace App\Inspector;

use Illuminate\Support\Facades\DB;

/**
 * A check written as its own SQL: it recomputes a stored figure from the rows
 * it is made of and returns every row where the two disagree. It never calls
 * the service that stored the figure, so a bug there cannot hide itself.
 *
 * The SQL selects sid (the row), ref (the document number), expected, found and
 * optionally note, and contains {only} where a filter on one document can go.
 */
final class SqlCheck
{
    /**
     * @param  string  $title  English; shown translated.
     * @param  array<string, string>  $scope  document table => SQL expression of its id, for checking one document
     */
    public function __construct(
        public readonly string $key,
        public readonly string $area,
        public readonly string $severity,
        public readonly string $title,
        public readonly string $table,
        public readonly ?string $docType,
        public readonly string $unit,
        public readonly string $sql,
        public readonly array $scope = [],
    ) {}

    /** @return list<Finding> */
    public function run(?string $docTable = null, ?int $docId = null): array
    {
        if ($docTable !== null && ! isset($this->scope[$docTable])) {
            return [];
        }
        $only = $docTable !== null ? ' AND '.$this->scope[$docTable].' = ?' : '';
        $sql = 'SELECT * FROM ('.str_replace('{only}', $only, $this->sql).') AS t WHERE '.Dialect::distinct('expected', 'found');
        $rows = DB::select($sql, $docTable !== null ? [$docId] : []);

        return array_map(fn ($r) => new Finding($this->key, $this->area, $this->severity, $this->table, (int) $r->sid, isset($r->ref) ? (string) $r->ref : null,
            $this->docType, $this->unit, $r->expected === null ? null : (string) $r->expected, $r->found === null ? null : (string) $r->found, isset($r->note) ? (string) $r->note : null), $rows);
    }
}
