<?php
declare(strict_types=1);

// smoke_test.php / skin_test.php 공용 HTTP 클라이언트와 check()

final class Client
{
    public array $cookies = [];
    public int $status = 0;
    public array $headers = [];
    public string $body = '';

    public function __construct(private string $base) {}

    public function req(string $method, string $path, array $data = [], array $files = []): self
    {
        $basePath = (string) parse_url($this->base, PHP_URL_PATH);
        $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', $this->base);
        if (str_starts_with($path, 'http')) {
            $url = $path;
        } elseif ($basePath !== '' && str_starts_with($path, rtrim($basePath, '/') . '/')) {
            $url = $origin . $path;   // 서버가 준 절대 경로 (Location 등)
        } else {
            $url = $this->base . $path;
        }
        $hdr = [];
        if ($this->cookies) {
            $hdr[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
        }
        $content = null;
        if ($method === 'POST') {
            if ($files) {
                $bnd = '----zbtest' . bin2hex(random_bytes(8));
                $content = '';
                foreach ($this->flatten($data) as [$k, $v]) {
                    $content .= "--$bnd\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
                }
                foreach ($files as $k => [$fname, $fdata, $ftype]) {
                    $content .= "--$bnd\r\nContent-Disposition: form-data; name=\"$k\"; filename=\"$fname\"\r\nContent-Type: $ftype\r\n\r\n$fdata\r\n";
                }
                $content .= "--$bnd--\r\n";
                $hdr[] = "Content-Type: multipart/form-data; boundary=$bnd";
            } else {
                $content = http_build_query($data);
                $hdr[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }
        $ctx = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $hdr), 'content' => $content,
            'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 20,
        ]]);
        $this->body = (string) @file_get_contents($url, false, $ctx);
        $this->headers = [];
        $this->status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) {
                $this->status = (int) $m[1];
                $this->headers = [];
                continue;
            }
            [$k, $v] = array_map('trim', explode(':', $h, 2)) + [1 => ''];
            $this->headers[strtolower($k)][] = $v;
            if (strtolower($k) === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', $v, $m)) {
                if ($m[2] === '' || $m[2] === 'deleted' || stripos($v, 'expires=Thu, 01') !== false) {
                    unset($this->cookies[$m[1]]);
                } else {
                    $this->cookies[$m[1]] = $m[2];
                }
            }
        }
        return $this;
    }

    private function flatten(array $d, string $prefix = ''): array
    {
        $out = [];
        foreach ($d as $k => $v) {
            $key = $prefix === '' ? (string) $k : $prefix . '[' . $k . ']';
            if (is_array($v)) {
                foreach ($v as $vv) {
                    $out[] = [$key . '[]', $vv];
                }
            } else {
                $out[] = [$key, (string) $v];
            }
        }
        return $out;
    }

    public function get(string $p): self { return $this->req('GET', $p); }
    public function post(string $p, array $d = [], array $f = []): self { return $this->req('POST', $p, $d, $f); }
    public function header(string $k): string { return $this->headers[strtolower($k)][0] ?? ''; }
    public function location(): string { return html_entity_decode($this->header('location')); }

    public function csrf(): string
    {
        if (!preg_match('/name="_csrf" value="([0-9a-f]{64})"/', $this->body, $m)) {
            throw new RuntimeException("CSRF 토큰 없음 (status {$this->status})\n" . substr($this->body, 0, 500));
        }
        return $m[1];
    }
}

$pass = 0;
$fail = 0;
function check(bool $ok, string $what, string $extra = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "  ok   $what\n";
    } else {
        $fail++;
        echo "  FAIL $what" . ($extra !== '' ? "  -- $extra" : '') . "\n";
    }
}
function postno(string $loc): int
{
    return preg_match('/[?&]no=(\d+)/', $loc, $m) ? (int) $m[1] : 0;
}
