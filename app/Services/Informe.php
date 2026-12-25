<?php

namespace App\Services;

use Illuminate\Support\Str;

class Informe
{
    public static function download($format, $d, $brand)
    {
        $ppt = $format === 'pptx';
        $data = [['Fecha local', 'Red', 'Contenido', ...array_values(Centro::FIELDS), 'Consulta API']];
        foreach ($d['rows'] as $r) {
            $row = [$r['slot'], $r['net'], $r['body']];
            foreach (Centro::FIELDS as $k => $l) {
                $row[] = $r[$k] ?? null;
            }
            $data[] = [...$row, $r['checked']];
        }
        if(isset($d['sheet'])) $data=$d['sheet'];
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($data) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($data as $row) {
                    fputcsv($out, array_map(fn ($s) => preg_match('/^[\s\p{C}]*[+=@-]/u', (string) $s) ? "'".$s : $s, $row), ';', '"', '');
                }
            }, 'ChellSocial.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        if (! class_exists(\ZipArchive::class)) {
            return back()->withErrors(['zip' => 'Activa ZIP en PHP o usa CSV y PDF.']);
        }
        $tmp = tempnam(sys_get_temp_dir(), 'cs');
        copy(resource_path('centro/'.($ppt ? 'resumen.pptx' : 'base.xlsx')), $tmp);
        $z = new \ZipArchive;
        abort_unless($z->open($tmp) === true, 500);
        $xml = fn ($s) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        if (! $ppt) {
            $path = 'xl/worksheets/sheet1.xml';
            $body = '<sheetData>';
            foreach ($data as $i => $row) {
                $body .= '<row r="'.($i + 1).'">';
                foreach ($row as $j => $v) {
                    $ref = chr(65 + $j).($i + 1);
                    $body .= '<c r="'.$ref.'" '.(is_numeric($v) && $j >= 3 ? 't="n"><v>'.$xml($v).'</v>' : 't="inlineStr"><is><t>'.$xml($v).'</t></is>').'</c>';
                }
                $body .= '</row>';
            }
            $src = preg_replace('/<dimension [^>]+\/>/', '', $z->getFromName($path));
            $z->addFromString($path, str_replace(['<sheetData></sheetData>', '<sheetData/>'], $body.'</sheetData>', $src));
        } else {
            $s = $d['total'];
            $lines = [['Publicaciones     '.$s['count'], 'Con medición completa     '.$s['samples'], 'Interacciones     '.($s['actions'] ?? '—'), 'Vistas     '.($s['views'] ?? '—'), 'Compartidos     '.($s['shares'] ?? '—')], [], [], []];
            foreach ($d['groups'] as $n => $v) {
                $lines[1][] = "$n     ·     ".$v['count'].' publicaciones     /     '.($v['actions'] ?? '—').' interacciones';
            }
            foreach ($d['top'] as $v) {
                $lines[2][] = $v['actions'].'   ·   '.$v['net'].'     '.Str::limit(Str::squish($v['body']), 49);
            }
            foreach ($d['audience'] as $n => $v) {
                $lines[3][] = $n.'     ·     '.reset($v).' → '.end($v).' seguidores';
            }
            foreach ($lines as $i => $list) {
                $path = 'ppt/slides/slide'.($i + 1).'.xml';
                $map = ['{{brand}}' => $xml(Str::limit($brand, 50)), '{{range}}' => $d['from'].'   —   '.$d['to'].'     /     '.($d['net'] ?: 'Todas las redes')];
                for ($j = 0; $j < 5; $j++) {
                    $map['{{r'.$j.'}}'] = $xml($list[$j] ?? (! $list && ! $j ? 'Sin datos disponibles' : ''));
                }
                $z->addFromString($path, strtr($z->getFromName($path), $map));
            }
        }
        $z->close();

        return response()->download($tmp,'ChellSocial.'.$format)->deleteFileAfterSend();
    }
}
