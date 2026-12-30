<details class="m2-voice" id="voice-panel" aria-labelledby="voice-title">
  <summary class="m2-voice-summary">
    <span class="m2-mic-mark" aria-hidden="true">🎙</span>
    <span><strong id="voice-title">Voice-to-Consultation</strong><small>Dictate a field and review the transcription.</small></span>
    <span id="voice-status" class="m2-voice-status" role="status">Checking…</span>
  </summary>
  <div class="m2-voice-body">
    <div class="m2-wave" aria-hidden="true"><?php for($i=0;$i<24;$i++): ?><i style="--i:<?= $i ?>;--h:<?= 8+($i*13%26) ?>px"></i><?php endfor; ?></div>
    <div class="m2-voice-controls">
      <div class="mn-field"><label for="voice-field">Field to complete</label><select id="voice-field"><option value="motif">Reason</option><option value="symptomes">Symptoms</option><option value="diagnostic">Diagnosis</option><option value="traitement">Treatment and recommendations</option></select></div>
      <div class="mn-field"><label for="voice-language">Dictation language</label><select id="voice-language"><option value="fr"<?= lang()==='fr'?' selected':'' ?>>Français</option><option value="ar"<?= lang()==='ar'?' selected':'' ?>>العربية</option><option value="en"<?= lang()==='en'?' selected':'' ?>>English</option></select></div>
    </div>
    <label class="m2-consent"><input id="voice-consent" type="checkbox"> Authorized dictation only. Use fictional data for the demonstration.</label>
    <div class="m2-voice-actions">
      <button type="button" class="btn btn-primary" id="voice-start" disabled>Record</button>
      <button type="button" class="mn-btn-soft" id="voice-stop" disabled>Stop</button>
      <button type="button" class="mn-btn-soft" id="voice-check">Check service</button>
      <span id="voice-timer" aria-label="Recording duration">00:00 / 01:30</span>
    </div>
    <p id="voice-message" class="pp-note" role="status" aria-live="polite">Start the local Python service first.</p>
    <div id="voice-preview" hidden>
      <div class="mn-field"><label for="voice-text">Transcription to review</label><textarea id="voice-text" rows="4" maxlength="10000"></textarea></div>
      <div class="m2-voice-actions"><button type="button" class="btn btn-primary" id="voice-apply">Insert into field</button><button type="button" class="mn-btn-soft" id="voice-discard">Discard</button></div>
    </div>
    <small class="pp-note">Local Whisper transcription. No retained audio. No automatic diagnosis.</small>
  </div>
</details>
