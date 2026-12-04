import json
import os
import urllib.request
from pathlib import Path


def _muat_env(path: Path) -> None:
    """Baca kunci API dari ai_backend/.env (file ini tidak ikut ke GitHub)."""
    if not path.exists():
        return
    for baris in path.read_text(encoding="utf-8").splitlines():
        baris = baris.strip()
        if not baris or baris.startswith("#") or "=" not in baris:
            continue
        nama, nilai = baris.split("=", 1)
        os.environ.setdefault(nama.strip(), nilai.strip().strip('"').strip("'"))


_muat_env(Path(__file__).resolve().parent / ".env")

LLM_PROVIDER = "groq"

GROQ_API_KEY       = os.getenv("GROQ_API_KEY", "")
GEMINI_API_KEY     = os.getenv("GEMINI_API_KEY", "")
OPENROUTER_API_KEY = os.getenv("OPENROUTER_API_KEY", "")
TAVILY_API_KEY     = os.getenv("TAVILY_API_KEY", "")

GROQ_MODEL       = "openai/gpt-oss-120b"
GEMINI_MODEL     = "gemini-2.5-flash"
OPENROUTER_MODEL = "nvidia/nemotron-3.5-super-vl:free"

TIMEOUT_DETIK = 15


def _key_valid(key: str) -> bool:
    k = key.strip()
    return bool(k) and not k.startswith("MASUKKAN_")


def cari_referensi_tavily(query: str) -> str:
    if not _key_valid(TAVILY_API_KEY):
        return ""
    try:
        url = "https://api.tavily.com/search"
        payload = {
            "api_key": TAVILY_API_KEY.strip(),
            "query": query,
            "search_depth": "basic",
            "max_results": 2
        }
        req = urllib.request.Request(url, data=json.dumps(payload).encode("utf-8"), headers={"Content-Type": "application/json"})
        with urllib.request.urlopen(req, timeout=3) as resp:
            data = json.loads(resp.read().decode("utf-8"))
            return "\n".join([f"- {r.get('title')}: {r.get('content')}" for r in data.get("results", [])])
    except Exception:
        return ""


def panggil_llm(system_prompt: str, pesan_user: str, riwayat: list = None) -> str:
    provider = LLM_PROVIDER.lower().strip()
    riwayat = riwayat or []

    messages_payload = [{"role": "system", "content": system_prompt}]
    for item in riwayat[-2:]:
        if item.get("pertanyaan"):
            messages_payload.append({"role": "user", "content": item["pertanyaan"]})
        if item.get("jawaban"):
            messages_payload.append({"role": "assistant", "content": item["jawaban"]})
    messages_payload.append({"role": "user", "content": pesan_user})

    try:
        if provider == "groq" and _key_valid(GROQ_API_KEY):
            url = "https://api.groq.com/openai/v1/chat/completions"
            payload = {
                "model": GROQ_MODEL,
                "messages": messages_payload,
                "temperature": 0.2,
                "max_tokens": 450
            }
            headers = {
                "Content-Type": "application/json",
                "Authorization": f"Bearer {GROQ_API_KEY.strip()}",
                "User-Agent": "DimsyAI/1.0"
            }
            req = urllib.request.Request(url, data=json.dumps(payload).encode("utf-8"), headers=headers)
            with urllib.request.urlopen(req, timeout=TIMEOUT_DETIK) as resp:
                res_data = json.loads(resp.read().decode("utf-8"))
                return res_data["choices"][0]["message"]["content"].replace("**", "").replace("*", "")

        elif provider == "gemini" and _key_valid(GEMINI_API_KEY):
            url = f"https://generativelanguage.googleapis.com/v1beta/models/{GEMINI_MODEL}:generateContent?key={GEMINI_API_KEY.strip()}"
            hist_teks = "\n".join([f"Owner: {m.get('pertanyaan')}\nDimsy: {m.get('jawaban')}" for m in riwayat[-2:]])
            full_text = f"{system_prompt}\n\nRIWAYAT OBROLAN:\n{hist_teks}\n\nPertanyaan Owner: {pesan_user}"
            payload = {"contents": [{"parts": [{"text": full_text}]}]}
            req = urllib.request.Request(url, data=json.dumps(payload).encode("utf-8"), headers={"Content-Type": "application/json"})
            with urllib.request.urlopen(req, timeout=TIMEOUT_DETIK) as resp:
                res_data = json.loads(resp.read().decode("utf-8"))
                return res_data["candidates"][0]["content"]["parts"][0]["text"].replace("**", "").replace("*", "")

        elif provider == "openrouter" and _key_valid(OPENROUTER_API_KEY):
            url = "https://openrouter.ai/api/v1/chat/completions"
            payload = {
                "model": OPENROUTER_MODEL,
                "messages": messages_payload,
                "temperature": 0.2,
                "max_tokens": 450
            }
            headers = {
                "Content-Type": "application/json",
                "Authorization": f"Bearer {OPENROUTER_API_KEY.strip()}",
                "HTTP-Referer": "http://localhost:8080",
                "X-Title": "Dimsy AI Dapoyumya"
            }
            req = urllib.request.Request(url, data=json.dumps(payload).encode("utf-8"), headers=headers)
            with urllib.request.urlopen(req, timeout=TIMEOUT_DETIK) as resp:
                res_data = json.loads(resp.read().decode("utf-8"))
                return res_data["choices"][0]["message"]["content"].replace("**", "").replace("*", "")

    except Exception as e:
        print(f"[Fast Fallback] Beralih otomatis ke algoritma lokal ({e})")

    return ""