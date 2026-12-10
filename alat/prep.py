"""Pra-pemrosesan identik dengan Training_RF_Selada_Colab.ipynb (Langkah 4-6)."""
import numpy as np, pandas as pd
UMUR_MIN = 16
BASIC = ["ppm", "ph", "suhu", "rh"]
BATAS = {"ppm": (100, 2500), "ph": (4.5, 8.5), "suhu": (15, 40), "rh": (20, 100)}

def load_raw(path):
    df = pd.read_csv(path, skiprows=2, encoding="utf-8-sig", thousands=",")
    df.columns = ["plant", "tgl", "tanam", "umur_csv", "ppm", "ph", "suhu", "rh", "panen_csv", "sisa_csv"]
    df = df.dropna(subset=["plant", "tgl", "tanam"]).copy()
    for c in ["tgl", "tanam", "panen_csv"]:
        df[c] = pd.to_datetime(df[c], format="%d-%m-%Y", errors="coerce")
    df["umur"] = (df["tgl"] - df["tanam"]).dt.days
    df["grup"] = df["tanam"].dt.strftime("%Y-%m-%d")
    return df.sort_values(["plant", "tgl"]).reset_index(drop=True)

def load_uji(path):
    """Data pengujian terpisah (xlsx: Plant_ID, Date, tanggal_tanam, growth Days, TDS, pH, Temperature, Humidity).
    Kolom tanggal bisa berupa teks dd-mm-yyyy ataupun tanggal Excel."""
    d = pd.read_excel(path).dropna(subset=["Plant_ID"])
    tg = lambda x: pd.to_datetime(x.strip(), format="%d-%m-%Y") if isinstance(x, str) else pd.Timestamp(x)
    df = pd.DataFrame({"plant": d["Plant_ID"].astype(str), "tgl": d["Date"].map(tg), "tanam": d["tanggal_tanam"].map(tg),
                       "ppm": pd.to_numeric(d["TDS Value (ppm)"]), "ph": pd.to_numeric(d["pH Level"]),
                       "suhu": pd.to_numeric(d["Temperature"]), "rh": pd.to_numeric(d["Humidity"])})
    df["umur"] = (df["tgl"] - df["tanam"]).dt.days
    df["grup"] = df["tanam"].dt.strftime("%Y-%m-%d")
    return df.sort_values(["plant", "tgl"]).reset_index(drop=True)

def prepare(path, verbose=False, uji=False):
    df = load_uji(path) if uji else load_raw(path)
    raw = df.copy()
    log = {}
    for k, (lo, hi) in BATAS.items():
        salah = ~df[k].between(lo, hi)
        log[k] = int(salah.sum()); df.loc[salah, k] = np.nan
    df[BASIC] = df.groupby("plant")[BASIC].ffill()                       # isi hanya dari hari sebelumnya (tanpa bfill: tidak memakai nilai hari berikutnya)
    df["akhir"] = df.groupby("plant")["umur"].transform("max")          # umur panen dihitung sebelum baris kosong dibuang
    df = df.dropna(subset=BASIC).copy()                                  # baris yang masih kosong (mis. di awal deret) dibuang
    g = df.groupby("plant")
    for k in BASIC:
        df[f"{k}_cum"] = g[k].transform(lambda s: s.expanding().mean())
        df[f"{k}_r3"] = g[k].transform(lambda s: s.rolling(3, min_periods=1).mean())
    FITUR = ["umur"] + BASIC + [f"{k}_cum" for k in BASIC] + [f"{k}_r3" for k in BASIC]
    df = df[df["umur"] >= UMUR_MIN].copy().reset_index(drop=True)
    df["sisa"] = df["akhir"] - df["umur"]
    return df, raw, FITUR, log
