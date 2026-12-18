from PIL import Image, ImageOps
import os
from pathlib import Path


# ==========================================
# PENGATURAN FOLDER
# ==========================================

BASE_DIR = Path(__file__).resolve().parent.parent
folder_input = BASE_DIR / "assets" / "images" / "alat_asli"
folder_output = BASE_DIR / "assets" / "images" / "alat"
logo_path = BASE_DIR / "assets" / "images" / "logo.png"


# ==========================================
# UKURAN FOTO HASIL
# ==========================================

ukuran = (800, 600)


# Membuat folder output jika belum ada
folder_output.mkdir(parents=True, exist_ok=True)


# ==========================================
# MEMBUAT WATERMARK
# ==========================================

def tambah_watermark(gambar, logo):

    # Mengubah ukuran logo tanpa mengubah objek sumber.
    logo = logo.copy()
    logo.thumbnail((120, 120))

    # Posisi logo di pojok kanan bawah
    x = gambar.width - logo.width - 20
    y = gambar.height - logo.height - 20

    # Membuat logo transparan
    if logo.mode != "RGBA":
        logo = logo.convert("RGBA")

    gambar.paste(
        logo,
        (x, y),
        logo
    )

    return gambar


# ==========================================
# MEMPROSES SEMUA FOTO
# ==========================================

if not logo_path.is_file():
    raise FileNotFoundError(f"Logo sekolah tidak ditemukan: {logo_path}")

if not folder_input.is_dir():
    raise FileNotFoundError(f"Folder gambar sumber tidak ditemukan: {folder_input}")


try:
    logo = Image.open(logo_path).convert("RGBA")
    logo.load()
except Exception as error:
    raise ValueError(f"Logo tidak dapat dibaca sebagai gambar: {logo_path}") from error


for nama_file in os.listdir(folder_input):

    # Hanya memproses JPG, JPEG, dan PNG
    if nama_file.lower().endswith((".jpg", ".jpeg", ".png")):

        path_input = os.path.join(
            folder_input,
            nama_file
        )

        # Membaca orientasi EXIF lalu memasukkan foto ke kanvas seragam.
        with Image.open(path_input) as sumber:
            gambar = ImageOps.exif_transpose(sumber).convert("RGBA")
            gambar.thumbnail(ukuran, Image.Resampling.LANCZOS)

        kanvas = Image.new("RGBA", ukuran, "white")
        posisi = (
            (ukuran[0] - gambar.width) // 2,
            (ukuran[1] - gambar.height) // 2,
        )
        kanvas.paste(gambar, posisi, gambar)
        gambar = kanvas

        # Menambahkan watermark
        gambar = tambah_watermark(
            gambar,
            logo.copy()
        )

        # Nama file hasil
        nama_output = os.path.splitext(
            nama_file
        )[0] + ".png"

        path_output = os.path.join(
            folder_output,
            nama_output
        )

        # Menyimpan hasil
        gambar.save(
            path_output,
            "PNG"
        )

        print(
            f"Berhasil diproses: {nama_file}"
        )


print("Semua foto berhasil diproses!")