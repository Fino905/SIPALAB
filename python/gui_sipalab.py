import csv
import tkinter as tk
from tkinter import filedialog, messagebox, ttk


KOLOM = ("kode_alat", "nama_alat", "kategori", "kondisi", "jumlah_stok", "gambar_alat")


class AplikasiAlat:
    def __init__(self, window):
        self.window = window
        self.window.title("SIPALAB - Input Alat Offline")
        self.window.geometry("850x520")

        self.kode = tk.StringVar()
        self.nama = tk.StringVar()
        self.kategori = tk.StringVar()
        self.kondisi = tk.StringVar(value="baik")
        self.stok = tk.StringVar()
        self.gambar = tk.StringVar()

        self.buat_form()
        self.buat_tabel()

    def buat_form(self):
        form = ttk.LabelFrame(self.window, text="Data alat")
        form.pack(fill="x", padx=16, pady=16)

        fields = (
            ("Kode alat", self.kode),
            ("Nama alat", self.nama),
            ("Kategori", self.kategori),
            ("Jumlah stok", self.stok),
            ("Nama gambar", self.gambar),
        )

        for row, (label, variable) in enumerate(fields):
            ttk.Label(form, text=label).grid(row=row, column=0, sticky="w", padx=8, pady=5)
            ttk.Entry(form, textvariable=variable, width=35).grid(row=row, column=1, sticky="ew", padx=8, pady=5)

        ttk.Label(form, text="Kondisi").grid(row=2, column=2, sticky="w", padx=8, pady=5)
        ttk.Combobox(
            form,
            textvariable=self.kondisi,
            values=("baik", "rusak ringan", "rusak berat"),
            state="readonly",
            width=22,
        ).grid(row=2, column=3, sticky="ew", padx=8, pady=5)

        ttk.Button(form, text="Tambah ke daftar", command=self.tambah_data).grid(
            row=4, column=1, sticky="w", padx=8, pady=10
        )
        ttk.Button(form, text="Bersihkan", command=self.bersihkan).grid(
            row=4, column=2, sticky="w", padx=8, pady=10
        )
        form.columnconfigure(1, weight=1)

    def buat_tabel(self):
        area = ttk.Frame(self.window)
        area.pack(fill="both", expand=True, padx=16, pady=(0, 16))

        self.tabel = ttk.Treeview(area, columns=KOLOM, show="headings")
        judul = ("Kode", "Nama alat", "Kategori", "Kondisi", "Stok", "Gambar")
        for kolom, teks in zip(KOLOM, judul):
            self.tabel.heading(kolom, text=teks)
            self.tabel.column(kolom, width=125, anchor="w")

        scrollbar = ttk.Scrollbar(area, orient="vertical", command=self.tabel.yview)
        self.tabel.configure(yscrollcommand=scrollbar.set)
        self.tabel.pack(side="left", fill="both", expand=True)
        scrollbar.pack(side="right", fill="y")

        actions = ttk.Frame(self.window)
        actions.pack(fill="x", padx=16, pady=(0, 16))
        ttk.Button(actions, text="Hapus pilihan", command=self.hapus_pilihan).pack(side="left")
        ttk.Button(actions, text="Ekspor CSV", command=self.ekspor_csv).pack(side="right")

    def tambah_data(self):
        nilai = [
            self.kode.get().strip(),
            self.nama.get().strip(),
            self.kategori.get().strip(),
            self.kondisi.get().strip(),
            self.stok.get().strip(),
            self.gambar.get().strip(),
        ]

        if not nilai[0] or not nilai[1] or not nilai[2] or not nilai[4]:
            messagebox.showwarning("Validasi", "Kode, nama, kategori, dan stok wajib diisi.")
            return

        try:
            stok = int(nilai[4])
        except ValueError:
            messagebox.showwarning("Validasi", "Stok harus berupa angka bulat.")
            return

        if stok < 0:
            messagebox.showwarning("Validasi", "Stok tidak boleh kurang dari 0.")
            return

        nilai[4] = str(stok)
        self.tabel.insert("", "end", values=nilai)
        self.bersihkan()

    def bersihkan(self):
        for variable in (self.kode, self.nama, self.kategori, self.stok, self.gambar):
            variable.set("")
        self.kondisi.set("baik")

    def hapus_pilihan(self):
        pilihan = self.tabel.selection()
        if pilihan:
            self.tabel.delete(*pilihan)

    def ekspor_csv(self):
        baris = [self.tabel.item(item, "values") for item in self.tabel.get_children()]
        if not baris:
            messagebox.showwarning("Ekspor", "Belum ada data alat untuk diekspor.")
            return

        lokasi = filedialog.asksaveasfilename(
            title="Simpan data alat",
            defaultextension=".csv",
            filetypes=(("CSV", "*.csv"), ("Semua file", "*.*")),
        )
        if not lokasi:
            return

        with open(lokasi, "w", newline="", encoding="utf-8-sig") as file:
            writer = csv.writer(file)
            writer.writerow(KOLOM)
            writer.writerows(baris)

        messagebox.showinfo("Ekspor", f"Data berhasil disimpan ke:\n{lokasi}")


if __name__ == "__main__":
    root = tk.Tk()
    AplikasiAlat(root)
    root.mainloop()