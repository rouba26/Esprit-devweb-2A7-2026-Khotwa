<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class QuizModel
{
    private PDO $db;
    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->ensureGameTypeColumn();
    }

    /**
     * Upgrade databases created before the mini-games feature was added.
     * This is idempotent: existing data and an existing game_type column are kept.
     */
    private function ensureGameTypeColumn(): void
    {
        $column = $this->db->query("SHOW COLUMNS FROM quizzes LIKE 'game_type'")->fetch();
        if (!$column) {
            $this->db->exec("ALTER TABLE quizzes ADD COLUMN game_type ENUM('questions','chess','memory','connect4') NOT NULL DEFAULT 'questions' AFTER questions");
        }
    }

    public function forLesson(int $lessonId): ?array
    {
        $st=$this->db->prepare("SELECT * FROM quizzes WHERE lesson_id=:id LIMIT 1");
        $st->execute(['id'=>$lessonId]); return $st->fetch() ?: null;
    }
    /** Ids of the lessons that have a quiz or a game (shown as a tag on the catalogue). */
    public function lessonIdsWithQuiz(): array
    {
        return array_map('intval', $this->db->query("SELECT lesson_id FROM quizzes")->fetchAll(PDO::FETCH_COLUMN));
    }
    public function find(int $id): ?array
    {
        $st=$this->db->prepare("SELECT q.*,l.titre AS lesson_title,l.statut AS lesson_status,l.auteur_id FROM quizzes q JOIN lessons l ON l.id=q.lesson_id WHERE q.id=:id LIMIT 1");
        $st->execute(['id'=>$id]); return $st->fetch() ?: null;
    }
    public function all(): array
    {
        return $this->db->query("SELECT q.*,l.titre AS lesson_title FROM quizzes q JOIN lessons l ON l.id=q.lesson_id ORDER BY q.id DESC")->fetchAll();
    }
    public function create(int $lessonId, string $title, array $questions, int $pass, string $gameType = 'questions'): int
    {
        $st=$this->db->prepare("INSERT INTO quizzes(lesson_id,titre,questions,score_max,score_passage,game_type) VALUES(:lesson,:title,:questions,:max,:pass,:game)");
        $st->execute(['lesson'=>$lessonId,'title'=>$title,'questions'=>json_encode($questions,JSON_UNESCAPED_UNICODE),'max'=>count($questions),'pass'=>$pass,'game'=>$gameType]);
        return (int)$this->db->lastInsertId();
    }
    public function update(int $id, string $title, array $questions, int $pass, string $gameType = 'questions'): void
    {
        $st=$this->db->prepare("UPDATE quizzes SET titre=:title,questions=:questions,score_max=:max,score_passage=:pass,game_type=:game WHERE id=:id");
        $st->execute(['title'=>$title,'questions'=>json_encode($questions,JSON_UNESCAPED_UNICODE),'max'=>count($questions),'pass'=>$pass,'game'=>$gameType,'id'=>$id]);
    }
    public function delete(int $id): void { $st=$this->db->prepare("DELETE FROM quizzes WHERE id=:id"); $st->execute(['id'=>$id]); }
    public function decode(array $quiz): array
    {
        $q=json_decode((string)$quiz['questions'],true);
        return is_array($q) ? $q : [];
    }
}
