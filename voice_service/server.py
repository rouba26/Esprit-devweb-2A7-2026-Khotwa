"""Local-only speech-to-text. No cloud API or clinical inference."""
from pathlib import Path
import hmac
import os
import secrets
import tempfile
import threading

from flask import Flask, jsonify, request
from faster_whisper import WhisperModel
from faster_whisper.audio import decode_audio
from waitress import serve

ROOT = Path(__file__).resolve().parent.parent
TOKEN_PATH = ROOT / "storage" / "voice_token.txt"
MAX_BYTES = 8 * 1024 * 1024
MAX_SECONDS = 90
app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = MAX_BYTES + 64 * 1024
lock = threading.Lock()
model = None

def token():
    TOKEN_PATH.parent.mkdir(exist_ok=True)
    if not TOKEN_PATH.exists():
        with TOKEN_PATH.open("x", encoding="ascii") as f:
            f.write(secrets.token_hex(32))
        try:
            TOKEN_PATH.chmod(0o600)
        except OSError:
            pass
    return TOKEN_PATH.read_text(encoding="ascii").strip()

TOKEN = token()

@app.before_request
def authorize():
    supplied = request.headers.get("X-Khotwa-Voice-Token", "")
    if not hmac.compare_digest(supplied, TOKEN):
        return jsonify(error="Access denied."), 403

@app.after_request
def no_cache(response):
    response.headers["Cache-Control"] = "no-store"
    return response

@app.get("/health")
def health():
    return jsonify(ready=model is not None)

@app.errorhandler(413)
def too_large(_):
    return jsonify(error="Audio too large (8 MB maximum)."), 413

@app.post("/transcribe")
def transcribe():
    if model is None:
        return jsonify(error="The speech model is loading."), 503
    recording = request.files.get("audio")
    language = request.form.get("language", "fr")
    if recording is None or language not in {"fr", "ar", "en"}:
        return jsonify(error="Invalid audio or language."), 400
    if not lock.acquire(blocking=False):
        return jsonify(error="A transcription is already running."), 429
    try:
        # Temporary file removed on success and error. Audio/text never logged or retained.
        with tempfile.TemporaryDirectory(prefix="khotwa-voice-") as folder:
            path = Path(folder) / "recording"
            recording.save(path)
            if not 0 < path.stat().st_size <= MAX_BYTES:
                return jsonify(error="Empty audio or file too large."), 400
            try:
                audio = decode_audio(str(path), sampling_rate=16000)
            except Exception:
                return jsonify(error="Unreadable audio format."), 400
            duration = len(audio) / 16000
            if duration < 0.5 or duration > MAX_SECONDS:
                return jsonify(error="Allowed duration: 0.5 to 90 seconds."), 400
            segments, _ = model.transcribe(audio, language=language, beam_size=3,
                                           vad_filter=True, condition_on_previous_text=False)
            result = " ".join(s.text.strip() for s in segments).strip()
            if not result:
                return jsonify(error="No speech detected. Try again."), 422
            return jsonify(text=result[:10000], duration=round(duration, 1))
    except Exception:
        return jsonify(error="Transcription failed. Try again or type manually."), 500
    finally:
        lock.release()

if __name__ == "__main__":
    # First launch downloads model weights only. Inference is entirely local.
    print("Chargement du modèle Whisper multilingue (base)...", flush=True)
    model = WhisperModel("base", device="cpu", compute_type="int8",
                         download_root=str(ROOT / "storage" / "voice_models"))
    print("Khotwa Voice prêt sur 127.0.0.1:8765", flush=True)
    serve(app, host="127.0.0.1", port=8765, threads=2)
