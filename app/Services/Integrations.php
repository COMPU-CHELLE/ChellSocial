<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class Integrations
{
    const SERVERS = ['smtp.hostinger.com', 'smtp.gmail.com', 'smtp.office365.com', 'smtp.titan.email'];

    const AI = ['OpenAI' => ['chell.key', 'chell.model'], 'Claude' => ['chell.claude_key', 'chell.claude_model']];

    public static function apply(): void
    {
        $settings = Platform::get('services.smtp');
        if ($settings) {
            config(['mail.default' => 'smtp', 'mail.mailers.smtp' => self::mailer($settings), 'mail.from' => ['address' => $settings['from'], 'name' => $settings['name']]]);
        }
        foreach (self::AI as $provider => [$key,$model]) {
            if ($s = Platform::get('services.'.$provider)) {
                config([$key => $s['key'], $model => $s['model']]);
            }
        }
    }

    public static function mailer(#[\SensitiveParameter] array $s): array
    {
        return ['transport' => 'smtp', 'host' => $s['host'], 'port' => (int) $s['port'], 'scheme' => $s['port'] == 465 ? 'smtps' : 'smtp', 'require_tls' => true, 'username' => $s['username'], 'password' => $s['password'], 'timeout' => 10, 'local_domain' => parse_url(config('app.url'), PHP_URL_HOST)];
    }

    public static function manage(Request $r)
    {
        $secret = $r->input('password');
        $r->request->remove('password');
        $args = $r->validate(['service' => ['required', Rule::in(['smtp', ...array_keys(self::AI)])], 'operation' => 'required|in:save,reset,check']);
        $type = $args['service'];
        $code = 'services.'.$type;
        if ($args['operation'] === 'reset') {
            DB::table('cs_platform')->where('code', $code)->delete();

            return back()->with('notice', 'Configuración del panel eliminada. Se aplicará la del servidor.');
        }
        if ($type === 'smtp') {
            $v = $r->validate(['host' => ['required', Rule::in(self::SERVERS)], 'port' => 'required|in:465,587', 'username' => 'required|email|max:254', 'from' => 'required|email|max:254', 'name' => 'required|string|max:90|not_regex:/[\\r\\n]/']);
            $old = Platform::get($code);
            if (! $secret && ($old['host'] ?? null) === $v['host'] && ($old['username'] ?? null) === $v['username']) {
                $secret = $old['password'];
            }
            if (! is_string($secret) || trim($secret) === '' || strlen($secret) > 1024) {
                throw new Renewal('Escribe la contraseña SMTP para ese servidor y esa cuenta.');
            }
            $v['password'] = $secret;
            try {
                $transport = app('mail.manager')->createSymfonyTransport(self::mailer($v));
                $transport->start();
                $transport->stop();
            } catch (\Throwable) {
                throw new Renewal('No se pudo iniciar sesión SMTP. Revisa servidor, puerto, correo y contraseña. La configuración anterior se conserva.');
            }
            if ($args['operation'] === 'save') {
                Platform::put($code, $v);
            }

            return back()->with('notice', $args['operation'] === 'save' ? 'SMTP comprobado y guardado. Sin envíos.' : 'Conexión SMTP comprobada. Sin guardar ni enviar correo.');
        }
        [$key,$model] = self::AI[$type];
        if ($args['operation'] === 'check') {
            if (! Writer::ready($type)) {
                throw new Renewal('Primero guarda la clave y el modelo.');
            }
            try {
                $text = Writer::text($type, ['instructions' => 'Responde solo OK', 'input' => 'Prueba de conexión', 'max_output_tokens' => 64]);
            } catch (\Throwable) {
                $text = null;
            }
            if (! $text) {
                throw new Renewal('El proveedor no devolvió texto. Comprueba la clave, el modelo y el saldo.');
            }

            return back()->with('notice', $type.' respondió a la prueba.');
        }
        $v = $r->validate(['model' => ['required', 'string', 'regex:/^[a-zA-Z0-9._:-]{1,128}$/D']]);
        $secret = $secret ?: (Platform::get($code)['key'] ?? null);
        if (! is_string($secret) || ! preg_match('/^[!-~]{8,1024}$/D', $secret)) {
            throw new Renewal('Ingresa una clave válida del proveedor.');
        }
        Platform::put($code, ['key' => $secret, 'model' => $v['model']]);

        return back()->with('notice', $type.' guardado. Puedes comprobar el modelo desde Administración.');
    }

    public static function reason(\Throwable $e): string
    {
        if ($e instanceof ConnectionException) {
            return 'Conexión fallida o tiempo agotado';
        }
        if (! $e instanceof RequestException) {
            return 'No se pudo completar la lectura. Revisa la cuenta y el acceso.';
        }
        $res = $e->response;
        $code = (int) $res->json('error.code');
        $sub = (int) $res->json('error.error_subcode');
        $hint = match ($code) {
            190 => 'Credencial rechazada. Reautoriza la bandeja de Meta.',
            10,200 => 'Acceso denegado. Revisa permisos de la bandeja y de la cuenta profesional.',
            100 => 'Revisa el identificador, los campos solicitados y la disponibilidad del contenido.',
            4,17,32,613 => 'Límite de consultas. Espera el próximo ciclo.',
            default => $res->status() >= 500 ? 'Servicio no disponible temporalmente.' : 'La plataforma rechazó la consulta.'
        };

        return 'HTTP '.$res->status().($code ? ' · código '.$code : '').($sub ? ' · subcódigo '.$sub : '').' · '.$hint;
    }
}
