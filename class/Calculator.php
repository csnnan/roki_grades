<?php
namespace XoopsModules\Roki_grades;

/**
 * 純計分規則，不碰資料庫。分數、權重、節數一律以「百分之一」整數運算，
 * 避免 59.5 之類的邊界值受浮點誤差影響；四捨五入為 half-up。
 */
final class Calculator
{
    public const OK = 'ok';
    public const INCOMPLETE = 'incomplete';
    public const EXEMPT = 'exempt';

    /** "85.5" → 8550 */
    public static function units(string $decimal): int
    {
        if (!preg_match('/^(\d{1,6})(?:\.(\d{1,2}))?$/D', $decimal, $m)) { throw new \InvalidArgumentException('Invalid decimal'); }
        return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
    }

    /** 8550 → "85.5" */
    public static function text(?int $units): string
    {
        if ($units === null) { return ''; }
        return rtrim(rtrim(sprintf('%d.%02d', intdiv($units, 100), $units % 100), '0'), '.');
    }

    private static function average(array $pairs, int $places): int
    {
        $sum = 0;
        $weights = 0;
        foreach ($pairs as [$value, $weight]) { $sum += $value * $weight; $weights += $weight; }
        $step = 10 ** (2 - $places);
        return intdiv(2 * $sum + $weights * $step, 2 * $weights * $step) * $step;
    }

    /**
     * 科目學期成績。缺考以 0 分計；免計項目移除後由其餘項目按比例分攤；有空白則尚未完成。
     * @param array $components [['id'=>, 'weight'=>], ...]
     * @param array $cells      [component_id => ['score'=>?string, 'mark'=>string]]
     */
    public static function subject(array $components, array $cells, int $places): array
    {
        $pairs = [];
        foreach ($components as $component) {
            $weight = self::units((string)$component['weight']);
            if ($weight === 0) { continue; }
            $cell = $cells[$component['id']] ?? ['score' => null, 'mark' => ''];
            if ($cell['mark'] === 'excused') { continue; }
            if ($cell['mark'] === 'absent') { $pairs[] = [0, $weight]; continue; }
            if ($cell['score'] === null) { return ['state' => self::INCOMPLETE, 'value' => null]; }
            $pairs[] = [self::units((string)$cell['score']), $weight];
        }
        return $pairs ? ['state' => self::OK, 'value' => self::average($pairs, $places)]
            : ['state' => self::EXEMPT, 'value' => null];
    }

    /** 依節數加權；免計者不列入，任一未完成則整體未完成。 */
    public static function weighted(array $items, int $places): array
    {
        $pairs = [];
        foreach ($items as $item) {
            if ($item['state'] === self::EXEMPT) { continue; }
            if ($item['state'] !== self::OK) { return ['state' => self::INCOMPLETE, 'value' => null]; }
            $pairs[] = [$item['value'], $item['periods']];
        }
        return $pairs ? ['state' => self::OK, 'value' => self::average($pairs, $places)]
            : ['state' => self::EXEMPT, 'value' => null];
    }

    /** 考科的定期成績：筆試與多元依百分比計算，取到小數第二位；兩項任一空白即未完成。 */
    public static function exam(?array $written, ?array $diverse, int $percent): array
    {
        return self::subject([['id' => 0, 'weight' => $percent], ['id' => 1, 'weight' => 100 - $percent]], array_filter([$written, $diverse]), 2);
    }

    /** 計算結果轉回成績格，供下一層加權使用。 */
    public static function cell(array $result): array
    {
        return ['score' => $result['value'] === null ? null : self::text($result['value']), 'mark' => $result['state'] === self::EXEMPT ? 'excused' : ''];
    }

    /**
     * 加權總分與加權平均（皆取到小數第二位）。同一合併名稱的科目先依節數平均成一科；免計不列入，任一未完成則整體未完成。
     * @param array $items [科目編號 => ['state'=>,'value'=>,'periods'=>,'weight'=>倍數文字,'merge'=>合併名稱]]
     * @return array state、value（平均）、sum（總分）與 lines（逐科狀態、倍數與加權分數）
     */
    public static function total(array $items): array
    {
        $groups = $lines = $pairs = [];
        foreach ($items as $id => $item) { $groups[$item['merge'] === '' ? 's' . $id : 'm' . $item['merge']][$id] = $item; }
        $sum = 0;
        $complete = true;
        foreach ($groups as $group) {
            $first = reset($group);
            $weight = self::units((string)$first['weight']);
            $result = count($group) > 1 ? self::weighted($group, 2) : $first;
            $ok = $result['state'] === self::OK;
            $lines[] = ['keys' => array_keys($group), 'name' => $first['merge'], 'state' => $result['state'], 'value' => $result['value'], 'weight' => $weight,
                'weighted' => $ok ? intdiv($result['value'] * $weight + 50, 100) : null];
            if ($result['state'] === self::EXEMPT || $weight === 0) { continue; }
            if (!$ok) { $complete = false; continue; }
            $pairs[] = [$result['value'], $weight];
            $sum += $result['value'] * $weight;
        }
        if (!$complete) { return ['state' => self::INCOMPLETE, 'value' => null, 'lines' => $lines]; }
        return ($pairs ? ['state' => self::OK, 'value' => self::average($pairs, 2), 'sum' => intdiv($sum + 50, 100)] : ['state' => self::EXEMPT, 'value' => null]) + ['lines' => $lines];
    }

    /** 補考及格以及格分數登錄；不及格則與原成績擇優。原本已及格者不受影響。 */
    public static function makeup(int $original, ?int $makeup, int $pass): int
    {
        if ($makeup === null || $original >= $pass) { return $original; }
        return $makeup >= $pass ? $pass : max($original, $makeup);
    }

    public static function letter(?int $value): string
    {
        if ($value === null) { return ''; }
        foreach ([9000 => 'excellent', 8000 => 'good', 7000 => 'fair', 6000 => 'pass'] as $floor => $key) {
            if ($value >= $floor) { return $key; }
        }
        return 'fail';
    }
}
