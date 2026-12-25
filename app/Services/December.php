<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class December
{
    const NETS = ['Instagram', 'Facebook', 'TikTok', 'YouTube'];

    public function source(): array
    {
        $rows = json_decode(file_get_contents(resource_path('diciembre/agenda.json')), true, flags: JSON_THROW_ON_ERROR);
        if (count($rows) !== 20) {
            throw new RuntimeException('Calendario incompleto.');
        }

        return $rows;
    }

    public function copy(int $brand): array
    {
        $disk = Storage::disk('local');
        $created = [];
        try {
            return DB::transaction(function () use ($brand, $disk, &$created) {
                $owner = DB::table('brands')->where('id', $brand)->lockForUpdate()->first();
                if (! $owner || ! $owner->campaign_imported_at) {
                    throw new RuntimeException('Falta la campaña original de Instagram. Importa primero con chell:campana.');
                }
                $count = 0;
                $skipped = 0;
                $occupied = [];
                foreach ($this->source() as $item) {
                    $piece = $item['piece'];
                    $slot = $item['slot'];
                    $origin = DB::table('social_posts')->where(['brand_id' => $brand, 'network' => 'Instagram', 'slot' => $slot])->lockForUpdate()->first();
                    if ($origin && in_array($origin->delivery, ['Publicada', 'En cola', 'Esperando', 'Procesando', 'Enviando', 'Revisar'])) {
                        throw new RuntimeException('Revisa las entregas de Instagram en ChellSocial antes de duplicar la campaña.');
                    }if (! $origin || ! $origin->image || ! $disk->exists($origin->image) || $origin->body !== $item['text'] || hash_file('sha256', $disk->path($origin->image)) !== $item['hash']) {
                        throw new RuntimeException("La pieza original $piece falta o cambió. No se realizó la réplica.");
                    }
                    if (! $origin->dec_piece) {
                        DB::table('social_posts')->where('id', $origin->id)->update(['dec_piece' => $piece]);
                    }
                    $video = null;
                    foreach (array_slice(self::NETS, 1) as $net) {
                        $key = ['brand_id' => $brand, 'network' => $net];
                        $linked = DB::table('social_posts')->where($key)->where('dec_piece', $piece)->first();
                        if ($linked) {
                            $video ??= $linked->video_id;
                            $skipped++;

                            continue;
                        }
                        if (DB::table('social_posts')->where($key)->where('slot', $slot)->exists()) {
                            $occupied[] = "$net $slot";

                            continue;
                        }
                        $row = $key + ['slot' => $slot, 'dec_piece' => $piece, 'body' => $origin->body, 'state' => 'Planificada', 'created_at' => now(), 'updated_at' => now()];
                        if ($net === 'Facebook') {
                            $path = "brands/$brand/".Str::uuid().'.png';
                            (new Pro($brand))->quota($disk->size($origin->image));
                            if (! $disk->copy($origin->image, $path)) {
                                throw new RuntimeException('No se pudo copiar la imagen.');
                            }
                            $created[] = $path;
                            $row['image'] = $path;
                        } else {
                            if (! $video) {
                                $src = resource_path(sprintf('diciembre/%02d.mp4', $piece));
                                if (! is_file($src) || hash_file('sha256', $src) !== $item['videoHash']) {
                                    throw new RuntimeException("Video $piece incompleto.");
                                }
                                $path = "brands/$brand/".Str::uuid().'.mp4';
                                (new Pro($brand))->quota(filesize($src));
                                if (! $disk->put($path, file_get_contents($src))) {
                                    throw new RuntimeException('No se pudo guardar el video.');
                                }
                                $created[] = $path;
                                $video = DB::table('brand_files')->insertGetId(['brand_id' => $brand, 'name' => sprintf('%02d · %s.mp4', $piece, $item['title']), 'video' => true, 'path' => $path, 'created_at' => now(), 'updated_at' => now()]);
                            }
                            $row['video_id'] = $video;
                            $row['headline'] = $item['title'];
                        }
                        DB::table('social_posts')->insert($row);
                        $count++;
                    }
                }

                return [$count, $skipped, $occupied];
            });
        } catch (Throwable $ex) {
            foreach ($created as $path) {
                $disk->delete($path);
            }throw $ex;
        }
    }

    public function stats($rows, string $zone = MetaPublisher::TZ): array
    {
        $summary = [];
        $now = now($zone)->format('Y-m-d H:i:s');
        foreach (self::NETS as $net) {
            $s = ['total' => 0, 'due' => 0, 'published' => 0, 'ontime' => 0, 'timed' => 0, 'failed' => 0, 'samples' => 0, 'interactions' => 0];
            foreach ($rows->where('network', $net) as $p) {
                $s['total']++;
                if ($p->slot > $now) {
                    continue;
                }
                $s['due']++;
                $ig = $net === 'Instagram';
                $report = json_decode($p->dec_report ?? '{}', true);
                $state = $p->delivery ?? ($ig ? ($report['status'] ?? null) : null);
                if ($state === 'Fallida' || $state === 'Revisar') {
                    $s['failed']++;
                }
                if ($state !== 'Publicada') {
                    continue;
                }
                $s['published']++;
                $stamp = $report['actual'] ?? null;
                if (! $stamp && $p->sent_at) {
                    $stamp = CarbonImmutable::parse($p->sent_at, 'UTC')->setTimezone($zone)->format('Y-m-d H:i');
                }
                if ($stamp) {
                    $s['timed']++;
                    if (abs(strtotime($stamp) - strtotime($p->slot)) <= 300) {
                        $s['ontime']++;
                    }
                }
                $values = $report + (json_decode($p->metrics ?? '{}', true));
                if (isset($values['likes'],$values['comments'])) {
                    $s['samples']++;
                    $s['interactions'] += (int) $values['likes'] + (int) $values['comments'];
                }
            }
            $summary[$net] = $s;
        }

        return $summary;
    }
}
