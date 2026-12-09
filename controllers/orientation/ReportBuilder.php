<?php
declare(strict_types=1);

// Builds the PDF report of an assessment
class ReportBuilder
{
    // Color of the global bar for each level (red, green, blue between 0 and 1)
    private const COLORS = [
        'faible' => [0.18, 0.49, 0.31],
        'modere' => [0.84, 0.61, 0.41],
        'eleve' => [0.70, 0.22, 0.18],
    ];

    public static function build(AssessmentModel $a, array $d): string
    {
        $grey = [0.4, 0.45, 0.43];
        $dark = [0.13, 0.17, 0.16];
        $green = [0.09, 0.24, 0.21];

        $pdf = new SimplePdf('KHOTWA · Résultat indicatif, pas un diagnostic · Urgence : 190 (SAMU)');

        // ----- Title
        $mode = '';
        if (array_key_exists($a->getCategorie(), SO_MODES)) {
            $mode = SO_MODES[$a->getCategorie()];
        }
        $pdf->para('KHOTWA · Smart Orientation', 18, true, $green);
        $pdf->para('Rapport personnel généré le ' . date('d/m/Y à H:i') . ' · Évaluation du ' . date('d/m/Y', strtotime($a->getCreatedAt())) . ' · ' . $mode, 9, false, $grey);
        $pdf->space(6);
        $pdf->para('Ce document est confidentiel. Il présente un résultat indicatif destiné à t\'aider à faire le point : il ne remplace pas un avis médical.', 9, false, $grey);

        // ----- Global result
        $pdf->heading('Résultat global');
        $pdf->bar('Score global', $a->getPourcentage(), self::COLORS[$a->getNiveau()]);
        $pdf->space(6);
        $seuils = ' (seuils : modéré à partir de ' . self::n($a->getSeuilModere()) . ' %, élevé à partir de ' . self::n($a->getSeuilEleve()) . ' %)';
        $pdf->para('Niveau d\'orientation : ' . SO_NIVEAUX[$a->getNiveau()] . $seuils, 10, true);
        $pdf->para((string) $a->getRecommandation());
        $pdf->para($a->getNbQuestions() . ' questions présentées par le questionnaire adaptatif.', 9, false, $grey);

        // ----- Categories
        $pdf->heading('Résultats par catégorie');
        foreach ($a->getCategoryPercents() as $category => $pct) {
            $name = $category;
            if (array_key_exists($category, SO_CATEGORIES)) {
                $name = SO_CATEGORIES[$category];
            }
            $pdf->bar($name, (float) $pct, $green);
        }

        // ----- Dimensions (biggest first)
        $pdf->heading('Dimensions comportementales');
        $dimensions = $a->getDimensionPercents();
        arsort($dimensions);
        foreach ($dimensions as $dimension => $pct) {
            $name = $dimension;
            if (array_key_exists($dimension, SO_DIMENSIONS)) {
                $name = SO_DIMENSIONS[$dimension];
            }
            $pdf->bar($name, (float) $pct, [0.56, 0.72, 0.63]);
        }

        // ----- Patterns
        $pdf->heading('Tendances identifiées');
        if (count($d['patterns']) == 0) {
            $pdf->para('Aucune tendance particulière ne ressort de tes réponses.');
        }
        foreach ($d['patterns'] as $pattern) {
            $pdf->para($pattern['pattern_nom'] . ' — correspondance ' . self::n((float) $pattern['score_correspondance']) . ' %', 10, true);
            $pdf->para($pattern['explication'], 9, false, [0.3, 0.35, 0.33], 10);
        }

        // ----- Recommendations (not the alternatives)
        $pdf->heading('Recommandations');
        foreach ($d['recos'] as $reco) {
            if ($reco['est_alternative']) {
                continue;
            }
            $pdf->para('• ' . $reco['titre'], 10, true);
            $pdf->para($reco['action_concrete'], 9, false, $dark, 10);
            if ($reco['raisons']) {
                $pdf->para('Pourquoi : ' . implode(' ', $reco['raisons']), 8, false, $grey, 10);
            }
        }

        // ----- Evolution compared to the previous assessment
        $pdf->heading('Évolution');
        if ($d['cmp']) {
            $cmp = $d['cmp'];

            $sign = '';
            if ($cmp['global'] >= 0) {
                $sign = '+';
            }
            $previousDate = date('d/m/Y', strtotime($d['prev']->getCreatedAt()));
            $before = SO_NIVEAUX[$cmp['niveau'][0]];
            $after = SO_NIVEAUX[$cmp['niveau'][1]];
            $pdf->para('Par rapport à l\'évaluation du ' . $previousDate . ' : ' . $sign . self::n($cmp['global']) . ' points (niveau ' . $before . ' → ' . $after . ').');

            foreach ($cmp['categories'] as $category => $values) {
                if ($values['delta'] === null) {
                    continue;
                }
                $name = $category;
                if (array_key_exists($category, SO_CATEGORIES)) {
                    $name = SO_CATEGORIES[$category];
                }
                $sign = '';
                if ($values['delta'] >= 0) {
                    $sign = '+';
                }
                $line = $name . ' : ' . self::n($values['avant']) . ' % → ' . self::n($values['apres']) . ' % (' . $sign . self::n($values['delta']) . ')';
                $pdf->para($line, 9, false, $dark, 10);
            }

            if ($cmp['patterns']['nouveaux']) {
                $pdf->para('Nouvelles tendances : ' . implode(', ', $cmp['patterns']['nouveaux']), 9, false, $dark, 10);
            }
            if ($cmp['patterns']['disparus']) {
                $pdf->para('Tendances qui ne ressortent plus : ' . implode(', ', $cmp['patterns']['disparus']), 9, false, $dark, 10);
            }
        } else {
            $pdf->para('Première évaluation de ce type : pas encore de comparaison possible.');
        }

        if ($d['signal']) {
            $pdf->para('Signal : ' . $d['signal']['explication'], 9, false, $grey);
        }

        // ----- Help
        $pdf->heading('Besoin d\'aide maintenant ?');
        $pdf->para('En cas d\'urgence, appelle le 190 (SAMU). Tu peux aussi parler à un professionnel de santé.');

        return $pdf->output();
    }

    // Number with 1 decimal, without useless zeros (12,0 -> 12)
    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
    }
}
