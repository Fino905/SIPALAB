import mysql.connector
import matplotlib.pyplot as plt
from pathlib import Path

# Menentukan folder utama project
BASE_DIR = Path(__file__).resolve().parent.parent

# Folder untuk menyimpan hasil grafik
FOLDER_GRAFIK = BASE_DIR / "assets" / "images" / "grafik"
FOLDER_GRAFIK.mkdir(parents=True, exist_ok=True)

db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="sipalab"
)

cursor = db.cursor()

# ==============================
# GRAFIK JUMLAH ALAT PER KATEGORI
# ==============================

cursor.execute("""
    SELECT 
        kategori_alat.nama_kategori,
        SUM(alat.jumlah_stok)
    FROM alat
    JOIN kategori_alat
        ON alat.kategori_id = kategori_alat.id
    GROUP BY kategori_alat.id
    ORDER BY kategori_alat.nama_kategori
""")

data_kategori = cursor.fetchall()

kategori = []
jumlah_alat = []

for row in data_kategori:
    kategori.append(row[0])
    jumlah_alat.append(row[1])


plt.figure(figsize=(8, 5))

plt.bar(kategori, jumlah_alat)

plt.title("Jumlah Alat Berdasarkan Kategori")
plt.xlabel("Kategori")
plt.ylabel("Jumlah Alat")

plt.xticks(rotation=30)

plt.tight_layout()

path_kategori = FOLDER_GRAFIK / "alat_per_kategori.png"

plt.savefig(path_kategori)
plt.close()

print("Grafik kategori berhasil dibuat.")


# ==============================
# GRAFIK STATUS PEMINJAMAN
# ==============================

cursor.execute("""
    SELECT 
        status,
        COUNT(*)
    FROM peminjaman
    GROUP BY status
""")

data_status = cursor.fetchall()

status = []
jumlah_peminjaman = []

for row in data_status:
    status.append(row[0])
    jumlah_peminjaman.append(row[1])


plt.figure(figsize=(7, 5))

plt.bar(status, jumlah_peminjaman)

plt.title("Jumlah Peminjaman Berdasarkan Status")
plt.xlabel("Status")
plt.ylabel("Jumlah Peminjaman")

plt.tight_layout()

path_status = FOLDER_GRAFIK / "status_peminjaman.png"

plt.savefig(path_status)
plt.close()

print("Grafik status peminjaman berhasil dibuat.")


# ==============================
# SELESAI
# ==============================

cursor.close()
db.close()

print("Semua grafik berhasil dibuat!")