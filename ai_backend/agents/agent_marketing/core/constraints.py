"""Aturan dasar Genetic Algorithm DIMSY. Nilai ini merupakan konfigurasi awal."""
MIN_PRODUCTS_PER_BUNDLE = 2
MAX_PRODUCTS_PER_BUNDLE = 3
MIN_PROFIT = 5000.0
MAX_FAMILY_PRODUCTS = 1
TOP_RECOMMENDATIONS = 3
# GA menghasilkan bundling harga normal; diskon dihitung terpisah oleh bundle_pricing.py
DISCOUNT_RATE = 0.0
PROFIT_WEIGHT = 0.70
POPULARITY_WEIGHT = 0.30
MAX_SHARED_PRODUCTS = 1
