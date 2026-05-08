import sys
import pandas as pd
import os

def clean_csv(input_file, output_file):
    try:
        # 1. Baca file dengan pemisah titik koma (;) - khas Excel Indonesia
        # Kita baca semua sebagai string agar tidak ada angka yang berubah format
        df = pd.read_csv(input_file, sep=';', dtype=str, keep_default_na=False)

        # 2. Identifikasi Kolom secara fleksibel
        # Kita cari kolom yang mengandung kata 'nama', 'divisi', 'kelamin'
        rename_map = {}
        for col in df.columns:
            c = col.lower()
            if 'nama' in c: rename_map[col] = 'Nama'
            elif 'divisi' in c or 'dept' in c: rename_map[col] = 'Divisi'
            elif 'kelamin' in c or 'gender' in c: rename_map[col] = 'Jenis Kelamin'

        df = df.rename(columns=rename_map)

        # 3. Ambil hanya 3 kolom utama yang kita butuhkan
        cols_to_keep = ['Nama', 'Divisi', 'Jenis Kelamin']
        # Pastikan kolom ada, jika tidak ada buat kolom kosong
        for c in cols_to_keep:
            if c not in df.columns:
                df[c] = ""
        
        df = df[cols_to_keep]

        # 4. Bersihkan spasi di awal/akhir (Trim)
        for col in df.columns:
            df[col] = df[col].str.strip()

        # 5. Simpan ke file baru dengan pemisah Koma (,) untuk sistem Web
        df.to_csv(output_file, index=False, sep=',')
        
        print(f"SUKSES: File berhasil dikonversi ke {output_file}")
        print(f"Data diproses: {len(df)} baris.")

    except Exception as e:
        print(f"ERROR: {str(e)}")

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Penggunaan: python convert_csv.py <nama_file_input.csv>")
    else:
        input_path = sys.argv[1]
        output_path = "CLEANED_" + input_path
        clean_csv(input_path, output_path)
