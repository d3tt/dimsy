"""Kalkulasi diskon bundling yang dapat dikustomisasi per permintaan owner."""
def calculate_bundle_price(normal_price, total_hpp, discount_percent=0, minimum_margin_percent=25, max_discount_percent=30):
    normal_price = float(normal_price); total_hpp = float(total_hpp)
    discount_percent = float(discount_percent); minimum_margin_percent = float(minimum_margin_percent); max_discount_percent = float(max_discount_percent)
    if normal_price <= 0 or total_hpp < 0:
        raise ValueError("Harga normal harus > 0 dan HPP tidak boleh negatif.")
    if not 0 <= discount_percent <= 100 or not 0 <= minimum_margin_percent < 100 or not 0 <= max_discount_percent <= 100:
        raise ValueError("Persentase diskon, margin, dan batas diskon harus berada pada rentang yang valid.")
    discount_amount = normal_price * discount_percent / 100
    promo_price = normal_price - discount_amount
    profit = promo_price - total_hpp
    margin = profit / promo_price * 100 if promo_price > 0 else -100
    min_price_for_margin = total_hpp / (1 - minimum_margin_percent / 100)
    max_allowed_discount = max(0.0, min(max_discount_percent, (1 - min_price_for_margin / normal_price) * 100))
    eligible = margin >= minimum_margin_percent and discount_percent <= max_discount_percent
    if total_hpp / normal_price * 100 > (100 - minimum_margin_percent):
        max_allowed_discount = 0.0
    return {"normal_price": round(normal_price, 2), "total_hpp": round(total_hpp, 2),
            "discount_percent": discount_percent, "discount_amount": round(discount_amount, 2),
            "promo_price": round(promo_price, 2), "estimated_profit": round(profit, 2),
            "margin_percent": round(margin, 2), "minimum_margin_percent": minimum_margin_percent,
            "max_allowed_discount_percent": round(max_allowed_discount, 2), "eligible": bool(eligible),
            "message": "Diskon memenuhi batas margin." if eligible else "Diskon tidak memenuhi batas margin atau melewati batas diskon. Sesuaikan persentase diskon."}
