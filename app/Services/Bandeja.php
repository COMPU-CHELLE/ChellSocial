<?php

namespace App\Services;

use Carbon\CarbonImmutable as Day;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Bandeja extends Centro
{
    public static function mediaUrl($url){
        if(!is_string($url)||!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https')return null;
        $host=strtolower(parse_url($url,PHP_URL_HOST)??'');
        foreach(['fbcdn.net','fbsbx.com','cdninstagram.com','facebook.com','instagram.com'] as $domain)
            if($host===$domain||str_ends_with($host,'.'.$domain))return $url;
        return null;
    }
    public function meta()
    {
        return DB::table('meta_pages')->where('brand_id', $this->brand)->first();
    }

    public function client($page, $net)
    {
        $auth = $this->rows('auth')->get('meta');
        $token = ($auth['page'] ?? null) === $page->page ? $auth['token'] : SocialKeys::pageToken($page, $net);

        return (new MetaPublisher)->client($token)->timeout(5)->connectTimeout(3);
    }

    public function ingest($net, $type, $target, $contact, $name, $body, $at, $id, $account, $url = null,$photos=[],$sourcePost=null)
    {
        if (($body === null || $body === '') || ! $id || ! $target || ! $at) {
            return 0;
        }
        $time = Day::parse($at)->timestamp;
        $thread = hash('sha256', "$net|$account|$type|$target");
        $key = hash('sha256', "$thread|$id");

        if($sourcePost && $type==='Comentario'){
            $link=hash('sha256',$thread);
            if(!$this->query('origin')->where('code',$link)->exists())$this->put('origin',$link,['post'=>$sourcePost],true);
        }
        return $this->put('message', $key, compact('thread', 'net', 'type', 'target', 'contact', 'name', 'body', 'time', 'account', 'url','photos'), true);
    }

    private function messages($page, $net, $account)
    {
        $client = $this->client($page, $net)->timeout(12);
        $query = ['platform'=>$net==='Instagram'?'instagram':'messenger',
            'fields'=>'id,messages.limit(20){id,from,to,message,created_time,attachments{image_data,mime_type}}', 'limit'=>20];
        $path = $page->page.'/conversations';
        $response = $client->get($path,$query);
        if(!$response->successful() && in_array($response->status(),[400,403])){
            $query['fields']='id,messages.limit(20){id,from,to,message,created_time}';
            $response=$client->get($path,$query);
        }
        if (in_array($response->status(),[400,403],true) && in_array((int)$response->json('error.code'),[100,200,10],true)) {
            $query['fields']='id,messages.limit(20){id,from,message,created_time}';
            $response=$client->get($path,$query);
        }
        $data=$response->throw()->json('data');
        if (!is_array($data)) return 'Sin listado de mensajes.';
        $own=[(string)$page->page,(string)$page->instagram];
        $in=$out=0;
        foreach ($data as $conversation) {
            $messages=$conversation['messages']['data']??[];
            if (!is_array($messages)) continue;
            $peers=[];
            foreach ($messages as $m) {
                $sender=(string)($m['from']['id']??'');
                if (ctype_digit($sender)&&!in_array($sender,$own,true)) $peers[$sender]=$sender;
            }
            foreach ($messages as $m) {
                $sender=(string)($m['from']['id']??'');
                $photos=[];
                foreach(($m['attachments']['data']??[]) as $a){
                    $img=self::mediaUrl($a['image_data']['url']??$a['image_data']['preview_url']??null);
                    if($img)$photos[]=$img;
                }
                $body=$m['message']??null;
                if($photos&&!trim((string)$body))$body='[Imagen]';
                $date=$m['created_time']??null;
                $id=$m['id']??null;
                if (!ctype_digit($sender)||!is_string($body)||trim($body)===''||!is_string($date)||!$date||!is_scalar($id)||!$id) continue;
                try {$time=Day::parse($date)->timestamp;} catch (\Exception) {continue;}
                if (!in_array($sender,$own,true)) {
                    $in+=$this->ingest($net,'Mensaje',$sender,$sender,$m['from']['name']??$m['from']['username']??$sender,$body,$date,$id,$account,null,$photos);
                    continue;
                }
                $to=$m['to']['data']??[];
                if (!is_array($to)||count($to)>1||count($peers)>1) continue;
                $peer=(string)($to[0]['id']??(count($peers)===1?reset($peers):''));
                if (!ctype_digit($peer)||in_array($peer,$own,true)||($peers&&!isset($peers[$peer]))) continue;
                $thread=hash('sha256',"$net|$account|Mensaje|$peer");
                $out+=$this->put('message',hash('sha256',"$thread|$id"),[
                    'thread'=>$thread,'agent'=>$net,'mode'=>'reply','external'=>true,'imported'=>true,
                    'body'=>$body,'time'=>$time,'photos'=>$photos
                ],true);
            }
        }
        return "$in entradas nuevas de $net · $out respuestas importadas. Se omiten mensajes sin texto ni imagen compatible.";
    }

    private function mergeReplies($items)
    {
        // Match each recorded reply at most once. Notes are never candidates.
        $local=$items->filter(fn($m)=>($m['mode']??'')==='reply'&&empty($m['imported']))->all();
        $hidden=[];
        foreach ($items as $key=>$m) {
            if (empty($m['imported'])) continue;
            $best=null; $distance=121;
            foreach ($local as $k=>$saved) {
                $delta=abs($saved['time']-$m['time']);
                if ($delta<$distance && trim(str_replace("\r\n","\n",$saved['body']))===trim(str_replace("\r\n","\n",$m['body']))) {
                    $best=$k;$distance=$delta;
                }
            }
            if ($best!==null) {unset($local[$best]);$hidden[]=$key;}
        }
        return $items->except($hidden);
    }

    public function pull($net, $type, $postId)
    {
        $count = 0;
        $page = $this->meta();
        $ig = $net === 'Instagram';
        if ($type === 'Mensaje') {
            if (! $page || $net === 'YouTube' || ! ($account = $ig ? $page->instagram : $page->page)) {
                return 'Falta una conexión compatible.';
            }
            return $this->messages($page,$net,$account);
        } else {
            $post = $this->posts()->where('network', $net)->find($postId);
            if (! $post || ! $post->remote_id || ! $post->destination) {
                return 'Elige una publicación confirmada con identificador remoto.';
            }
            $account = $post->destination;
            $id = $post->remote_id;
            if ($net === 'YouTube') {
                $channel = VideoService::channel($this->brand, $net);
                if (! $channel || $channel->account !== $account) {
                    return 'La cuenta conectada cambió.';
                }
                $items = Http::withToken(ChannelAuth::token($channel))->withoutRedirecting()->timeout(7)->get('https://www.googleapis.com/youtube/v3/commentThreads', ['part' => 'snippet', 'videoId' => $id, 'textFormat' => 'plainText', 'maxResults' => 50])->throw()->json('items');
                foreach ($items ?? [] as $i) {
                    $m = $i['snippet']['topLevelComment'];
                    $s = $m['snippet'];
                    if (($s['authorChannelId']['value'] ?? null) === $account) {
                        continue;
                    }
                    $count += $this->ingest($net, $type, $m['id'], null, $s['authorDisplayName'], $s['textDisplay'], $s['publishedAt'], $m['id'], $account, 'https://www.youtube.com/watch?v='.rawurlencode($id).'&lc='.rawurlencode($m['id']),[],$postId);
                }
            } else {
                if (! $page || MetaPublisher::target($post, $page) !== $account || ! preg_match('/^[0-9_]+$/D', $id)) {
                    return 'Revisa la conexión de Meta.';
                }
                $items = $this->client($page, $net)->get($id.'/comments', ['fields' => $ig ? 'id,text,username,timestamp,from' : 'id,message,from,created_time', 'limit' => 50])->throw()->json('data');
                foreach ($items ?? [] as $m) {
                    if (($m['from']['id'] ?? null) === $account) {
                        continue;
                    }
                    $count += $this->ingest($net, $type, $m['id'], null, $m['username'] ?? $m['from']['name'] ?? 'Usuario', $m['text'] ?? $m['message'] ?? null, $m['timestamp'] ?? $m['created_time'] ?? null, $m['id'], $account,null,[],$postId);
                }
            }
        }

        return "$count entradas nuevas de $net. Se omiten duplicados y mensajes sin texto.";
    }

    public function threads()
    {
        $info = $this->rows('info');

        return $this->rows('message')->groupBy('thread')->map(function ($items, $key) use ($info) {
            $items = $this->mergeReplies($items)->sortBy(fn($item)=>2*$item['time']+(int)isset($item['agent']));
            $last = $items->whereNull('agent')->last();
            if (! $last) {
                return null;
            }
            $meta = $info[$key] ?? [];
            $state = ($meta['seen'] ?? 0) < $last['time'] ? 'Nuevo' : ($meta['state'] ?? 'Nuevo');
            $answer=$items->where('mode','reply')->last();
            if ($state==='Nuevo' && $answer && $answer['time']>=$last['time']) $state='En curso';
            $first=$items->whereNull('agent')->first()['time'];
            $reply = $items->where('mode', 'reply')->where('time','>=',$first)->first();

            return $last + ['items' => $items, 'meta' => $meta, 'state' => $state, 'minutes' => $reply ? max(0, round(($reply['time'] - $first) / 60)) : null];
        })->filter()->sortByDesc('time');
    }

    public function original(array $t)
    {
        if(($t['type']??'')!=='Comentario'||empty($t['account']))return null;
        $posts=$this->posts()->where('network',$t['net'])->where('destination',$t['account']);
        $link=$this->query('origin')->where('code',hash('sha256',$t['thread']))->first();
        if($link)return $posts->find($this->read($link)['post']);
        if($t['net']==='YouTube' && preg_match('~^https://www[.]youtube[.]com/watch[?]v=([a-zA-Z0-9_-]+)&lc=([^&]+)$~D',$t['url']??'',$m) && rawurldecode($m[2])===$t['target']){
            return $posts->where('remote_id',$m[1])->first();
        }
        return null;
    }

    public function send(array $t, string $body, ?string $photo=null)
    {
        $net = $t['net'];
        if($net==='YouTube'){
            if(!VideoService::enabled($net)||$photo!==null||trim($body)===''||!preg_match('/^[a-zA-Z0-9_-]{1,255}$/D',$t['target']??'')||!$this->original($t))return false;
            $ch=VideoService::channel($this->brand,$net);
            if(!$ch||$ch->account!==$t['account']||(json_decode($ch->options??'{}',true)['comments_scope']??false)!==true)return false;
            $res=Http::withToken(ChannelAuth::token($ch))->withoutRedirecting()->timeout(12)
                ->post('https://youtube.googleapis.com/youtube/v3/comments?part=snippet',['snippet'=>['parentId'=>$t['target'],'textOriginal'=>$body]]);
            return $res->successful() && filled($res->json('id'));
        }
        $page = $this->meta();
        $ig = $net === 'Instagram';
        $target = $t['target'];
        if (! config('delivery.live') || ! in_array($net, ['Instagram', 'Facebook']) || ! $page || ! $t['account'] || ($ig ? $page->instagram : $page->page) !== $t['account'] || ! preg_match('/^[0-9_]+$/D', $target)) {
            return false;
        }
        if ($t['type'] === 'Mensaje') {
            if (time() - $t['time'] >= 86400 || $t['time'] > time()) {
                return false;
            }
            $url = $page->page.'/messages';
            $payload = ['recipient' => ['id' => $target], 'message' => ['text' => $body]];
            if($photo)$payload['message']=['attachment'=>['type'=>'image','payload'=>['url'=>$photo]]];
            if (! $ig) {
                $payload['messaging_type'] = 'RESPONSE';
            }
        } elseif ($t['type'] === 'Comentario') {
            $url = $target.($ig ? '/replies' : '/comments');
            $payload = ['message' => $body];
        } else {
            return false;
        }
        $res = $this->client($page,$net)->post($url,$payload)->throw();

        return (bool) ($res->json('message_id') ?: $res->json('id'));
    }
}
