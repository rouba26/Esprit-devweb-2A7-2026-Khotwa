<?php
/**
 * M4 · The little light companion: its name and its look, one small file per member in storage/companions/
 * (closed to the web by storage/.htaccess). No table is added and no mood is written here.
 */
require_once __DIR__ . '/../config/database.php';

class CompanionStore
{
    public const COLORS = ['honey' => 'Honey', 'coral' => 'Coral', 'rose' => 'Rose', 'lagoon' => 'Lagoon', 'lilac' => 'Lilac', 'moon' => 'Moonlight'];
    public const FORMS  = ['flame' => 'Little flame', 'fennec' => 'Fennec', 'sprout' => 'Sprout', 'moon' => 'Night cap'];
    public const WEARS  = ['none' => 'Nothing', 'chechia' => 'Chechia', 'jasmine' => 'Jasmine', 'scarf' => 'Scarf'];
    public const NAME_MAX = 16;

    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? __DIR__ . '/../storage/companions';
    }

    private function file(int $userId): string { return $this->dir . '/' . $userId . '.json'; }

    /** ['name', 'color', 'form', 'wear'], or null when the member has not met their companion yet. */
    public function get(int $userId): ?array
    {
        $raw = is_file($this->file($userId)) ? json_decode((string) file_get_contents($this->file($userId)), true) : null;
        return is_array($raw) ? self::clean($raw) : null;
    }

    /** Checks what was sent; null when the name or a choice is not valid. */
    public static function clean(array $in): ?array
    {
        $name = is_string($in['name'] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', $in['name'])) : '';
        if (!preg_match('/^[\p{L}\p{M}\p{N} .\'’-]{1,' . self::NAME_MAX . '}$/u', $name)) { return null; }
        $out = ['name' => $name];
        foreach (['color' => self::COLORS, 'form' => self::FORMS, 'wear' => self::WEARS] as $key => $list) {
            if (!is_string($in[$key] ?? null) || !isset($list[$in[$key]])) { return null; }
            $out[$key] = $in[$key];
        }
        return $out;
    }

    public function save(int $userId, array $companion): bool
    {
        if (!is_dir($this->dir) && !mkdir($this->dir, 0775, true) && !is_dir($this->dir)) { return false; }
        if (!is_file($this->file($userId))) { $this->sweep(); }
        return file_put_contents($this->file($userId), json_encode($companion, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
    }

    /** Removes the files of accounts that no longer exist. */
    private function sweep(): void
    {
        $files = glob($this->dir . '/*.json') ?: [];
        if (!$files) { return; }
        $ids = array_flip(Database::getConnexion()->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN));
        foreach ($files as $f) {
            $id = basename($f, '.json');
            if (ctype_digit($id) && !isset($ids[$id])) { unlink($f); }
        }
    }
}
