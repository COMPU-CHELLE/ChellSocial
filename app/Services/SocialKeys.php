<?php
namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class SocialKeys
{
    public static function read(int $brand, string $net): array
    {
        $v = DB::table('social_credentials')->where(['brand_id'=>$brand,'network'=>$net])->value('payload');
        if ($v !== null) {
            return json_decode(Crypt::decryptString($v), true, flags: JSON_THROW_ON_ERROR);
        }
        if(in_array($net,Platform::NETS,true) && ($global=Platform::get('oauth.'.$net))) return $global;
        $base = match ($net) {
            'YouTube'=>'studio.google', 'TikTok'=>'studio.tiktok', 'Facebook'=>'chell.meta', default=>null
        };
        return ['id'=>$base ? config($base.'_id') : null,'secret'=>$base ? config($base.'_secret') : null,
            'config'=>$net==='Facebook' ? config('chell.meta_config') : null];
    }

    public static function save(int $brand, string $net, #[\SensitiveParameter] array $data): void
    {
        DB::table('social_credentials')->upsert([['brand_id'=>$brand, 'network'=>$net,
            'payload'=>Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
            'created_at'=>now(), 'updated_at'=>now()]], ['brand_id','network'], ['payload','updated_at']);
    }

    public static function pageToken(object $page, string $net): string
    {
        if ($net==='Instagram') {
            $keys=self::read($page->brand_id,'Instagram');
            if (($keys['page']??null)===$page->page && ($keys['ig']??null)===$page->instagram && !empty($keys['secret'])) {
                return $keys['secret'];
            }
        }
        return Crypt::decryptString($page->secret);
    }
}
