<?php
class Guides {

    private $guidesDir;
    private $cacheDir;
    private $id = null;
    private $language = null;

    public function __construct() {
        $this->guidesDir = __DIR__ . '/../../guides/';
        $this->cacheDir  = __DIR__ . '/../../includes/cache/guides/';

        if (!is_dir($this->guidesDir)) @mkdir($this->guidesDir, 0750, true);
        if (!is_dir($this->cacheDir))  @mkdir($this->cacheDir, 0750, true);
    }

    public function setId(int $id): void {
        $this->id = $id;
    }

    public function setLanguage(string $lang): void {
        $this->language = strtolower($lang);
    }

    public function getGuideData(): ?array {
        if(!is_int($this->id) || $this->id <= 0) return null;
        $file = $this->guidesDir . $this->id . '.json';
        if(!is_file($file)) return null;
        $contents = @file_get_contents($file);
        if(!is_string($contents)) return null;
        $data = json_decode($contents, true);
        return is_array($data) ? $data : null;
    }

    public function saveGuide(array $data): bool {
        if(!isset($data['guides_id']) || (!is_int($data['guides_id']) && !is_string($data['guides_id']))
            || !ctype_digit((string)$data['guides_id']) || (int)$data['guides_id'] <= 0) return false;
        $id = (int)$data['guides_id'];
        return $this->updateGuideFile($id, function($current) use ($data) {
            return $data;
        }, true);
    }

    // === Nuevo: compat con módulo addguides.php ===
    public function addGuides(string $title, string $content, string $author = 'Administrator', int $status = 0): bool {
        return $this->createGuide($title, $content, $author, $status) !== false;
    }

    public function createGuide(string $title, string $content, string $author = 'Administrator', int $status = 0) {
        $createLockPath = $this->guidesDir . '.create.lock';
        $createLock = @fopen($createLockPath, 'c');
        if(!$createLock) return false;
        if(DIRECTORY_SEPARATOR !== '\\' && (!function_exists('chmod') || !@chmod($createLockPath, 0600))) {
            fclose($createLock);
            return false;
        }
        if(!flock($createLock, LOCK_EX)) {
            fclose($createLock);
            return false;
        }

        try {
        $id = $this->getNextId();
        $now = date('Y-m-d H:i:s');

        $data = [
            'guides_id'      => $id,
            'guides_title'   => $title,
            'guides_content' => $content,
            'guides_author'  => $author ?: 'Administrator',
            'guides_status'  => $status,           // 0: publicado/borrador según tu uso
            'created_at'     => $now,
            'updated_at'     => $now,
            // Estructura opcional para traducciones si la usás
            'translations'   => [],
        ];

            $saved = $this->updateGuideFile($id, function($current) use ($data) {
                return $data;
            }, true);
            return $saved ? $id : false;
        } finally {
            flock($createLock, LOCK_UN);
            fclose($createLock);
        }
    }

    public function editGuides(int $id, string $title, string $content, string $author, int $status, string $date): bool {
        if($id <= 0) return false;
        $guideTimestamp = strtotime($date);
        if($guideTimestamp === false) return false;
        return $this->updateGuideFields($id, array(
            'guides_title' => $title,
            'guides_content' => $content,
            'guides_author' => $author,
            'guides_status' => $status,
            'guides_date' => $guideTimestamp
        ));
    }

    public function updateGuideFields(int $id, array $fields): bool {
        if($id <= 0) return false;
        $allowedFields = array('guides_title', 'guides_content', 'guides_author', 'guides_status', 'guides_date');
        foreach($fields as $field => $value) {
            if(!in_array($field, $allowedFields, true) || (!is_string($value) && !is_int($value))) return false;
        }
        return $this->updateGuideFile($id, function($data) use ($id, $fields) {
            $data['guides_id'] = $id;
            foreach($fields as $field => $value) $data[$field] = $value;
            $data['updated_at'] = date('Y-m-d H:i:s');
            return $data;
        });
    }

    public function deleteGuide(): bool {
        if(!is_int($this->id) || $this->id <= 0) return false;
        $file = $this->guidesDir . $this->id . '.json';
        $lockPath = $file . '.lock';
        $lockHandle = @fopen($lockPath, 'c');
        if(!$lockHandle) return false;
        if(DIRECTORY_SEPARATOR !== '\\' && (!function_exists('chmod') || !@chmod($lockPath, 0600))) {
            fclose($lockHandle);
            return false;
        }
        if(!flock($lockHandle, LOCK_EX)) {
            fclose($lockHandle);
            return false;
        }
        try {
            return is_file($file) && @unlink($file);
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    public function getAllGuides(): array {
        $list = [];
        foreach (glob($this->guidesDir . '*.json') as $file) {
            $contents = @file_get_contents($file);
            if(!is_string($contents)) continue;
            $data = json_decode($contents, true);
            if(is_array($data) && isset($data['guides_id'])) $list[] = $data;
        }
        // opcional: orden por id desc
        usort($list, function($a,$b){ return ($b['guides_id'] ?? 0) <=> ($a['guides_id'] ?? 0); });
        return $list;
    }

    public function deleteTranslation(): bool {
        if(!is_int($this->id) || $this->id <= 0 || !is_string($this->language) || $this->language === '') return false;
        return $this->updateGuideFile($this->id, function($data) {
            if(!isset($data['translations']) || !is_array($data['translations']) || !array_key_exists($this->language, $data['translations'])) return false;
            unset($data['translations'][$this->language]);
            $data['updated_at'] = date('Y-m-d H:i:s');
            return $data;
        });
    }

    public function isGuidesDirWritable(): bool {
        return is_writable($this->guidesDir);
    }

    public function translationExists(): bool {
        return $this->getTranslation() !== null;
    }

    public function getTranslation(): ?array {
        $data = $this->getGuideData();
        if(!is_array($data) || !isset($data['translations']) || !is_array($data['translations'])) return null;
        $translation = $data['translations'][$this->language] ?? null;
        return is_array($translation) ? $translation : null;
    }

    public function addOrUpdateTranslation(string $title, string $content, string $mode = 'upsert'): bool {
        if(!is_int($this->id) || $this->id <= 0 || !is_string($this->language) || $this->language === '' || !in_array($mode, array('create', 'update', 'upsert'), true)) return false;
        return $this->updateGuideFile($this->id, function($data) use ($title, $content, $mode) {
            if(!isset($data['translations'])) $data['translations'] = array();
            if(!is_array($data['translations'])) return false;
            $translationExists = array_key_exists($this->language, $data['translations']);
            if($mode === 'create' && $translationExists) return false;
            if($mode === 'update' && !$translationExists) return false;
            $data['translations'][$this->language] = array(
                'guides_title' => $title,
                'guides_content' => $content
            );
            $data['updated_at'] = date('Y-m-d H:i:s');
            return $data;
        });
    }

    private function updateGuideFile(int $id, callable $updater, bool $allowCreate = false): bool {
        $file = $this->guidesDir . $id . '.json';
        $lockPath = $file . '.lock';
        $lockHandle = @fopen($lockPath, 'c');
        if(!$lockHandle) return false;
        if(DIRECTORY_SEPARATOR !== '\\' && (!function_exists('chmod') || !@chmod($lockPath, 0600))) {
            fclose($lockHandle);
            return false;
        }
        if(!flock($lockHandle, LOCK_EX)) {
            fclose($lockHandle);
            return false;
        }

        $tempPath = null;
        try {
            if(is_file($file)) {
                $contents = @file_get_contents($file);
                $current = is_string($contents) ? json_decode($contents, true) : null;
                if(!is_array($current)) return false;
            } elseif($allowCreate) {
                $current = array();
            } else {
                return false;
            }

            $updated = call_user_func($updater, $current);
            if(!is_array($updated)) return false;
            $encoded = json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if(!is_string($encoded)) return false;

            $tempPath = $file . '.tmp.' . bin2hex(random_bytes(8));
            $handle = @fopen($tempPath, 'xb');
            if(!$handle) return false;
            if(DIRECTORY_SEPARATOR !== '\\' && (!function_exists('chmod') || !@chmod($tempPath, 0600))) {
                fclose($handle);
                return false;
            }

            $length = strlen($encoded);
            $written = 0;
            while($written < $length) {
                $result = fwrite($handle, substr($encoded, $written));
                if(!is_int($result) || $result <= 0) {
                    fclose($handle);
                    return false;
                }
                $written += $result;
            }
            $flushed = fflush($handle);
            fclose($handle);
            if(!$flushed || $written !== $length) return false;
            if(DIRECTORY_SEPARATOR !== '\\' && (!function_exists('chmod') || !@chmod($tempPath, 0644))) return false;
            if(!@rename($tempPath, $file)) return false;
            $tempPath = null;
            return true;
        } finally {
            if($tempPath !== null && is_file($tempPath)) @unlink($tempPath);
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    // === Compatibilidad con el módulo: métodos de caché llamados tras guardar ===
    public function cacheGuides(): bool {
        // Genera un índice simple de guías para uso rápido
        $index = [];
        foreach ($this->getAllGuides() as $g) {
            $index[] = [
                'guides_id'     => $g['guides_id'] ?? null,
                'guides_title'  => $g['guides_title'] ?? '',
                'guides_author' => $g['guides_author'] ?? '',
                'guides_status' => $g['guides_status'] ?? 0,
                'created_at'    => $g['created_at'] ?? null,
                'updated_at'    => $g['updated_at'] ?? null,
            ];
        }
        if(!is_dir($this->cacheDir) || !is_writable($this->cacheDir)) return false;
        $encoded = json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if(!is_string($encoded)) return false;
        $written = @file_put_contents($this->cacheDir . 'guides.index.json', $encoded, LOCK_EX);
        return $written === strlen($encoded);
    }

    public function updateGuidesCacheIndex(): void {
        // Alias a cacheGuides() para compatibilidad
        $this->cacheGuides();
    }

    public static function loadConfig(): array {
        $configFile = __DIR__ . '/../../includes/config/webengine.json';
        if (!file_exists($configFile)) return [];
        return json_decode(file_get_contents($configFile), true);
    }

    public static function getModuleConfig(string $key, $default = null) {
        $config = self::loadConfig();
        return $config['guides_module'][$key] ?? $default;
    }

    // === Helpers privados ===
    private function getNextId(): int {
        $max = 0;
        foreach (glob($this->guidesDir . '*.json') as $file) {
            $name = basename($file, '.json');
            $num  = intval($name);
            if ($num > $max) $max = $num;
        }
        return $max + 1;
    }
}
