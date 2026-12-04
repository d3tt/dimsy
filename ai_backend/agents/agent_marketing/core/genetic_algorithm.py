
import random
import pandas as pd

from fitness import evaluate_bundle
from constraints import (
    MAX_PRODUCTS_PER_BUNDLE,
    MIN_PRODUCTS_PER_BUNDLE,
    TOP_RECOMMENDATIONS
)

# =====================================
# PENGATURAN GENETIC ALGORITHM
# =====================================

POPULATION_SIZE = 100
GENERATIONS = 100
MUTATION_RATE = 0.10
RANDOM_SEED = 42

# Maksimal nama produk yang sama
# antara dua rekomendasi
MAX_SHARED_PRODUCTS = 1

random.seed(RANDOM_SEED)


# =====================================
# MEMBUAT INDIVIDU
# =====================================

def create_individual(total_products):

    jumlah = random.randint(
        MIN_PRODUCTS_PER_BUNDLE,
        MAX_PRODUCTS_PER_BUNDLE
    )

    return random.sample(
        range(total_products),
        jumlah
    )


# =====================================
# MEMBUAT POPULASI
# =====================================

def create_population(total_products):

    return [
        create_individual(total_products)
        for _ in range(POPULATION_SIZE)
    ]


# =====================================
# MENGHITUNG FITNESS
# =====================================

def calculate_fitness(products, individual):

    result = evaluate_bundle(
        products,
        individual
    )

    if result is None:
        return 0

    return result["fitness"]


# =====================================
# SELECTION
# =====================================

def selection(products, population):

    candidates = random.sample(
        population,
        min(3, len(population))
    )

    return max(
        candidates,
        key=lambda individual: calculate_fitness(
            products,
            individual
        )
    )


# =====================================
# CROSSOVER
# =====================================

def crossover(parent1, parent2, total_products):

    combined = list(set(parent1 + parent2))
    random.shuffle(combined)

    jumlah = random.randint(
        MIN_PRODUCTS_PER_BUNDLE,
        MAX_PRODUCTS_PER_BUNDLE
    )

    if len(combined) < jumlah:

        available = list(
            set(range(total_products)) - set(combined)
        )

        tambahan = random.sample(
            available,
            min(
                jumlah - len(combined),
                len(available)
            )
        )

        combined.extend(tambahan)

    return combined[:jumlah]


# =====================================
# MUTATION
# =====================================

def mutation(individual, total_products):

    child = individual.copy()

    if random.random() < MUTATION_RATE:

        available = list(
            set(range(total_products)) - set(child)
        )

        if available:

            if (
                len(child) < MAX_PRODUCTS_PER_BUNDLE
                and random.random() < 0.5
            ):

                child.append(
                    random.choice(available)
                )

            elif len(child) > MIN_PRODUCTS_PER_BUNDLE:

                child.pop(
                    random.randrange(len(child))
                )

            else:

                position = random.randrange(len(child))

                child[position] = random.choice(
                    available
                )

    return child


# =====================================
# MENGHITUNG KEMIRIPAN NAMA PRODUK
# =====================================

def count_shared_products(bundle_a, bundle_b):

    names_a = set(bundle_a)
    names_b = set(bundle_b)

    return len(names_a & names_b)


def get_product_names(products, indices):

    return set(
        products.iloc[list(indices)]["nama_produk"]
        .astype(str)
        .str.strip()
        .tolist()
    )


# =====================================
# MEMILIH REKOMENDASI BERAGAM
# =====================================

def select_diverse_recommendations(
    products,
    candidate_pool
):

    sorted_candidates = sorted(
        candidate_pool.items(),
        key=lambda item: item[1]["fitness"],
        reverse=True
    )

    selected = []

    for indices, result in sorted_candidates:

        if len(selected) >= TOP_RECOMMENDATIONS:
            break

        current_names = get_product_names(
            products,
            indices
        )

        terlalu_mirip = False

        for old_indices, old_result in selected:

            old_names = get_product_names(
                products,
                old_indices
            )

            shared = count_shared_products(
                current_names,
                old_names
            )

            if shared > MAX_SHARED_PRODUCTS:
                terlalu_mirip = True
                break

        if not terlalu_mirip:

            selected.append(
                (indices, result)
            )

    return [
        result
        for _, result in selected
    ]


# =====================================
# MENJALANKAN GENETIC ALGORITHM
# =====================================

def run_genetic_algorithm(products):

    total_products = len(products)
    if not {"nama_produk", "kategori", "harga_jual", "hpp", "total_terjual"}.issubset(products.columns):
        raise ValueError("Dataset GA belum memiliki kolom wajib. Jalankan data_cleaning.py terlebih dahulu.")
    products = products.reset_index(drop=True)

    if total_products < MIN_PRODUCTS_PER_BUNDLE:
        return []

    population = create_population(
        total_products
    )

    candidate_pool = {}

    for generation in range(GENERATIONS):

        new_population = []

        # Simpan kandidat valid
        for individual in population:

            key = tuple(sorted(individual))

            result = evaluate_bundle(
                products,
                individual
            )

            if result is not None:

                candidate_pool[key] = result

        # Elitism
        best_individual = max(
            population,
            key=lambda individual: calculate_fitness(
                products,
                individual
            )
        )

        new_population.append(
            best_individual.copy()
        )

        # Membentuk generasi baru
        while len(new_population) < POPULATION_SIZE:

            parent1 = selection(
                products,
                population
            )

            parent2 = selection(
                products,
                population
            )

            child = crossover(
                parent1,
                parent2,
                total_products
            )

            child = mutation(
                child,
                total_products
            )

            new_population.append(child)

        population = new_population

        # Menampilkan perkembangan generasi
        if (generation + 1) % 10 == 0:

            best_fitness = max(
                calculate_fitness(
                    products,
                    individual
                )
                for individual in population
            )

            print(
                f"Generasi {generation + 1}: "
                f"Fitness terbaik = {best_fitness:.2f}"
            )

    # Simpan kandidat generasi terakhir
    for individual in population:

        key = tuple(sorted(individual))

        result = evaluate_bundle(
            products,
            individual
        )

        if result is not None:

            candidate_pool[key] = result

    # Pilih rekomendasi terbaik dan beragam
    recommendations = select_diverse_recommendations(
        products,
        candidate_pool
    )

    return recommendations


# =====================================
# PENGUJIAN MANDIRI
# =====================================

if __name__ == "__main__":

    products = pd.read_csv(
        "data/dataset_ga_hasil_cleaning.csv"
    )

    print("\n===== GENETIC ALGORITHM DIMSY =====")

    results = run_genetic_algorithm(products)

    if not results:

        print(
            "Tidak ditemukan bundling yang memenuhi aturan."
        )

    else:

        for nomor, item in enumerate(results, start=1):

            print(
                f"\n--- REKOMENDASI {nomor} ---"
            )

            print("Produk:", item["produk"])
            print("Kategori:", item["kategori"])

            print(
                "Jumlah produk:",
                item["jumlah_produk"]
            )

            print(
                "Jumlah Family:",
                item["jumlah_family"]
            )

            print(
                f"Harga normal: Rp{item['total_harga_normal']:,.0f}"
            )

            print(
                f"Total HPP: Rp{item['total_hpp']:,.0f}"
            )

            print(
                f"Estimasi laba: Rp{item['estimasi_laba']:,.0f}"
            )

            print(
                f"Total terjual: {item['total_popularitas']:.0f}"
            )

            print(
                f"Fitness: {item['fitness']:.2f}"
            )

            print(
                f"Skor laba: {item['profit_score']:.4f}"
            )

            print(
                f"Skor popularitas: {item['popularity_score']:.4f}"
            )

    print("\n===== PROSES SELESAI =====")
