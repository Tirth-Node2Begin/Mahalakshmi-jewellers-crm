<?php

declare(strict_types=1);

namespace CRM\Jewellery\RateFeed;

/**
 * IBJA — India Bullion and Jewellers Association (ibjarates.com).
 *
 * WHY THIS SOURCE AND NOT A GOVERNMENT ONE:
 * no Government of India site publishes a daily retail metal rate. The only
 * government number for gold and silver is CBIC's fortnightly customs tariff
 * value (USD per 10 g, an import valuation — see CbicSource), and there is no
 * government platinum figure at all. IBJA is the national trade benchmark: the
 * rate the Income-Tax department's gold valuation and the RBI's Sovereign Gold
 * Bond issue price are both derived from, and the rate jewellers actually bill
 * against. It is the closest thing to official that exists daily.
 *
 * PAGE CONTRACT (verified 2026-08-04, re-verified 2026-12-09):
 *   <span id="lblGold999_AM">142938</span>   gold + platinum quoted per 10 g
 *   <span id="lblSilver999_AM">219417</span> silver quoted per kg
 *   <input id="HdnRatesAvaliable" value='[{"ID":"30994","RateTime":"12AM"}]'>
 * The PM spans are present but empty until the afternoon publication.
 * Before the morning publication there are no lbl* rate spans at all — the
 * table holds only <span id="lbl_Message">Rates will be uploaded soon</span>,
 * and HdnRatesAvaliable has no value (verified 2026-10-12, 11:50 IST).
 *
 * THE PUBLISHED HISTORY (the second half of the contract, added 2026-12-09):
 *   <div id="tab-am"> / <div id="tab-pm">, each holding
 *     <tr><th></th><th>999</th><th>995</th><th>916</th><th>750</th><th>585</th>
 *         <th>Silver 999</th><th>Platinum 999</th></tr>
 *     <tr><td>08/12/2026</td><td>128966</td>…<td>157250</td><td>48320</td></tr>
 *   and, behind the chart,
 *     <input id="HdnGold"   value='{"labels":["08/12/2026",…],"purity999":[…],"purity916":[…]}'>
 *     <input id="HdnSilver" value='{"labels":["08/12/2026",…],"silverRate":[…]}'>
 * Both are present all day, publication or not, and carry the SAME published
 * figures in the same units as the live table, dated. A shop opening at 9 am —
 * three hours before IBJA publishes — bills against the last published rate;
 * this is where that number comes from, so the morning is not spent with empty
 * rate boxes. The tables come first because they carry every purity, platinum
 * included; the chart series is the fallback for gold and silver. Either is read
 * only when today's live table is absent, is stamped with the date it was
 * actually published on, and reaches a bill only after someone presses Save,
 * exactly like every other fetched rate.
 *
 * The parser is deliberately strict: it matches the exact ids and nothing else.
 * A layout change produces zero quotes and a loud `empty` run, which is the safe
 * failure. A loose regex that started matching some other number on the page
 * would be the dangerous one — it would produce a plausible wrong rate.
 */
final class IbjaSource
{
    public const NAME = 'ibja';
    public const URL = 'https://www.ibjarates.com/';

    /** Marks a quote that came from an earlier publication, not today's table. */
    public const CARRIED_SESSION = 'PREV';

    /**
     * How stale a carried rate may be before it is useless. IBJA does not
     * publish on Sundays or national holidays, so a Monday morning legitimately
     * reads Saturday's figure, and the long Diwali break stretches that further.
     * Past this, a jeweller needs to look at the market, not at our cache.
     */
    private const MAX_CARRY_DAYS = 10;

    /**
     * The purities IBJA publishes, with the unit each is quoted in.
     * @var array<string,array{metal:string,fineness:float,unit:string}>
     */
    private const PUBLISHED = [
        'Gold999' => ['metal' => 'gold', 'fineness' => 0.999, 'unit' => 'per_10g'],
        'Gold995' => ['metal' => 'gold', 'fineness' => 0.995, 'unit' => 'per_10g'],
        'Gold916' => ['metal' => 'gold', 'fineness' => 0.916, 'unit' => 'per_10g'],
        'Gold750' => ['metal' => 'gold', 'fineness' => 0.750, 'unit' => 'per_10g'],
        'Gold585' => ['metal' => 'gold', 'fineness' => 0.585, 'unit' => 'per_10g'],
        'Silver999' => ['metal' => 'silver', 'fineness' => 0.999, 'unit' => 'per_kg'],
        'Platinum999' => ['metal' => 'platinum', 'fineness' => 0.999, 'unit' => 'per_10g'],
    ];

    public static function fetch(): SourceResult
    {
        $res = HttpFetcher::get(self::URL);
        if (!$res['ok']) {
            return SourceResult::failed(self::NAME, 'Could not reach ibjarates.com — ' . ($res['error'] ?? 'unknown error'), $res['status'] ?: null, $res['ms']);
        }

        $html = $res['body'];
        $token = self::token($html);

        // Prefer the afternoon publication when it is out: PM is the settled
        // close, AM is the morning opening. Falling back the other way would let
        // a half-published page (PM spans present but blank) wipe out the AM
        // rates we already have.
        foreach (['PM', 'AM'] as $session) {
            $quotes = self::parseSession($html, $session);
            if ($quotes !== []) {
                return SourceResult::ok(self::NAME, $quotes, $token, $res['status'], $res['ms'], ['session' => $session]);
            }
        }

        // Today's table is not up. Fall back to IBJA's own history series, which
        // holds the figures from its last publication — a real published rate
        // with a real date on it, not a guess. The date travels with the result
        // so the review card, the sanity checks and the audit trail all say
        // which day's publication this is.
        $history = self::parseHistoryTables($html) ?? self::parseHistorySeries($html);
        if ($history !== null) {
            return SourceResult::ok(
                self::NAME,
                $history['quotes'],
                // the publication these figures are, so a later run that reads a
                // different one of IBJA's two daily tables is not mistaken for a repeat
                'history/' . $history['published_on'] . '/' . ($history['session'] ?? '-'),
                $res['status'],
                $res['ms'],
                [
                    'session' => self::CARRIED_SESSION,
                    'published_on' => $history['published_on'],
                    'carried' => true,
                    // which of IBJA's two daily publications these figures are
                    'carried_session' => $history['session'] ?? null,
                ]
            );
        }

        // Page fetched fine but nothing parsed. Three cases, kept apart because
        // only the last one needs a developer:
        //   - before publication IBJA does not render the rate spans at all; it
        //     swaps the whole table for <span id="lbl_Message">Rates will be
        //     uploaded soon</span> (seen 2026-10-12, Monday before noon)
        //   - the spans render but are blank
        //   - neither marker is there: the page really did change
        $notice = self::spanText($html, 'lbl_Message');
        if ($notice !== null) {
            return SourceResult::empty(
                self::NAME,
                'IBJA has not published today\'s rates yet' . ($notice !== '' ? " (their page says: \"$notice\")" : '') . '. They usually publish around noon and again around 5 pm.',
                $res['status'],
                $res['ms'],
                $token
            );
        }

        // "Layout changed" is a message that sends someone to a developer, so it
        // is only said when nothing on the page is recognisable any more —
        // neither the rate table nor the history series behind the chart.
        $recognised = str_contains($html, 'lblGold999_AM') || str_contains($html, 'id="HdnGold"');
        return SourceResult::empty(
            self::NAME,
            $recognised
                ? 'IBJA has not published rates yet today, and no earlier published rate could be read from their page.'
                : 'The IBJA page layout has changed — the rate fields were not found. The parser needs updating.',
            $res['status'],
            $res['ms'],
            $token
        );
    }

    /** @return Quote[] */
    private static function parseSession(string $html, string $session): array
    {
        $quotes = [];

        foreach (self::PUBLISHED as $key => $spec) {
            $value = self::spanValue($html, "lbl{$key}_{$session}");
            if ($value === null || $value <= 0) {
                continue;
            }

            $quotes[] = new Quote(
                metal: $spec['metal'],
                fineness: $spec['fineness'],
                label: self::prettyLabel($key),
                rawValue: $value,
                rawUnit: $spec['unit'],
                session: $session,
            );
        }

        // A partial parse is a broken parse. If IBJA published at all it
        // published the whole table, so anything less than the gold spine means
        // we are reading the page wrong — better to report nothing than to stage
        // three rates and silently drop the rest.
        $gold = \count(array_filter($quotes, static fn (Quote $q): bool => $q->metal === 'gold'));
        return $gold >= 3 ? $quotes : [];
    }

    /**
     * The last published figures, read off the AM and PM history tables that
     * IBJA prints under its live rate panel.
     *
     *   <div id="tab-am"> … <div id="tab-pm"> …
     *     <tr><th></th><th>999</th><th>995</th><th>916</th><th>750</th>
     *         <th>585</th><th>Silver 999</th><th>Platinum 999</th></tr>
     *     <tr><td>08/12/2026</td><td>128966</td>…<td>157250</td><td>48320</td></tr>
     *
     * Preferred over the chart series because it carries EVERY purity IBJA
     * publishes — platinum included — so a morning before publication prices
     * the whole counter, not just gold and silver.
     *
     * Columns are matched by their header text, never by position: if IBJA ever
     * inserts a column, a positional parser would quietly read gold 916 as gold
     * 750 and nothing downstream could tell. An unrecognised header is skipped,
     * and a table without gold 999 and at least three gold columns is refused
     * outright.
     *
     * @return array{quotes:Quote[], published_on:string, session:string}|null
     */
    private static function parseHistoryTables(string $html): ?array
    {
        $am = self::parseHistoryTable($html, 'tab-am', 'AM');
        $pm = self::parseHistoryTable($html, 'tab-pm', 'PM');

        if ($am === null && $pm === null) {
            return null;
        }
        if ($am === null || $pm === null) {
            return $am ?? $pm;
        }

        // The newer publication wins; on the same day that is the PM close,
        // which is the figure the trade settles on.
        return $pm['published_on'] >= $am['published_on'] ? $pm : $am;
    }

    /**
     * One history table, read from the newest row down to the first row that
     * yields a usable set of figures.
     *
     * @return array{quotes:Quote[], published_on:string, session:string}|null
     */
    private static function parseHistoryTable(string $html, string $tabId, string $session): ?array
    {
        $table = self::tableInside($html, $tabId);
        if ($table === null) {
            return null;
        }

        if (!preg_match_all('#<tr[^>]*>(.*?)</tr>#is', $table, $rowMatches) || $rowMatches[1] === []) {
            return null;
        }
        $rows = $rowMatches[1];
        if (\count($rows) < 2) {
            return null;
        }

        $header = self::cells(array_shift($rows));
        $columns = self::historyColumns($header);
        if ($columns === []) {
            return null;
        }

        foreach ($rows as $row) {
            $cells = self::cells($row);

            // A data row must have exactly the header's columns. Columns are
            // matched by index into the header, so a row that is one cell short
            // (or one long) would shift every figure sideways — silver read as
            // platinum — and still look like a perfectly ordinary set of
            // numbers. Mismatched rows are skipped, not realigned by guesswork.
            if (\count($cells) !== \count($header) || \count($cells) < 2) {
                continue;
            }

            $date = self::historyDate($cells[0]);
            if ($date === null) {
                continue;               // a footnote row, or a date too old to use
            }

            $quotes = [];
            foreach ($columns as $index => $spec) {
                if (!isset($cells[$index])) {
                    continue;
                }
                $value = self::numeric($cells[$index]);
                if ($value === null) {
                    continue;
                }
                $quotes[] = new Quote(
                    metal: $spec['metal'],
                    fineness: $spec['fineness'],
                    label: $spec['label'],
                    rawValue: $value,
                    rawUnit: $spec['unit'],
                    session: self::CARRIED_SESSION,
                );
            }

            // Same gate as the live table: gold is the spine of this page, so a
            // row without the gold run is a row we are reading wrong.
            $gold = array_filter($quotes, static fn (Quote $q): bool => $q->metal === 'gold');
            $hasFine = array_filter($gold, static fn (Quote $q): bool => $q->fineness >= 0.999);
            if (\count($gold) >= 3 && $hasFine !== []) {
                return ['quotes' => $quotes, 'published_on' => $date, 'session' => $session];
            }
        }

        return null;
    }

    /** The first <table> inside <div id="…">, or null. */
    private static function tableInside(string $html, string $divId): ?string
    {
        if (preg_match('/<div[^>]*\bid\s*=\s*"' . preg_quote($divId, '/') . '"/i', $html, $m, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }
        $from = (int) $m[0][1];

        $start = stripos($html, '<table', $from);
        if ($start === false) {
            return null;
        }
        $end = stripos($html, '</table>', $start);
        if ($end === false) {
            return null;
        }

        // A table that starts a long way past the div is some other block on the
        // page, not this tab's — refuse rather than read the wrong one.
        if ($start - $from > 4000) {
            return null;
        }

        return substr($html, $start, $end - $start);
    }

    /**
     * Which purity each column holds, keyed by column index, read from the
     * header row. Unknown headers (and the date column) are left out.
     *
     * @param array<int,string> $header the header row's cells
     * @return array<int,array{metal:string,fineness:float,label:string,unit:string}>
     */
    private static function historyColumns(array $header): array
    {
        $known = [
            '999' => ['metal' => 'gold', 'fineness' => 0.999, 'label' => 'Gold 999', 'unit' => 'per_10g'],
            '995' => ['metal' => 'gold', 'fineness' => 0.995, 'label' => 'Gold 995', 'unit' => 'per_10g'],
            '916' => ['metal' => 'gold', 'fineness' => 0.916, 'label' => 'Gold 916', 'unit' => 'per_10g'],
            '750' => ['metal' => 'gold', 'fineness' => 0.750, 'label' => 'Gold 750', 'unit' => 'per_10g'],
            '585' => ['metal' => 'gold', 'fineness' => 0.585, 'label' => 'Gold 585', 'unit' => 'per_10g'],
            'gold 999' => ['metal' => 'gold', 'fineness' => 0.999, 'label' => 'Gold 999', 'unit' => 'per_10g'],
            'silver 999' => ['metal' => 'silver', 'fineness' => 0.999, 'label' => 'Silver 999', 'unit' => 'per_kg'],
            'platinum 999' => ['metal' => 'platinum', 'fineness' => 0.999, 'label' => 'Platinum 999', 'unit' => 'per_10g'],
        ];

        $columns = [];
        foreach ($header as $index => $cell) {
            $key = strtolower(trim(preg_replace('/\s+/', ' ', $cell) ?? ''));
            if (isset($known[$key])) {
                $columns[$index] = $known[$key];
            }
        }

        return $columns;
    }

    /** The text of each <th>/<td> in a row, tags and entities resolved. */
    private static function cells(string $row): array
    {
        if (preg_match_all('#<t[hd][^>]*>(.*?)</t[hd]>#is', $row, $m) === false) {
            return [];
        }
        return array_map(
            static fn (string $cell): string => trim(html_entity_decode(strip_tags($cell), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $m[1]
        );
    }

    /** A dd/mm/yyyy cell as Y-m-d, subject to the same age limits as the series. */
    private static function historyDate(string $cell): ?string
    {
        return self::usableDate(trim($cell));
    }

    /** A published figure as a positive number, thousands separators removed. */
    private static function numeric(string $cell): ?float
    {
        $raw = str_replace([',', ' ', "\u{00a0}", '₹'], '', $cell);
        if ($raw === '' || !is_numeric($raw)) {
            return null;
        }
        $value = (float) $raw;
        return $value > 0 ? $value : null;
    }

    /**
     * The last published figures, read off the two hidden inputs that feed
     * IBJA's own rate chart. The LAST resort: this series carries gold 999/916
     * and silver only, so platinum and the other gold purities have to be
     * derived from it. parseHistoryTables() is tried first because it carries
     * every purity IBJA publishes, platinum included.
     *
     * Deliberately as strict as the table parser: the inputs must decode to the
     * exact shape IBJA publishes, the series must be the same length as the
     * labels, the date must parse, and gold 999 must be there — gold is the
     * spine of the page, and a series without it means we are reading something
     * else. Anything short of that returns null and the caller reports an empty
     * run rather than inventing a rate.
     *
     * @return array{quotes:Quote[], published_on:string}|null  published_on = Y-m-d
     */
    private static function parseHistorySeries(string $html): ?array
    {
        $gold = self::hiddenJson($html, 'HdnGold');
        if ($gold === null) {
            return null;
        }

        $labels = $gold['labels'] ?? null;
        if (!\is_array($labels) || $labels === []) {
            return null;
        }

        $date = self::lastDate($labels);
        if ($date === null) {
            return null;
        }
        $last = \count($labels) - 1;

        $quotes = [];
        foreach ([['purity999', 0.999, 'Gold 999'], ['purity916', 0.916, 'Gold 916']] as [$key, $fineness, $label]) {
            $value = self::seriesValue($gold[$key] ?? null, $labels, $last);
            if ($value !== null) {
                $quotes[] = new Quote(
                    metal: 'gold',
                    fineness: $fineness,
                    label: $label,
                    rawValue: $value,
                    rawUnit: 'per_10g',
                    session: self::CARRIED_SESSION,
                );
            }
        }

        // no gold 999, no deal: every other gold purity is derived from it
        if ($quotes === [] || $quotes[0]->fineness < 0.999) {
            return null;
        }

        // Silver is a separate chart with its own labels; take its value for the
        // SAME date rather than its own last point, so a day when IBJA updated
        // gold but not silver cannot pair today's gold with an older silver.
        $silver = self::hiddenJson($html, 'HdnSilver');
        if ($silver !== null && \is_array($silver['labels'] ?? null)) {
            $idx = array_search($labels[$last], $silver['labels'], true);
            if (\is_int($idx)) {
                $value = self::seriesValue($silver['silverRate'] ?? null, $silver['labels'], $idx);
                if ($value !== null) {
                    $quotes[] = new Quote(
                        metal: 'silver',
                        fineness: 0.999,
                        label: 'Silver 999',
                        rawValue: $value,
                        rawUnit: 'per_kg',
                        session: self::CARRIED_SESSION,
                    );
                }
            }
        }

        return ['quotes' => $quotes, 'published_on' => $date];
    }

    /** The decoded JSON object behind <input id="…" value="…">, or null. */
    private static function hiddenJson(string $html, string $id): ?array
    {
        $pattern = '/<input[^>]*\bid\s*=\s*"' . preg_quote($id, '/') . '"[^>]*\bvalue\s*=\s*"([^"]*)"/i';
        if (preg_match($pattern, $html, $m) !== 1) {
            // ASP.NET writes the attributes in either order
            $pattern = '/<input[^>]*\bvalue\s*=\s*"([^"]*)"[^>]*\bid\s*=\s*"' . preg_quote($id, '/') . '"/i';
            if (preg_match($pattern, $html, $m) !== 1) {
                return null;
            }
        }

        $decoded = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (trim($decoded) === '') {
            return null;
        }

        $parsed = json_decode($decoded, true);
        return \is_array($parsed) ? $parsed : null;
    }

    /**
     * One point of a chart series, as a positive number — or null when the
     * series is the wrong shape, the wrong length, or the point is blank.
     * @param mixed $series
     * @param array<int,mixed> $labels
     */
    private static function seriesValue($series, array $labels, int $index): ?float
    {
        if (!\is_array($series) || \count($series) !== \count($labels) || !isset($series[$index])) {
            return null;
        }
        $raw = $series[$index];
        if (!is_numeric($raw)) {
            return null;
        }
        $value = (float) $raw;
        return $value > 0 ? $value : null;
    }

    /**
     * The newest label of a chart series as Y-m-d. IBJA writes dd/mm/yyyy.
     * A future date, or one more than a fortnight old, is refused: both mean the
     * series is not what we think it is.
     * @param array<int,mixed> $labels
     */
    private static function lastDate(array $labels): ?string
    {
        $label = end($labels);
        return \is_string($label) ? self::usableDate(trim($label)) : null;
    }

    /**
     * A dd/mm/yyyy date as Y-m-d, or null when it is not a date we may carry.
     *
     * The single place the age rule lives, for both the tables and the chart
     * series. A date in the future, or past MAX_CARRY_DAYS, is refused: the
     * first means we are misreading the page, the second that the figure is too
     * stale to price a counter with.
     */
    private static function usableDate(string $label): ?string
    {
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $label, $m) !== 1) {
            return null;
        }
        [, $d, $mo, $y] = $m;
        if (!checkdate((int) $mo, (int) $d, (int) $y)) {
            return null;
        }

        $date = sprintf('%04d-%02d-%02d', (int) $y, (int) $mo, (int) $d);
        $ageDays = (int) floor((strtotime('today') - (int) strtotime($date)) / 86400);
        if ($ageDays < 0 || $ageDays > self::MAX_CARRY_DAYS) {
            return null;
        }

        return $date;
    }

    /** The numeric content of <span id="…">…</span>, or null when absent/blank. */
    private static function spanValue(string $html, string $id): ?float
    {
        $raw = self::spanText($html, $id);
        if ($raw === null) {
            return null;
        }

        // strip thousands separators
        $raw = str_replace([',', ' ', "\u{00a0}"], '', $raw);
        if ($raw === '' || !is_numeric($raw)) {
            return null;
        }

        return (float) $raw;
    }

    /** The decoded, trimmed text of <span id="…">…</span>, or null when the span is absent. */
    private static function spanText(string $html, string $id): ?string
    {
        $pattern = '/<span[^>]*\bid\s*=\s*"' . preg_quote($id, '/') . '"[^>]*>([^<]*)<\/span>/i';
        if (preg_match($pattern, $html, $m) !== 1) {
            return null;
        }
        return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * IBJA's publication id. Two runs returning the same token means the source
     * has not published anything new — that is how a Sunday page showing
     * Saturday's numbers gets caught instead of being staged as "today's rate".
     */
    private static function token(string $html): ?string
    {
        if (preg_match('/id\s*=\s*"HdnRatesAvaliable"[^>]*value\s*=\s*"([^"]*)"/i', $html, $m) !== 1) {
            return null;
        }
        $decoded = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parsed = json_decode($decoded, true);
        if (\is_array($parsed) && isset($parsed[0]['ID'])) {
            return (string) $parsed[0]['ID'] . '/' . (string) ($parsed[0]['RateTime'] ?? '');
        }
        return substr($decoded, 0, 80) ?: null;
    }

    private static function prettyLabel(string $key): string
    {
        return trim(preg_replace('/(?<=[a-z])(?=\d)/', ' ', $key) ?? $key);
    }
}
