<?php
declare(strict_types=1);

/**
 * Suivi longitudinal « Mon évolution ».
 *
 * Prépare, pour le graphique de la Vue d'ensemble, l'historique des évaluations d'UN utilisateur :
 * score global et score de chaque dimension comportementale, associés à la date de l'évaluation.
 *
 * Règles :
 * - lecture seule : les valeurs proviennent du profil enregistré avec chaque évaluation (assessments.profil),
 *   rien n'est recalculé ni modifié ;
 * - la liste reçue doit déjà être filtrée par user_id (AssessmentController::allOwn) ;
 * - une dimension non évaluée dans une évaluation reste absente : aucune valeur n'est inventée ;
 * - la dimension « motivation » (non notée) est exclue.
 */
final class EvolutionTracker
{
    /**
     * @param AssessmentModel[] $all évaluations de l'utilisateur connecté, ordre chronologique
     * @param float $m $e seuils actuels, utilisés seulement pour dessiner le cadre vide (aucune évaluation)
     */
    public static function build(array $all, float $m = 35, float $e = 65): array
    {
        $evals = [];
        $seen = [];   // dimensions that appear at least one time
        $modes = [];  // number of assessments for each type
        foreach ($all as $a) {
            $dims = [];
            foreach ($a->getDimensionPercents() as $d => $v) {
                if ($d === 'motivation' || !isset(SO_DIMENSIONS[$d]) || !is_numeric($v)) {
                    continue;
                }
                $dims[$d] = round((float) $v, 1);
                $seen[$d] = true;
            }
            // count the assessments of each type
            $mode = $a->getCategorie();
            if (!isset($modes[$mode])) {
                $modes[$mode] = 0;
            }
            $modes[$mode] = $modes[$mode] + 1;

            $ts = strtotime($a->getCreatedAt());
            if (!$ts) {
                $ts = 0;
            }
            $evals[] = [
                'id'     => $a->getId(),
                'mode'   => $mode,
                'label'  => date('d/m', $ts),
                'date'   => date('d/m/Y', $ts),
                'dateH'  => date('d/m/Y H:i', $ts),
                'global' => round($a->getPourcentage(), 1),
                'dims'   => (object) $dims,
                'm'      => $a->getSeuilModere(),
                'e'      => $a->getSeuilEleve(),
            ];
        }

        $metrics = ['global' => 'Overall score'];
        foreach (SO_DIMENSIONS as $d => $lbl) {
            if (isset($seen[$d])) {
                $metrics[$d] = $lbl;
            }
        }
        $modeList = [];
        foreach (SO_MODES as $code => $lbl) {
            if (isset($modes[$code])) {
                $modeList[$code] = ['label' => $lbl, 'n' => $modes[$code]];
            }
        }

        // type of the last assessment (selected by default)
        $lastMode = null;
        if (count($evals) > 0) {
            $last = $evals[count($evals) - 1];
            $lastMode = $last['mode'];
        }

        return [
            'evals'   => $evals,
            'modes'   => (object) $modeList,
            'mode'    => $lastMode,
            'metrics' => $metrics,
            'seuils'  => ['m' => $m, 'e' => $e],
        ];
    }

    /** Évaluations d'un type donné, dans l'ordre chronologique. */
    public static function ofMode(array $data, string $mode): array
    {
        $result = [];
        foreach ($data['evals'] as $eval) {
            if ($eval['mode'] === $mode) {
                $result[] = $eval;
            }
        }
        return $result;
    }
}
