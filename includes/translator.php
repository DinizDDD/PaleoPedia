<?php
function paleo_escape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function paleo_init(PDO $conn): void {
    $lang = $_GET['lang'] ?? null;
    $saved = $_COOKIE['paleopedia_lang'] ?? 'pt-br';
    $valid = ['pt-br', 'en'];
    $selected = is_string($lang) && in_array($lang, $valid, true);
    $GLOBALS['paleo_lang'] = $selected ? $lang : (is_string($saved) && in_array($saved, $valid, true) ? $saved : 'pt-br');
    header('Cache-Control: private, no-store');
    if ($selected) {
        $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        setcookie('paleopedia_lang', $lang, [
            'expires' => time() + 31536000, 'path' => rtrim($path, '/') . '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    $GLOBALS['paleo_engine'] = paleo_is_english() ? new PaleoTranslator($conn, require __DIR__ . '/../config/translation.php') : null;
}
function paleo_is_english(): bool { return ($GLOBALS['paleo_lang'] ?? 'pt-br') === 'en'; }
function paleo_language_url(): string {
    $query = [];
    foreach (['page', 'slug', 'search', 'diet', 'period', 'continent'] as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) $query[$key] = $_GET[$key];
    }
    $query['lang'] = paleo_is_english() ? 'pt-br' : 'en';
    return 'index.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
function paleo_rank(string $rank): string {
    return ['reino'=>'Reino', 'filo'=>'Filo', 'classe'=>'Classe', 'ordem'=>'Ordem', 'familia'=>'Família', 'genero'=>'Gênero', 'clado'=>'Clado'][$rank] ?? ucfirst($rank);
}
function paleo_render_value(string $value, bool $upper = false, bool $breaks = false): string {
    if ($upper) $value = mb_strtoupper($value, 'UTF-8');
    $escaped = paleo_escape($value);
    return $breaks ? nl2br($escaped) : $escaped;
}
function paleo_display($value, bool $upper = false): string {
    return paleo_text($value === null || trim((string)$value) === '' ? 'Não informado' : $value, $upper);
}

function paleo_begin_render(): void {
    if (!paleo_is_english()) return;
    $GLOBALS['paleo_render'] = ['prefix'=>'PALEOTR' . bin2hex(random_bytes(12)) . 'X', 'items'=>[], 'level'=>ob_get_level()+1];
    ob_start();
}
function paleo_text($value, bool $upper = false, bool $breaks = false): string {
    $value = (string) $value;
    if (!paleo_is_english() || trim($value) === '' || !preg_match('/\p{L}/u', $value)) return paleo_render_value($value, $upper, $breaks);
    $engine = $GLOBALS['paleo_engine'] ?? null;
    if (!$engine) return paleo_render_value($value, $upper, $breaks);
    if (isset($GLOBALS['paleo_render'])) {
        $r =& $GLOBALS['paleo_render'];
        $id = $r['prefix'] . count($r['items']) . 'END';
        $r['items'][$id] = [$value, $upper, $breaks];
        return $id;
    }
    $result = $engine->translateMany([$value]);
    return paleo_render_value($result[$value] ?? $value, $upper, $breaks);
}
function paleo_translation_notice(): string {
    return isset($GLOBALS['paleo_render']) ? $GLOBALS['paleo_render']['prefix'].'NOTICEEND' : '';
}
function paleo_finish_render(): void {
    if (!isset($GLOBALS['paleo_render'])) return;
    $r = $GLOBALS['paleo_render'];
    unset($GLOBALS['paleo_render']);
    if (ob_get_level() !== $r['level']) return;
    $html = ob_get_clean();
    $engine = $GLOBALS['paleo_engine'];
    $values = array_column($r['items'], 0);
    $translated = $engine->translateMany($values);
    $replace = [];
    foreach ($r['items'] as $marker => [$original, $upper, $breaks]) {
        $replace[$marker] = paleo_render_value($translated[$original] ?? $original, $upper, $breaks);
    }
    $replace[$r['prefix'].'NOTICEEND'] = $engine->incomplete
        ? '<p class="translation-notice" role="status" lang="en">Some content is temporarily shown in Portuguese because automatic translation is unavailable or still incomplete.</p>' : '';
    echo strtr($html, $replace); 
}
function paleo_search_names(PDO $conn, string $search): array {
    $rows = $conn->query('SELECT id, name FROM species WHERE name IS NOT NULL')->fetchAll(PDO::FETCH_ASSOC);
    $engine = $GLOBALS['paleo_engine'];
    $translations = $engine->translateMany(array_column($rows, 'name'));
    $ids = [];
    foreach ($rows as $row) {
        $name = $translations[$row['name']] ?? $row['name'];
        if ($search !== '' && preg_match('~' . preg_quote($search, '~') . '~iu', $name) === 1) $ids[] = (int)$row['id'];
    }
    return $ids;
}

final class PaleoTranslator {
    private PDO $db;
    private array $config, $terms, $memo = [];
    private ?string $protectPattern = null;
    private bool $protectionReady = false;
    private float $deadline;
    private int $batches = 0;
    private ?Closure $testTransport;
    public bool $incomplete = false;
    public function __construct(PDO $db, array $config, ?Closure $testTransport = null) {
        $this->db = $db;
        $this->testTransport = $testTransport;
        $this->config = $config;
        $this->terms = require __DIR__ . '/../config/translation_terms.php';
        $this->deadline = microtime(true) + $config['max_seconds'];
    }
    private function hash(string $text, string $xml): string {
        return hash('sha256', 'paleo-v1' . "\0" . $text . "\0" . $xml);
    }
    private function prepareProtection(): void {
        if ($this->protectionReady) return;
        $names = require __DIR__ . '/../config/protected_names.php';
        foreach ($this->db->query('SELECT scientific_name, discovered_by, formation FROM species')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $scientific = trim((string)$row['scientific_name']);
            if ($scientific !== '') {
                $names[] = $scientific;
                $parts = preg_split('/\s+/u', $scientific);
                $names[] = $parts[0];
                if (count($parts) === 2) $names[] = preg_split('//u', $parts[0], -1, PREG_SPLIT_NO_EMPTY)[0] . '. ' . $parts[1];
            }
            foreach (['discovered_by','formation'] as $field) {
                $v = trim((string)$row[$field]);
                if ($v !== '') $names[] = $v;
            }
        }
        foreach ($this->db->query('SELECT name FROM tax')->fetchAll(PDO::FETCH_COLUMN) as $name) $names[] = $name;
        $names = array_values(array_unique(array_filter(array_map('trim', $names))));
        usort($names, fn($a,$b)=>strlen($b)<=>strlen($a));
        $this->protectPattern = '~(?<![\p{L}\p{N}_])(?:' . implode('|', array_map(fn($n)=>preg_quote($n, '~'), $names)) . ')(?![\p{L}\p{N}_])~u';
        $this->protectionReady = true;
    }
    public static function xmlEscape(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    public static function protect(string $text, ?string $pattern): array {
        $matches = [];
        if ($pattern && preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) === false) throw new RuntimeException('Falha na proteção dos nomes.');
        $xml = '<text>'; $offset = 0; $protected = [];
        foreach ($matches[0] ?? [] as [$name,$pos]) {
            $xml .= self::xmlEscape(substr($text, $offset, $pos-$offset));
            $xml .= '<keep>' . self::xmlEscape($name) . '</keep>';
            $protected[] = $name;
            $offset = $pos + strlen($name);
        }
        $xml .= self::xmlEscape(substr($text,$offset)) . '</text>';
        return [$xml,$protected];
    }
    public static function unpack(string $xml, array $expected): ?string {
        if (!preg_match('~\A\s*(?:<\?xml[^?]*\?>\s*)?<text>(.*?)</text>\s*\z~s', $xml, $match)) return null;
        $inner = $match[1];
        preg_match_all('~<keep>([^<]*)</keep>~s', $inner, $tags);
        $actual = array_map(fn($s)=>html_entity_decode($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'), $tags[1]);
        sort($actual, SORT_STRING); sort($expected, SORT_STRING);
        if ($actual !== $expected) return null;
        $plain = str_replace(['<keep>', '</keep>'], '', $inner);
        if (str_contains($plain, '<') || str_contains($plain, '>')) return null;
        $decoded = html_entity_decode($plain, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return trim($decoded) === '' ? null : $decoded;
    }
    private function cacheRead(array $pending): array {
        $found = [];
        foreach (array_chunk($pending, 200, true) as $chunk) {
            $place = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $this->db->prepare("SELECT text_hash, translated_text FROM translation_cache WHERE source_language = 'PT' AND target_language = ? AND text_hash IN ($place)");
            $stmt->execute(array_merge([$this->config['target']], array_keys($chunk)));
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $text = $chunk[$row['text_hash']]['text'];
                $found[$text] = $row['translated_text'];
            }
        }
        return $found;
    }
    private function cooldown(int $status): void {
        $seconds = $status === 456 ? 3600 : ($status === 403 || $status === 400 ? 300 : 60);
        $stmt = $this->db->prepare('INSERT INTO translation_api_state (state_id,retry_after,last_status) VALUES (1,DATE_ADD(UTC_TIMESTAMP(), INTERVAL ? SECOND),?) ON DUPLICATE KEY UPDATE retry_after=VALUES(retry_after),last_status=VALUES(last_status)');
        $stmt->execute([$seconds,$status]);
    }
    private function request(array $batch): array {
        $payload = json_encode([
            'text' => array_column($batch,'xml'), 'source_lang'=>'PT', 'target_lang'=>$this->config['target'],
            'tag_handling'=>'xml', 'ignore_tags'=>['keep'], 'split_sentences'=>'nonewlines',
            'context'=>'Enciclopédia científica de paleontologia e geologia. Textos educacionais sobre espécies extintas, taxonomia, fósseis e escala do tempo geológico. Preserve precisão científica e incertezas.',
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (strlen($payload)>128*1024) throw new RuntimeException('Lote de tradução excede o limite.');
        if ($this->testTransport !== null) return ($this->testTransport)($payload);
        $remaining = max(1,(int)floor(($this->deadline-microtime(true))*1000));
        $ch = curl_init('https://' . $this->config['host'] . '/v2/translate');
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_HTTPHEADER=>['Authorization: DeepL-Auth-Key ' . $this->config['key'],'Content-Type: application/json'],
            CURLOPT_POSTFIELDS=>$payload,CURLOPT_CONNECTTIMEOUT_MS=>min(2500,$remaining),CURLOPT_TIMEOUT_MS=>min(7000,$remaining),
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $body = curl_exec($ch); $status = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err = curl_errno($ch); curl_close($ch);
        if ($body === false || $status !== 200) {
            error_log('[Paleopedia/DeepL] HTTP ' . $status . '; cURL ' . $err);
            $this->cooldown($status);
            return [];
        }
        $json = json_decode($body,true);
        if (!is_array($json['translations'] ?? null) || count($json['translations']) !== count($batch)) {
            error_log('[Paleopedia/DeepL] Resposta inválida.'); $this->cooldown(0); return [];
        }
        return $json['translations'];
    }
    public function translateMany(array $texts): array {
        $texts = array_values(array_unique(array_map('strval', $texts)));
        $result = []; $pending = []; $locked = false;
        try {
            foreach ($texts as $text) {
                if (isset($this->memo[$text])) { $result[$text]=$this->memo[$text]; continue; }
                if (isset($this->terms[$text])) { $result[$text]=$this->terms[$text]; continue; }
                if (trim($text)==='' || !preg_match('/\p{L}/u',$text)) { $result[$text]=$text; continue; }
                if (str_starts_with($text,'Paleopedia - ') && isset($this->terms[substr($text,13)])) { $result[$text]='Paleopedia - '.$this->terms[substr($text,13)]; continue; }
                $this->prepareProtection();
                [$xml,$protected] = self::protect($text,$this->protectPattern);
                if (count($protected)===1 && $protected[0]===$text) { $result[$text]=$text; continue; }
                $pending[$this->hash($text,$xml)] = ['text'=>$text,'xml'=>$xml,'protected'=>$protected];
            }
            if (!$pending) return $result;
            $result += $this->cacheRead($pending);
            $pending = array_filter($pending,fn($row)=>!isset($result[$row['text']]));
            if ($pending && $this->config['key'] !== '' && ($this->testTransport !== null || function_exists('curl_init')) && !preg_match('/[\r\n]/',$this->config['key']) && microtime(true)<$this->deadline) {
                $locked = (int)$this->db->query("SELECT GET_LOCK('paleopedia_translation_v1', 1)")->fetchColumn() === 1;
                if ($locked) {
                    $result += $this->cacheRead($pending);
                    $pending = array_filter($pending,fn($row)=>!isset($result[$row['text']]));
                    $paused = $this->db->query('SELECT 1 FROM translation_api_state WHERE state_id=1 AND retry_after > UTC_TIMESTAMP()')->fetchColumn();
                    if (!$paused) {
                        $batches=[]; $batch=[]; $bytes=0;
                        foreach ($pending as $hash=>$row) {
                            $size=strlen(json_encode($row['xml'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                            if ($size>100000) continue;
                            if (count($batch)>=50 || $bytes+$size>100000) { $batches[]=$batch; $batch=[]; $bytes=0; }
                            $batch[$hash]=$row; $bytes+=$size+2;
                        }
                        if ($batch) $batches[]=$batch;
                        foreach ($batches as $batch) {
                            if ($this->batches >= $this->config['max_batches'] || microtime(true)>=$this->deadline) break;
                            $this->batches++;
                            $response=$this->request(array_values($batch));
                            if (!$response) break;
                            $stmt=$this->db->prepare("INSERT INTO translation_cache (text_hash,source_language,target_language,original_text,translated_text) VALUES (?,'PT',?,?,?) ON DUPLICATE KEY UPDATE translated_text=VALUES(translated_text)");
                            $i=0;
                            foreach ($batch as $hash=>$row) {
                                $raw=$response[$i++]['text'] ?? null;
                                $en=is_string($raw) ? self::unpack($raw,$row['protected']) : null;
                                if ($en===null) { error_log('[Paleopedia/DeepL] Tradução rejeitada pela validação de nomes.'); continue; }
                                $stmt->execute([$hash,$this->config['target'],$row['text'],$en]);
                                $result[$row['text']]=$en;
                            }
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[Paleopedia/DeepL] Falha na tradução: ' . get_class($e) . ' (' . $e->getCode() . ').');
        } finally {
            if ($locked) { try { $this->db->query("SELECT RELEASE_LOCK('paleopedia_translation_v1')"); } catch (Throwable $e) {} }
        }
        $this->memo += $result;
        foreach ($texts as $text) {
            if (!isset($result[$text])) { $result[$text]=$text; $this->incomplete=true; }
        }
        return $result;
    }
}
