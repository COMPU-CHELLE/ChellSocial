<?php

namespace App\Services;

class Attention
{
    public static function stats($threads, $start, $end)
    {
        $inside = fn ($m) => $m['time'] >= $start && $m['time'] < $end;
        $groups = [];
        $agents = [];
        $total = ['in' => 0, 'out' => 0, 'waiting' => 0, 'leads' => 0, 'resolved' => 0, 'count' => 0, 'wait' => []];
        foreach ($threads as $t) {
            $all = $t['items']->reject(fn ($m) => ($m['mode'] ?? '') === 'note');
            $items = $all->filter($inside);
            if ($items->isEmpty()) {
                continue;
            }
            $net = $t['net'];
            $groups[$net] ??= ['in' => 0, 'out' => 0, 'wait' => []];
            $total['count']++;
            $total['resolved'] += (int) ($t['state'] === 'Resuelto');
            $total['leads'] += (int) ! empty($t['meta']['lead']);
            $total['waiting'] += (int) ($t['state'] !== 'Resuelto' && ! isset($items->last()['agent']));
            foreach ($items as $m) {
                $dir = isset($m['agent']) ? 'out' : 'in';
                $total[$dir]++;
                $groups[$net][$dir]++;
                if ($dir === 'out') {
                    $key = ! empty($m['imported']) ? 'Externa · '.$net : $m['agent'];
                    $agents[$key] = ($agents[$key] ?? 0) + 1;
                }
            }
            $first = $all->whereNull('agent')->first();
            if ($first && $inside($first)) {
                $reply = $items->where('mode', 'reply')->where('time', '>=', $first['time'])->first();
                if ($reply) {
                    $delta = ($reply['time'] - $first['time']) / 60;
                    $groups[$net]['wait'][] = $delta;
                    $total['wait'][] = $delta;
                }
            }
        }

        return compact('total', 'groups', 'agents');
    }
}
