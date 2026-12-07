from typing import Tuple
import requests

API_BASE_URL = "http://face-chat-recognition.test/api"
API_KEY = "bimodal-local-secret-2026"
SESSION_ID = 4   # Week 3 (Active)
USER_ID = 3      # Change to match Student User's ID in your users table

HEADERS = {
    "X-API-KEY": API_KEY,
    "Accept": "application/json",
    "Content-Type": "application/json",
}


def analyze_chat_sentiment(message: str) -> Tuple[str, float]:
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


def main() -> None:
    res = requests.get(f"{API_BASE_URL}/sessions/{SESSION_ID}/summary", headers=HEADERS, timeout=5)
    if res.status_code != 200:
        print(f"[API Error] HTTP {res.status_code}: {res.text}")
        return

    data = res.json()
    print(f"[Connected] Session #{data['session_id']}: {data['title']}")
    print("Type a chat message and press Enter (type 'exit' to quit):\n")

    while True:
        msg = input("Chat > ").strip()
        if not msg:
            continue
        if msg.lower() == "exit":
            break

        sentiment, confidence = analyze_chat_sentiment(msg)
        post = requests.post(
            f"{API_BASE_URL}/sessions/{SESSION_ID}/chat-logs",
            headers=HEADERS,
            json={
                "user_id": USER_ID,
                "message": msg,
                "sentiment": sentiment,
                "confidence": confidence,
            },
            timeout=5,
        )

        if post.status_code == 201:
            print(f"  -> Saved as {sentiment.upper()} ({confidence * 100:.1f}%)\n")
        else:
            print(f"  -> Error {post.status_code}: {post.text}\n")


if __name__ == "__main__":
    main()