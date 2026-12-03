import threading
import time
from typing import Tuple

import cv2
import requests
from PIL import Image

# ==========================================
# Configuration (Matches your Laravel .env)
# ==========================================
API_BASE_URL = "http://face-chat-recognition.test/api"
API_KEY = "bimodal-local-secret-2026"
SESSION_ID = 4   # Week 3 (Active)
USER_ID = 3      # Student User
SEND_INTERVAL_SECONDS = 3.0

HEADERS = {
    "X-API-KEY": API_KEY,
    "Accept": "application/json",
    "Content-Type": "application/json",
}

EMOTION_MAP = {
    "happy": "happy",
    "neutral": "neutral",
    "surprise": "surprised",
    "surprised": "surprised",
    "sad": "sad",
    "angry": "angry",
    "fear": "fear",
    "disgust": "disgust",
}

HOTKEY_EMOTIONS = {
    ord("1"): ("happy", 0.95),
    ord("2"): ("neutral", 0.90),
    ord("3"): ("surprised", 0.92),
    ord("4"): ("sad", 0.91),
    ord("5"): ("angry", 0.93),
    ord("6"): ("fear", 0.89),
    ord("7"): ("disgust", 0.90),
}


def load_emotion_classifier():
    """Load PyTorch ViT facial emotion classifier; falls back cleanly if offline."""
    try:
        from transformers import pipeline

        print("[Init] Loading PyTorch facial emotion model (first run downloads ~340MB)...")
        clf = pipeline(
            "image-classification",
            model="dima806/facial_emotions_image_detection",
        )
        print("[Init] Facial emotion model ready.")
        return clf
    except Exception as exc:
        print(f"[Warn] Running without HuggingFace model ({exc}). Use hotkeys 1-7 in webcam window.")
        return None


def analyze_chat_sentiment(message: str) -> Tuple[str, float]:
    """Classify chat sentiment (English + Indonesian) matching Laravel's lexicon."""
    text = message.lower()

    positive_words = [
        "clear", "great", "thanks", "thank", "good", "helpful",
        "understand", "understood", "got it", "nice", "smooth",
        "awesome", "love", "paham", "jelas", "bagus", "terima kasih",
    ]
    negative_words = [
        "confused", "confusing", "error", "stuck", "hard", "difficult",
        "problem", "issue", "unclear", "lost", "fail", "broken",
        "slow", "bingung", "susah", "sulit", "gagal",
    ]

    pos_hits = sum(1 for w in positive_words if w in text)
    neg_hits = sum(1 for w in negative_words if w in text)

    if pos_hits > neg_hits:
        return "positive", round(min(0.97, 0.82 + pos_hits * 0.05), 4)
    if neg_hits > pos_hits:
        return "negative", round(min(0.96, 0.80 + neg_hits * 0.05), 4)
    return "neutral", 0.8500


def verify_api_connection() -> bool:
    """Check Laravel API reachability and X-API-KEY before starting camera."""
    url = f"{API_BASE_URL}/sessions/{SESSION_ID}/summary"
    try:
        res = requests.get(url, headers=HEADERS, timeout=5)
        if res.status_code == 200:
            data = res.json()
            print(f"[API Connected] Session #{data['session_id']}: {data['title']} ({data['status']})")
            print(f"[API Stats] Face logs: {data['total_face_logs']} | Chat logs: {data['total_chat_logs']}")
            return True
        print(f"[API Error] HTTP {res.status_code}: {res.text}")
        return False
    except requests.RequestException as exc:
        print(f"[Connection Error] Could not reach {url}: {exc}")
        return False


def post_face_log(emotion: str, confidence: float) -> None:
    url = f"{API_BASE_URL}/sessions/{SESSION_ID}/face-logs"
    payload = {
        "user_id": USER_ID,
        "emotion": emotion,
        "confidence": round(float(confidence), 4),
    }
    try:
        res = requests.post(url, headers=HEADERS, json=payload, timeout=5)
        if res.status_code == 201:
            print(f"[Face -> Laravel] {emotion.upper()} ({confidence * 100:.1f}%)")
        else:
            print(f"[Face Error] HTTP {res.status_code}: {res.text}")
    except requests.RequestException as exc:
        print(f"[Face Network Error] {exc}")


def post_chat_log(message: str) -> None:
    sentiment, confidence = analyze_chat_sentiment(message)
    url = f"{API_BASE_URL}/sessions/{SESSION_ID}/chat-logs"
    payload = {
        "user_id": USER_ID,
        "message": message,
        "sentiment": sentiment,
        "confidence": confidence,
    }
    try:
        res = requests.post(url, headers=HEADERS, json=payload, timeout=5)
        if res.status_code == 201:
            print(f"[Chat -> Laravel] '{message}' => {sentiment.upper()} ({confidence * 100:.1f}%)")
        else:
            print(f"[Chat Error] HTTP {res.status_code}: {res.text}")
    except requests.RequestException as exc:
        print(f"[Chat Network Error] {exc}")


def chat_input_worker(stop_event: threading.Event) -> None:
    """Background thread allowing live chat input while webcam runs."""
    print("\n--- Live Chat Console Ready ---")
    print("Type a message and press Enter to stream sentiment (or 'exit' to quit):\n")
    while not stop_event.is_set():
        try:
            msg = input().strip()
        except EOFError:
            break
        if not msg:
            continue
        if msg.lower() == "exit":
            stop_event.set()
            break
        post_chat_log(msg)


def main() -> None:
    if not verify_api_connection():
        return

    classifier = load_emotion_classifier()
    face_cascade = cv2.CascadeClassifier(
        cv2.data.haarcascades + "haarcascade_frontalface_default.xml"
    )

    cap = cv2.VideoCapture(0)
    if not cap.isOpened():
        print("[Error] Cannot open webcam (index 0).")
        return

    stop_event = threading.Event()
    threading.Thread(target=chat_input_worker, args=(stop_event,), daemon=True).start()

    last_sent_time = 0.0
    current_emotion = "neutral"
    current_confidence = 0.88

    print("[Webcam] Press 1-7 to override emotion manually, or 'q' in the video window to quit.")

    while not stop_event.is_set():
        ret, frame = cap.read()
        if not ret:
            break

        gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
        faces = face_cascade.detectMultiScale(gray, scaleFactor=1.2, minNeighbors=5, minSize=(80, 80))

        now = time.time()
        should_send = (now - last_sent_time) >= SEND_INTERVAL_SECONDS

        for (x, y, w, h) in faces:
            cv2.rectangle(frame, (x, y), (x + w, y + h), (79, 70, 229), 2)

            if should_send and classifier is not None:
                face_crop = frame[y : y + h, x : x + w]
                rgb_face = Image.fromarray(cv2.cvtColor(face_crop, cv2.COLOR_BGR2RGB))
                preds = classifier(rgb_face, top_k=1)
                if preds:
                    raw_label = preds[0]["label"].lower()
                    current_emotion = EMOTION_MAP.get(raw_label, "neutral")
                    current_confidence = float(preds[0]["score"])

            label_text = f"{current_emotion.upper()} ({current_confidence * 100:.1f}%)"
            cv2.putText(
                frame,
                label_text,
                (x, max(25, y - 10)),
                cv2.FONT_HERSHEY_SIMPLEX,
                0.7,
                (16, 185, 129),
                2,
            )

        if len(faces) > 0 and should_send:
            post_face_log(current_emotion, current_confidence)
            last_sent_time = now

        cv2.putText(
            frame,
            "1:Happy 2:Neutral 3:Surprised 4:Sad 5:Angry 6:Fear 7:Disgust | Q:Quit",
            (10, frame.shape[0] - 12),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.48,
            (255, 255, 255),
            1,
        )

        cv2.imshow("Bimodal Live Feed - Face Expression Recognition", frame)

        key = cv2.waitKey(1) & 0xFF
        if key == ord("q"):
            stop_event.set()
            break
        elif key in HOTKEY_EMOTIONS:
            current_emotion, current_confidence = HOTKEY_EMOTIONS[key]
            post_face_log(current_emotion, current_confidence)
            last_sent_time = time.time()

    cap.release()
    cv2.destroyAllWindows()
    print("[Stopped] Live bimodal client closed.")


if __name__ == "__main__":
    main()