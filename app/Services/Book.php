<?php

namespace App\Services;

use App\Http\Controllers\PlannerController;
use DOMDocument;
use ZipArchive;

class Book
{
    public static function xml($zip, $path)
    {
        $raw = $zip->getFromName($path, 2000001);
        if (! $raw || strlen($raw) > 2000000 || str_contains($raw, "\0") || stripos($raw, '<!DOCTYPE') !== false) {
            throw new Renewal('Hoja inválida o demasiado grande.');
        }
        $doc = new DOMDocument;
        if (! @$doc->loadXML($raw, LIBXML_NONET)) {
            throw new Renewal('Excel ilegible.');
        }

        return $doc;
    }

    public static function read($r)
    {
        $r->validate(['book' => 'required|file|extensions:xlsx|max:2048']);
        if (! class_exists(ZipArchive::class)) {
            throw new Renewal('Activa ZIP en PHP.');
        }
        $z = new ZipArchive;
        try{Security31::antivirus($r->file('book')->getRealPath());}catch(\Throwable){Security31::alert('Importación Excel rechazada.');throw new Renewal('Revisa el archivo o el antivirus.');}
        if ($z->open($r->file('book')->getRealPath()) !== true) {
            throw new Renewal('Usa un libro XLSX.');
        }
        $sum31=0;
        if($z->numFiles>500)throw new Renewal('Libro demasiado grande.');
        for($i31=0;$i31<$z->numFiles;$i31++){
            $meta31=$z->statIndex($i31);
            $sum31+=$meta31['size'];
            if($sum31>32000000||str_contains($meta31['name'],'..')||preg_match('/(vbaProject|embeddings|externalLinks)/i',$meta31['name']))throw new Renewal('Contenido no admitido en Excel.');
        }
        $shared = [];
        $list = [];
        if ($z->locateName('xl/sharedStrings.xml') !== false) {
            foreach (self::xml($z, 'xl/sharedStrings.xml')->getElementsByTagName('si') as $s) {
                $shared[] = $s->textContent;
            }
        }
        foreach (self::xml($z, 'xl/worksheets/sheet1.xml')->getElementsByTagName('row') as $i => $row) {
            if (! $i) {
                continue;
            }
            $cells = [];
            foreach ($row->getElementsByTagName('c') as $cell) {
                if ($cell->getElementsByTagName('f')->length) {
                    throw new Renewal('No se admiten fórmulas.');
                }
                $v = trim($cell->textContent);
                $col = preg_replace('/[0-9]/', '', $cell->getAttribute('r'));
                $cells[$col] = $cell->getAttribute('t') === 's' ? ($shared[$v] ?? '') : $v;
            }
            if (! array_filter($cells, 'strlen')) {
                continue;
            }
            $slot = $cells['A'] ?? '';
            $network = $cells['B'] ?? '';
            $body = $cells['C'] ?? '';
            if (is_numeric($slot) && $slot > 36525 && $slot < 73050) {
                $slot = gmdate('Y-m-d H:i', (int) round(($slot - 25569) * 1440) * 60);
            }
            if (count($list) >= 200 || ! in_array($network, PlannerController::NETWORKS, true) || ! $body || mb_strlen($body) > 5000 || ! preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d$/D', $slot) || (\DateTime::createFromFormat('Y-m-d H:i', $slot) ?: null)?->format('Y-m-d H:i') !== $slot) {
                throw new Renewal('Revisa la fila '.($i + 1).' y el límite de 200 publicaciones.');
            }
            $slot .= ':00';
            $list[] = compact('slot', 'network', 'body');
        }
        if (! $list) {
            throw new Renewal('El archivo no contiene publicaciones.');
        }

        return $list;
    }
}
