<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/IntelligenceModel.php';
require_once __DIR__ . '/../models/WorldModel.php';

/** Recovery Intelligence: what changes over time, computed each time the page is opened. */
class IntelligenceController extends OrientationBase
{
    public function show(): void
    {
        $this->requireMember();
        $a = (new IntelligenceModel($this->db))->analyse($this->me());   // never an id sent by the browser
        $this->render('frontoffice/smart-orientation/intelligence', ['data' => $a['data'], 'r' => $a['result'], 'goalThemes' => WorldModel::catalogue()['themes']]);
    }
}
