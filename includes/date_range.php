<?php
/**
 * Date Range Presets — Thai fiscal calendar aware
 *
 * Presets:
 *   'week'    → 7 วันล่าสุด (rolling)
 *   'month'   → 30 วันล่าสุด (rolling)
 *   'quarter' → ไตรมาสงบประมาณปัจจุบัน (Q1=ต.ค.-ธ.ค.)
 *   'fiscal'  → ปีงบประมาณปัจจุบัน (1 ต.ค. YY-1 → 30 ก.ย. YY)
 *   'custom'  → กำหนดเอง
 *
 * Thai fiscal year: BE = Christian + 543
 *   ถ้าวันนี้ >= 1 ต.ค. YYYY → ปีงบ = (YYYY+1) + 543
 *   ถ้าวันนี้ <  1 ต.ค. YYYY → ปีงบ = YYYY + 543
 */

if (!function_exists('ck_date_range')) {

    function ck_date_range(string $preset, ?string $refDate = null): array {
        $ref = $refDate ? strtotime($refDate) : time();
        $Y = (int)date('Y', $ref);
        $M = (int)date('n', $ref);
        $D = (int)date('j', $ref);

        switch ($preset) {
            case 'week':
                $to   = date('Y-m-d', $ref);
                $from = date('Y-m-d', strtotime('-6 days', $ref));
                return ck_date_range_wrap($from, $to, 'สัปดาห์ (7 วันล่าสุด)');

            case 'month':
                $to   = date('Y-m-d', $ref);
                $from = date('Y-m-d', strtotime('-29 days', $ref));
                return ck_date_range_wrap($from, $to, 'เดือน (30 วันล่าสุด)');

            case 'quarter':
                $fy = ck_fiscal_year_from_date($Y, $M);
                $qi = ck_fiscal_quarter_from_month($M);
                [$from, $to] = ck_fiscal_quarter_dates($fy - 543, $qi);
                return ck_date_range_wrap($from, $to, "ไตรมาส Q$qi/" . $fy);

            case 'fiscal':
                $fy = ck_fiscal_year_from_date($Y, $M);
                $from = ($fy - 543 - 1) . '-10-01';
                $to   = ($fy - 543)     . '-09-30';
                return ck_date_range_wrap($from, $to, "ปีงบประมาณ $fy");

            default:
                $to   = date('Y-m-d', $ref);
                $from = date('Y-m-d', strtotime('-29 days', $ref));
                return ck_date_range_wrap($from, $to, 'กำหนดเอง');
        }
    }

    function ck_date_range_wrap(string $from, string $to, string $label): array {
        return [
            'from'  => $from,
            'to'    => $to,
            'label' => $label,
        ];
    }

    /**
     * Thai fiscal year (พ.ศ.) that this date belongs to.
     * Fiscal year 2569 = 1 ต.ค. 2568 → 30 ก.ย. 2569
     * So if month >= 10, we're in fiscal_year = current + 1 (BE).
     */
    function ck_fiscal_year_from_date(int $year, int $month): int {
        return ($month >= 10) ? ($year + 1 + 543) : ($year + 543);
    }

    /**
     * Which fiscal quarter is this month in?
     *   Q1 = Oct/Nov/Dec  → months 10,11,12
     *   Q2 = Jan/Feb/Mar  → months  1, 2, 3
     *   Q3 = Apr/May/Jun  → months  4, 5, 6
     *   Q4 = Jul/Aug/Sep  → months  7, 8, 9
     */
    function ck_fiscal_quarter_from_month(int $month): int {
        return match (true) {
            $month >= 10           => 1,
            $month >=  1 && $month <=  3 => 2,
            $month >=  4 && $month <=  6 => 3,
            default                 => 4,
        };
    }

    /**
     * Given a fiscal year (as CE, not BE) and quarter (1..4), return [from, to]
     * FY as CE means the ending year (e.g. fy=2026 covers Oct 2025 → Sep 2026)
     */
    function ck_fiscal_quarter_dates(int $fy_ce, int $q): array {
        return match ($q) {
            1 => [($fy_ce - 1) . '-10-01', ($fy_ce - 1) . '-12-31'],
            2 => [$fy_ce . '-01-01',       $fy_ce . '-03-31'],
            3 => [$fy_ce . '-04-01',       $fy_ce . '-06-30'],
            4 => [$fy_ce . '-07-01',       $fy_ce . '-09-30'],
            default => [$fy_ce . '-10-01', $fy_ce . '-12-31'],
        };
    }

    /**
     * List of preset options for UI (label + preview range from today)
     */
    function ck_date_range_presets(): array {
        $t = time();
        $y = (int)date('Y', $t);
        $m = (int)date('n', $t);
        $fy = ck_fiscal_year_from_date($y, $m);
        $q  = ck_fiscal_quarter_from_month($m);

        return [
            [
                'key'   => 'week',
                'label' => '7 วันล่าสุด',
                'icon'  => 'today',
            ],
            [
                'key'   => 'month',
                'label' => '30 วันล่าสุด',
                'icon'  => 'calendar_month',
            ],
            [
                'key'   => 'quarter',
                'label' => "Q$q / $fy",
                'icon'  => 'view_quilt',
            ],
            [
                'key'   => 'fiscal',
                'label' => "ปีงบ $fy",
                'icon'  => 'calendar_view_month',
            ],
            [
                'key'   => 'custom',
                'label' => 'กำหนดเอง',
                'icon'  => 'edit_calendar',
            ],
        ];
    }

    function ck_date_valid(string $d): bool {
        return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
    }
}
