<?php
declare(strict_types=1);
class ChatService
{
    public function reply(string $question, array $history): string
    {
        $config = require __DIR__.'/../config/ai.php';
        if (!$config['enabled'] || !$config['demo_mode'] || !$config['api_key'] || !function_exists('curl_init')) {
            throw new RuntimeException('AI unavailable: check the server configuration.');
        }
        $messages = [['role'=>'system','content'=>'Tu es assistant de navigation Khotwa, projet universitaire de prévention des addictions. Réponds dans la langue de la question, y compris arabe tunisien. Annuaire: medical_network; patient: my_appointments; professionnel: professional_appointments, professional_agenda; outils: medical_tools. Réservation auprès des professionnels validés, créneaux de 30 minutes, confirmation par le professionnel,  après rendez-vous terminé et validation admin. Vidéo accessible aux participants de dix minutes avant à dix minutes après le créneau. Ne donne aucun diagnostic, prescription ou conseil médical personnalisé, ne prétends pas effectuer une réservation ni accéder aux dossiers. Ne demande aucune donnée personnelle. Si question urgente de santé, oriente vers les services locaux compétents.']];
        foreach (array_slice($history,-8) as $entry) { $messages[]=$entry; }
        $messages[]=['role'=>'user','content'=>$question];
        $curl=curl_init('https://api.openai.com/v1/chat/completions');
        if ($curl===false) { throw new RuntimeException('The assistant is not available right now.'); }
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$config['api_key']],CURLOPT_POSTFIELDS=>json_encode(['model'=>getenv('KHOTWA_CHAT_MODEL') ?: 'gpt-4o-mini','messages'=>$messages,'max_tokens'=>400],JSON_THROW_ON_ERROR)]);
        $raw=curl_exec($curl);
        $status=curl_getinfo($curl,CURLINFO_HTTP_CODE);
        curl_close($curl);
        $data=is_string($raw)?json_decode($raw,true):null;
        $answer=$data['choices'][0]['message']['content']??null;
        if ($status!==200 || !is_string($answer) || trim($answer)==='') { throw new RuntimeException('IA indisponible (HTTP '.$status.'). Vérifiez la clé, les crédits et la connexion.'); }
        return $answer;
    }
}
