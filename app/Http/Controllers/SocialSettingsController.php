<?php

namespace App\Http\Controllers;
use App\Services\Platform;

use App\Services\BrandClock;
use App\Services\December;
use App\Services\MetaPublisher;
use App\Services\Renewal;
use App\Services\SocialKeys;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SocialSettingsController extends Controller
{
    private function guard(int $brand): void
    {
        abort_unless(DB::table('brand_members')->where(['brand_id' => $brand, 'role' => 'Admin', 'user_id' => auth()->id()])->exists(), 403);
    }

    public function save(Request $r, int $brand, string $net, MetaPublisher $meta)
    {
        $this->guard($brand);
        abort_unless(in_array($net, ['Facebook', 'Instagram', 'TikTok', 'YouTube'], true), 404);
        abort_if($r->input('mode')==='app' || $r->filled('page_token') || ($net==='Facebook' && $r->input('mode')==='page'),403);
        if ($r->input('mode') === 'probe') {
            abort_unless(in_array($net, ['Facebook', 'Instagram'], true), 404);
            $fail = fn ($msg) => back()->withErrors(['social' => $net.' · '.$msg]);
            try {
                $record = DB::table('meta_pages')->where('brand_id', $brand)->first();
                if (! $record || ! $record->page || ($net === 'Instagram' && ! $record->instagram)) {
                    return $fail('Falta vincular la cuenta.');
                }
                $client = $meta->client(SocialKeys::pageToken($record, $net))->timeout(12);
                $steps = [['me', 'id,name', $record->page, 'página']];
                if ($net === 'Instagram') {
                    $steps[] = [$record->page, 'instagram_business_account', ''.$record->instagram, 'vínculo'];
                    $steps[] = [$record->instagram, 'id,username', $record->instagram, 'perfil'];
                }
                foreach ($steps as [$endpoint,$fields,$expected,$stage]) {
                    $response = $client->get($endpoint, ['fields' => $fields]);
                    if (! $response->successful() || $response->json('error')) {
                        $code = (int) $response->json('error.code');
                        $sub = (int) $response->json('error.error_subcode');
                        $hint = match ($code) {
                            190 => 'Meta rechazó la credencial. Revisa su vigencia y autorización.',
                            10,200 => 'Revisa los permisos concedidos a la aplicación.',
                            default => 'Meta no confirmó el acceso. Comprueba la conexión y los permisos.'
                        };

                        return $fail($hint.' Consulta de '.$stage.' · HTTP '.$response->status().' · Meta '.$code.($sub ? ' / '.$sub : ''));
                    }
                    $actual = $response->json($stage === 'vínculo' ? 'instagram_business_account.id' : 'id');
                    if (! is_string($actual) || $actual !== (string) $expected) {
                        return $fail('Meta no confirmó el identificador esperado en la consulta de '.$stage.'. Revisa el vínculo y los permisos.');
                    }
                }

                return back()->with('notice', $net.' · Meta confirmó acceso de lectura a la cuenta vinculada. Sin envíos. No se verificaron la caducidad ni el permiso de publicación.');
            } catch (DecryptException) {
                return $fail('No se pudo descifrar la credencial. Comprueba la clave original de Laravel sin regenerarla.');
            } catch (ConnectionException) {
                return $fail('No se pudo contactar con Meta. Reintenta en unos minutos.');
            } catch (\Throwable) {
                return $fail('No se completó la consulta. Revisa la configuración del servidor.');
            }
        }
        $bad = fn ($msg) => back()->withErrors(['social' => $msg]);
        $token=null;
        $mode=$r->input('mode');
        try {
            if ($net!=='Instagram' || $mode !== 'page') {
                return $bad('Opción inválida.');
            }
            $old = DB::table('meta_pages')->where('brand_id', $brand)->first();
            if ($net === 'Instagram') {
                if (! $old) {
                    return $bad('Vincula primero la página de Facebook de esta empresa.');
                }
                $page = $old->page;
                if (! $token) {
                    $token = Crypt::decryptString($old->secret);
                }
            }
            if (! is_string($page) || ! ctype_digit($page) || ! is_string($token) || strlen($token) > 8192 || ! $token) {
                return $bad('Comprueba el ID y el token de página.');
            }
            $api = $meta->client($token);
            $me = $api->get('me', ['fields' => 'id,name']);
            if (! $me->successful() || $me->json('id') !== $page || ! $me->json('name')) {
                return $bad('Meta no confirmó la página. Usa un token de página y comprueba su ID.');
            }
            $ig = null;
            if ($net === 'Facebook' && $old?->instagram && $old->page === $page && Renewal::jobs($brand, 'Instagram')->exists()) {
                if ($api->get($page, ['fields' => 'instagram_business_account'])->json('instagram_business_account.id') !== $old->instagram) {
                    return $bad('El token no confirmó la cuenta de Instagram con envíos pendientes.');
                }
            }
            if ($net === 'Instagram') {
                $ig = $api->get($page, ['fields' => 'instagram_business_account'])->json('instagram_business_account.id');
                if (! is_string($ig) || ! ctype_digit($ig)) {
                    return $bad('No se detectó Instagram profesional. Comprueba la vinculación con la página y el permiso instagram_basic.');
                }
                $profile = $api->get($ig, ['fields' => 'id,username']);
                if (! $profile->successful() || $profile->json('id') !== $ig) {
                    return $bad('Meta detectó Instagram pero no permitió consultar el perfil.');
                }
            }
            DB::transaction(function () use ($brand, $net, $page, $me, $token, $ig, $old) {
                DB::table('brands')->where('id', $brand)->lockForUpdate()->first();
                $current = DB::table('meta_pages')->where('brand_id', $brand)->lockForUpdate()->first();
                if ($old?->page !== $current?->page || $old?->secret !== $current?->secret) {
                    throw new RuntimeException;
                }
                $pending = DB::table('social_posts')->where('brand_id', $brand)->whereIn('delivery', ['En cola', 'Enviando', 'Esperando', 'Procesando']);
                if ($net === 'Instagram') {
                    Renewal::check($brand, 'Instagram', $current?->instagram, $ig);
                    if (! $current || ($current->instagram !== $ig && $pending->where('network', 'Instagram')->exists())) {
                        throw new RuntimeException;
                    }
                    Platform::capacity($brand,['Instagram']);
                    SocialKeys::save($brand, 'Instagram', ['page' => $page, 'ig' => $ig, 'secret' => $token]);
                    DB::table('meta_pages')->where('brand_id', $brand)->update(['instagram' => $ig, 'updated_at' => now()]);
                } else {
                    if ($current && $current->page === $page) {
                        Renewal::check($brand, 'Facebook', $current->page, $page);
                        Renewal::check($brand, 'Instagram', $current->instagram, $current->instagram);
                        DB::table('meta_pages')->where(['brand_id' => $brand, 'page' => $page])->update([
                            'secret' => Crypt::encryptString($token), 'updated_at' => now(),
                        ]);

                        return;
                    }
                    if ($pending->whereIn('network', ['Facebook', 'Instagram'])->exists()) {
                        throw new RuntimeException;
                    }
                    DB::table('meta_pages')->updateOrInsert(['brand_id' => $brand], ['page' => $page, 'name' => $me->json('name'),
                        'instagram' => $current?->page === $page ? $current?->instagram : null, 'secret' => Crypt::encryptString($token), 'updated_at' => now(), 'created_at' => $current?->created_at ?? now()]);
                    if ($current?->page !== $page) {
                        DB::table('social_credentials')->where(['brand_id' => $brand, 'network' => 'Instagram'])->delete();
                    }
                }
            });

            return back()->with('notice', $net === 'Instagram' ? 'Instagram vinculado · @'.$profile->json('username').'. Publicación aún sin probar.' : 'Token de Facebook verificado y guardado. La cola se conserva.');
        } catch (\Throwable) {
            return $bad('No se guardó la conexión. Revisa permisos, credenciales y envíos activos. No se modificaron los destinos.');
        }
    }

    public function campaign(Request $r, int $brand, MetaPublisher $meta)
    {
        $this->guard($brand);
        $r->validate(['mode' => 'required|in:check,first,all']);
        $live = $r->mode !== 'check';
        if ($live) {
            $r->validate(['confirm' => 'accepted', 'destination' => 'required|string']);
        }

        return DB::transaction(function () use ($r, $brand, $meta, $live) {
            $page = DB::table('meta_pages')->where('brand_id', $brand)->lockForUpdate()->first();
            if ($live && (! config('delivery.live') || ! $page?->instagram || $page->instagram !== $r->destination)) {
                return back()->withErrors(['ig' => 'Comprueba el modo real y el perfil de Instagram.']);
            }
            $source = collect((new December)->source())->keyBy('piece');
            $rows = DB::table('social_posts')->where(['brand_id' => $brand, 'network' => 'Instagram'])->whereNotNull('dec_piece')
                ->whereIn('state', ['Borrador', 'Planificada'])->whereNull('delivery')->whereNull('sent_at')->whereNull('remote_id')
                ->whereNull('nonce')->whereNull('container_id')->where('slot', '>', now(BrandClock::zone($brand)))->orderBy('slot')->lockForUpdate()->get();
            $count = 0;
            $skip = [];
            foreach ($rows as $p) {
                if ($r->mode === 'first' && (string) $p->id !== $r->input('first')) {
                    continue;
                }
                $src = $source->get($p->dec_piece);
                $history = json_decode($p->dec_report ?? '{}', true);
                if (! $src || ! is_array($history) || ($history['status'] ?? 'Pendiente') !== 'Pendiente' || ! empty($history['actual'])
                    || $src['slot'] !== $p->slot || $src['text'] !== $p->body || $meta->check($p, $live)
                    || hash_file('sha256', Storage::disk('local')->path($p->image)) !== $src['hash']) {
                    $skip[] = $p->dec_piece;

                    continue;
                }
                if ($live) {
                    DB::table('social_posts')->where('id', $p->id)->whereNull('delivery')->update([
                        'state' => 'Planificada', 'delivery' => 'En cola', 'destination' => $page->instagram, 'nonce' => Str::random(42),
                        'updated_at' => now(), 'result' => 'Campaña de diciembre · Instagram']);
                }
                $count++;
            }

            return back()->with('notice',"Instagram · $count ".($live ? 'en cola. Consulta Envíos.' : 'imágenes comprobadas localmente. Sin envíos.').($skip ? ' Revisa las piezas '.implode(', ',$skip) : ''));
        });
    }
}
