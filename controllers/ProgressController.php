<?php
declare(strict_types=1);
require_once __DIR__ . '/GoalController.php';
/** Dedicated MVC endpoint for the Progress entity; GoalController enforces ownership and validation. */
class ProgressController
{
    public function create(): void { (new GoalController())->addProgress(); }
}
