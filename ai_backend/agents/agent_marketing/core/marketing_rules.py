"""Aturan awal Marketing Agent DIMSY. Nilai promo adalah konfigurasi contoh, perlu ACC owner."""
from datetime import date
DEFAULT_PROMO_CONFIG = {"minimum_transaction": 100000, "minimum_margin_percent": 25, "maximum_discount_percent": 10}
EVENTS = {"payday": {"name": "Promo Gajian", "description": "Momentum sekitar tanggal gajian", "start_day": 25, "end_day": 28},
          "double_date": {"name": "Tanggal Kembar", "description": "Kampanye pada tanggal dengan angka kembar"},
          "weekend": {"name": "Weekend Dimsum Treat", "description": "Kampanye akhir pekan"},
          "ramadan": {"name": "Ramadan Dimsum Sharing", "description": "Kampanye selama Ramadan"}}
def detect_events(target_date=None):
    d = target_date or date.today()
    events=[]
    if d.day in (25,26,27,28): events.append("payday")
    if d.day == d.month: events.append("double_date")
    if d.weekday() >= 5: events.append("weekend")
    return [{"event_key": k, **EVENTS[k]} for k in events]
def evaluate_transaction(amount, margin_percent, config=None):
    cfg = {**DEFAULT_PROMO_CONFIG, **(config or {})}
    reasons=[]
    if float(amount) < float(cfg["minimum_transaction"]): reasons.append("Nilai transaksi belum mencapai minimum pembelian.")
    if float(margin_percent) < float(cfg["minimum_margin_percent"]): reasons.append("Margin transaksi di bawah batas minimum.")
    return {"eligible": not reasons, "reasons": reasons, "config": cfg}
def recommend_event_campaign(event_key):
    if event_key not in EVENTS: raise ValueError(f"Event tidak dikenal: {event_key}")
    return {"event_key": event_key, **EVENTS[event_key]}
