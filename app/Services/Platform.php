<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Platform
{
    const NETS = ['Facebook', 'YouTube', 'TikTok', 'LinkedIn'];

    const PLANS = ['Local', 'Prueba', 'Profesional', 'Empresa'];

    public static function get(string $code): array
    {
        $v = DB::table('cs_platform')->where('code', $code)->value('payload');

        return $v === null ? [] : json_decode(Crypt::decryptString($v), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function put(string $code, #[\SensitiveParameter] array $data): void
    {
        DB::table('cs_platform')->upsert([['code' => $code, 'payload' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)), 'updated_at' => now()]], ['code'], ['payload', 'updated_at']);
    }

    public static function registration(): bool
    {
        return self::get('access')['open'] ?? (bool) config('studio.register');
    }

    public static function limits(string $plan): array
    {
        return self::get('plan.'.$plan) + ['seats' => 0, 'channels' => 0];
    }

    public static function networks(int $id): array
    {
        $list = DB::table('channels')->where('brand_id', $id)->pluck('network')->all();
        $page = DB::table('meta_pages')->where('brand_id', $id)->first();
        if ($page) {
            $list[] = 'Facebook';
        }
        if ($page?->instagram) {
            $list[] = 'Instagram';
        }
        if ((new Centro($id))->query('linkedin')->where('code', 'active')->exists()) {
            $list[] = 'LinkedIn';
        }

        return array_unique($list);
    }

    // Call inside the transaction holding the company row lock.
    public static function capacity(int $id, array $extra = [], bool $seat = false): void
    {
        $b = DB::table('brands')->where('id', $id)->first();
        if (! $b || $b->suspended || ($b->paid_until && $b->paid_until < now(BrandClock::zone($id))->toDateString())) {
            throw new Renewal('El plan está suspendido o vencido.');
        }
        $l = self::limits($b->plan);
        if ($seat && $l['seats'] && DB::table('brand_members')->where('brand_id', $id)->count() >= $l['seats']) {
            throw ValidationException::withMessages(['email' => 'Se alcanzó el límite de usuarios del plan.']);
        }
        if ($extra && $l['channels']) {
            $old = self::networks($id);
            if (array_diff($extra, $old) && count(array_unique(array_merge($old, $extra))) > $l['channels']) {
                throw new Renewal('El plan no tiene espacio para estas redes. Facebook e Instagram cuentan por separado.');
            }
        }
    }

    public static function member(int $id, int $uid, string $role, bool $global=false): void
    {
        DB::transaction(function () use ($id, $uid, $role, $global) {
            Renewal::lock($id);
            $key = ['brand_id' => $id, 'user_id' => $uid];
            $q = DB::table('brand_members')->where($key);
            $prior = $q->value('role');
            if($role!=='Retirar'&&$uid===(int)config('studio.superuser')){
                throw ValidationException::withMessages(['email'=>'El propietario tiene acceso global de Soporte. Usa otra cuenta para la empresa.']);
            }
            if(!$prior&&$role!=='Retirar'){
                DB::table('users')->where('id',$uid)->lockForUpdate()->first();
                if(!($global && Access28::support()) && DB::table('brand_members')->where('user_id',$uid)->where('brand_id','!=',$id)->exists())
                    throw ValidationException::withMessages(['email'=>'Esta cuenta ya tiene empresa. Usa un correo independiente.']);
            }
            if ($prior === 'Admin' && $role !== 'Admin' && DB::table('brand_members')->where(['brand_id' => $id, 'role' => 'Admin'])->count() <= 1) {
                throw ValidationException::withMessages(['email' => 'Conserva al menos un administrador en la empresa.']);
            }
            if ($role === 'Retirar') {
                $q->delete();

                return;
            }
            if (! $prior) {
                self::capacity($id, [], true);
            }
            $q->updateOrInsert($key,['role' => $role]);
        });
    }
}
