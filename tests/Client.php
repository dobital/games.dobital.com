<?php
declare(strict_types=1);

// Kleiner Browser-Ersatz: merkt sich Cookies, folgt keinen Weiterleitungen
final class Client
{
    public array $cookies = [];
    public int $status = 0;
    public string $body = '';
    public array $headers = [];

    public function __construct(private string $base)
    {
    }

    public function request(string $method, string $path, ?string $body = null, array $headers = []): self
    {
        $headers += ['Cookie' => implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies)), 'User-Agent' => 'Mozilla/5.0 (X11; Linux) Firefox/140.0'];
        $lines = array_map(fn ($k, $v) => "$k: $v", array_keys($headers), $headers);
        $context = stream_context_create(['http' => ['method' => $method, 'header' => $lines, 'content' => $body ?? '', 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 20]]);
        $this->body = (string) file_get_contents($this->base . $path, false, $context);
        $response = http_get_last_response_headers() ?? [];
        $this->status = (int) explode(' ', $response[0])[1];
        $this->headers = [];
        foreach (array_slice($response, 1) as $line) {
            [$k, $v] = explode(':', $line, 2) + [1 => ''];
            $this->headers[strtolower($k)] = trim($v);
            if (strtolower($k) === 'set-cookie' && preg_match('/^\s*([^=]+)=([^;]*)/', $v, $m)) {
                if ($m[2] === '' || $m[2] === 'deleted') {
                    unset($this->cookies[$m[1]]);
                } else {
                    $this->cookies[$m[1]] = $m[2];
                }
            }
        }
        return $this;
    }

    public function get(string $path): self
    {
        return $this->request('GET', $path);
    }

    // Formular wie im Browser: vorher die Seite laden und ihr Token mitschicken
    public function submit(string $page, string $action, array $fields): self
    {
        $this->get($page);
        preg_match('/name="csrf" value="([0-9a-f]+)"/', $this->body, $m);
        return $this->post($action, $fields + ['csrf' => $m[1] ?? '']);
    }

    public function post(string $path, array $fields, array $headers = []): self
    {
        return $this->request('POST', $path, http_build_query($fields), $headers + ['Content-Type' => 'application/x-www-form-urlencoded']);
    }

    public function api(string $path, ?array $json = null, array $headers = []): array
    {
        $json === null ? $this->get($path) : $this->request('POST', $path, (string) json_encode($json), $headers + ['Content-Type' => 'application/json']);
        return (array) json_decode($this->body, true);
    }

    public function location(): string
    {
        return substr($this->headers['location'] ?? '', strlen($this->base));
    }
}
