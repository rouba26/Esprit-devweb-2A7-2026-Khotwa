<?php
declare(strict_types=1);

// Settings of Smart Orientation (thresholds, number of questions...)
// Default values are in config/orientation.php, the admin can change them in the database
class OrientationConfig
{
    // We keep the settings here so we read the database only one time
    private static $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        // 1) start with the default values
        $values = [];
        foreach (SO_DEFAULT_SETTINGS as $key => $setting) {
            $values[$key] = $setting[0];
        }

        // 2) replace them with the values saved in the database
        try {
            $db = Database::getConnexion();
            $rows = $db->query('SELECT cle, valeur FROM orientation_settings')->fetchAll();
            foreach ($rows as $row) {
                if (array_key_exists($row['cle'], $values) && is_numeric($row['valeur'])) {
                    $values[$row['cle']] = $row['valeur'] + 0;
                }
            }
        } catch (PDOException $e) {
            error_log('OrientationConfig: ' . $e->getMessage());
        }

        self::$cache = $values;
        return self::$cache;
    }

    // Get one setting
    public static function get(string $key)
    {
        $all = self::all();
        if (!array_key_exists($key, $all)) {
            throw new InvalidArgumentException("Paramètre inconnu : $key");
        }
        return $all[$key];
    }

    // Check and save the settings sent by the admin form
    // Returns the list of errors (empty list = saved)
    public static function save(array $input): array
    {
        $errors = [];
        $clean = [];

        foreach (SO_DEFAULT_SETTINGS as $key => $setting) {
            $default = $setting[0];
            $min = $setting[1];
            $max = $setting[2];
            $label = $setting[3];

            $raw = null;
            if (isset($input[$key])) {
                $raw = $input[$key];
            }

            if (!is_string($raw) || !is_numeric($raw)) {
                $errors[] = "« $label » doit être un nombre.";
                continue;
            }

            $value = $raw + 0;
            if ($value < $min || $value > $max) {
                $errors[] = "« $label » doit être compris entre $min et $max.";
                continue;
            }

            if (is_int($default)) {
                $clean[$key] = (int) round($value);
            } else {
                $clean[$key] = (float) $value;
            }
        }

        if (count($errors) == 0) {
            if ($clean['seuil_modere'] >= $clean['seuil_eleve']) {
                $errors[] = 'Le seuil modéré doit être strictement inférieur au seuil élevé.';
            }
            if ($clean['min_questions'] > $clean['max_questions']) {
                $errors[] = 'Le nombre minimum de questions ne peut pas dépasser le maximum.';
            }
        }

        if (count($errors) > 0) {
            return $errors;
        }

        $db = Database::getConnexion();
        $stmt = $db->prepare('INSERT INTO orientation_settings (cle, valeur) VALUES (:k, :v) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');

        $db->beginTransaction();
        try {
            foreach ($clean as $key => $value) {
                $stmt->execute(['k' => $key, 'v' => (string) $value]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            error_log($e->getMessage());
            return ["Impossible d'enregistrer les paramètres."];
        }

        self::$cache = null;
        return [];
    }

    // Forget the saved settings (they will be read again from the database)
    public static function reset(): void
    {
        self::$cache = null;
    }
}
