<?php

namespace App\Http\Controllers;

use App\Services\Bandeja;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function tone()
    {
        return response(base64_decode(file_get_contents(resource_path('views/pro/tone.blade.php'))), 200, ['Content-Type' => 'audio/wav', 'Cache-Control' => 'private, max-age=86400']);
    }

    private function role($brand)
    {
        return DB::table('brand_members')->where(['brand_id' => $brand, 'user_id' => auth()->id()])->value('role');
    }

    public function avatar(int $brand, string $key)
    {
        abort_unless($this->role($brand) === 'Admin', 403);
        $box = new Bandeja($brand);
        $t = $box->threads()->get($key);
        $page = $box->meta();
        abort_unless($page && $t && $t['type'] === 'Mensaje' && ctype_digit((string) $t['target']) && in_array($t['net'], ['Instagram', 'Facebook']) && $t['account'] === ($t['net'] === 'Instagram' ? $page->instagram : $page->page), 404);
        $src = Cache::remember("cs:avatar:$brand:$key", 1800, function () use ($box, $page, $t) {
            try {
                $field = 'profile_pic';

                return Bandeja::mediaUrl($box->client($page, $t['net'])->get($t['target'], ['fields' => $field])->json($field)) ?: '';
            } catch (\Throwable) {
                return '';
            }
        });
        abort_unless($src, 404);

        return redirect()->away($src)->header('Cache-Control', 'private, no-store');
    }

    public function photo(int $brand, string $id)
    {
        abort_unless(request()->routeIs('pro.photo') || in_array($this->role($brand), ['Admin', 'Editor']), 403);
        $disk = Storage::disk('local');
        $path = "brands/$brand/inbox/$id";
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
