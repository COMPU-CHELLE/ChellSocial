<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class DeliveryOverview
{
    public const GROUPS = [
        'queue' => ['En espera', ['En cola', 'Esperando', 'Enviando', 'Procesando']],
        'sent' => ['Publicadas', ['Publicada']],
        'review' => ['Por revisar', ['Fallida', 'Revisar']],
        'test' => ['Simulaciones', ['Simular', 'Simulada']],
        'local' => ['Sin autorización', []],
        'other' => ['Otros estados', []],
    ];

    public static function load($request, $brand, $today, $networks)
    {
        $request->validate(['range' => 'nullable|in:hoy,semana,todo', 'bucket' => ['nullable', Rule::in(array_keys(self::GROUPS))], 'needle' => 'nullable|string|max:90', 'entregas' => 'nullable|integer|min:1']);
        $range = $request->input('range') ?: 'todo';
        $filter = $request->input('bucket');
        $q = DB::table('social_posts')->where('brand_id', $brand)
            ->where(fn ($x) => $x->whereNotNull('delivery')->orWhere('state', 'Planificada'));
        if ($range !== 'todo') {
            $q->where('slot', '>=', ($range === 'hoy' ? $today : $today->subDays(6))->startOfDay()->toDateTimeString())
                ->where('slot', '<', $today->addDay()->startOfDay()->toDateTimeString());
        }
        if ($request->filled('network')) {
            $q->where('network', $request->input('network'));
        }
        if ($request->filled('needle')) {
            $s = $request->input('needle');
            $q->where(function ($x) use ($s) {
                $x->where('body', 'like', "%$s%")->orWhere('headline', 'like', "%$s%");
                if (ctype_digit(ltrim($s, '#'))) {
                    $x->orWhere('id', (int) ltrim($s, '#'));
                }
            });
        }
        $counts = array_fill_keys(array_keys(self::GROUPS), 0);
        foreach ((clone $q)->selectRaw('delivery, count(*) as qty')->groupBy('delivery')->get() as $row) {
            $group = is_null($row->delivery) ? 'local' : 'other';
            foreach (self::GROUPS as $k => [$name,$values]) {
                if (in_array($row->delivery, $values, true)) {
                    $group = $k;
                }
            }
            $counts[$group] += $row->qty;
        }
        if ($filter === 'local') {
            $q->whereNull('delivery');
        } elseif ($filter === 'other') {
            $q->whereNotNull('delivery')->whereNotIn('delivery', array_merge(...array_column(self::GROUPS, 1)));
        } elseif ($filter) {
            $q->whereIn('delivery', self::GROUPS[$filter][1]);
        }
        $rows = $q->orderByDesc('slot')->orderByDesc('id')->paginate(15, ['*'], 'entregas')->withQueryString();

        return compact('range','counts','rows','filter');
    }
}
