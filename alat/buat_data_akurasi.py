"""Membuat hasil_training.json dan prediksi_training.csv untuk halaman akurasi.php.
Alur identik dengan Training_RF_Selada_Colab.ipynb (Langkah 4-10). Pakai: python buat_data_akurasi.py DATA_LATIH.csv [model.joblib|-] [model.js] [DATA_UJI.xlsx]
Bila DATA_UJI.xlsx diberikan, pengujian kronologis memakai data uji terpisah itu (bukan pembagian 70:30)."""
import sys, json, warnings, os, tempfile
import numpy as np, pandas as pd, joblib
warnings.filterwarnings("ignore")
from sklearn.ensemble import RandomForestRegressor
from sklearn.model_selection import GroupKFold
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
from prep import prepare

CSV = sys.argv[1] if len(sys.argv) > 1 else "DatasetCOBA_1.csv"
JOB = sys.argv[2] if len(sys.argv) > 2 and sys.argv[2] != "-" else None     # opsional: file .joblib untuk dibandingkan
MODEL_JS = sys.argv[3] if len(sys.argv) > 3 and sys.argv[3] != "-" else None                       # opsional: model.js + engine.js (satu folder) yang dipakai website
UJI = sys.argv[4] if len(sys.argv) > 4 else None                             # opsional: data pengujian terpisah (xlsx) untuk uji kronologis
df, raw, FITUR, log = prepare(CSV)
buat = lambda: RandomForestRegressor(n_estimators=300, min_samples_leaf=3, random_state=42, n_jobs=-1)
met = lambda y, p: dict(MAE=float(mean_absolute_error(y, p)), RMSE=float(np.sqrt(mean_squared_error(y, p))), R2=float(r2_score(y, p)))

# ---- GroupKFold 5 lipatan (sama dengan notebook) ----
pred_age = pd.Series(index=df.index, dtype=float); base = pd.Series(index=df.index, dtype=float); lipatan = pd.Series(index=df.index, dtype=int)
per_lipatan = []
for no, (tr, te) in enumerate(GroupKFold(n_splits=5).split(df, groups=df["grup"]), 1):
    latih, uji = df.iloc[tr], df.iloc[te]
    m = buat().fit(latih[FITUR], latih["akhir"]); pred_age.iloc[te] = m.predict(uji[FITUR]); lipatan.iloc[te] = no
    base.iloc[te] = latih.groupby("plant")["akhir"].first().mean() - uji["umur"]
    per_lipatan.append(dict(lipatan=no, n_kelompok=int(uji.grup.nunique()), n_baris=int(len(uji)), n_tanaman=int(uji.plant.nunique()),
                            **met(uji["sisa"], pred_age.iloc[te] - uji["umur"])))
df["pred_sisa"] = pred_age - df["umur"]; df["err"] = df["pred_sisa"] - df["sisa"]; df["abs_err"] = df["err"].abs()
gkf = {"rf": met(df["sisa"], df["pred_sisa"]), "rata2": met(df["sisa"], base), "tetap45": met(df["sisa"], 45 - df["umur"])}

# ---- Kronologis: data uji terpisah (bila ada) atau pembagian 70:30 menurut tanggal tanam ----
urut = sorted(df.grup.unique())
if UJI:
    baru, _, _, _ = prepare(UJI, uji=True)
    lama = df; batas = str(baru.grup.min()); sumber_uji = UJI.replace("\\", "/").split("/")[-1]
else:
    batas = urut[int(len(urut) * 0.7)]; sumber_uji = None
    lama, baru = df[df.grup < batas], df[df.grup >= batas]
mk = buat().fit(lama[FITUR], lama["akhir"]); pk = mk.predict(baru[FITUR]) - baru["umur"]
akhir_lama = lama.groupby("plant")["akhir"].first(); akhir_baru = baru.groupby("plant")["akhir"].first()
kron = {"rf": met(baru["sisa"], pk), "rata2": met(baru["sisa"], akhir_lama.mean() - baru["umur"]), "tetap45": met(baru["sisa"], 45 - baru["umur"]),
        "n_latih_kelompok": int(lama.grup.nunique()), "n_uji_kelompok": int(baru.grup.nunique()), "n_latih_baris": int(len(lama)), "n_uji_baris": int(len(baru)),
        "batas_tanam": batas, "akhir_latih_rata2": float(akhir_lama.mean()), "akhir_uji_rata2": float(akhir_baru.mean()), "sumber_uji": sumber_uji}
abs_k = np.abs(pk - baru["sisa"]).values

# ---- Ketepatan menurut toleransi dan persentil selisih ----
def toleransi(a): return {str(t): float((a <= t).mean() * 100) for t in (1, 2, 3, 5)}
def persen(a): return {f"p{q}": float(np.percentile(a, q)) for q in (50, 80, 90, 95)}
tol = {"gkf": toleransi(df.abs_err.values), "kron": toleransi(abs_k)}
pers = {"gkf": persen(df.abs_err.values), "kron": persen(abs_k)}

# ---- Galat per rentang umur dan per tanggal tanam ----
bins = [15, 20, 25, 30, 35, 40, 45, 60]; lab = ["16–20", "21–25", "26–30", "31–35", "36–40", "41–45", "46–60"]
df["rentang"] = pd.cut(df["umur"], bins, labels=lab)
per_umur = [dict(rentang=r, n=int(g.shape[0]), MAE=float(g.abs_err.mean())) for r, g in df.groupby("rentang", observed=True)]
per_batch = [dict(tanggal=k, umur_akhir=float(g.groupby("plant")["akhir"].first().mean()), n_baris=int(len(g)), MAE=float(g.abs_err.mean()))
             for k, g in df.groupby("grup")]

# ---- Tingkat kepentingan fitur: model akhir dari seluruh data ----
model_akhir = buat().fit(df[FITUR], df["akhir"])
sumber_imp = "model baru dari seluruh data"; sama = None
if JOB:
    jb = joblib.load(JOB); mj = jb["model"]
    sama = float(np.max(np.abs(mj.predict(df[FITUR].values) - model_akhir.predict(df[FITUR].values))))
    print("selisih maksimum prediksi joblib vs model baru:", sama)
    if sama < 1e-6: model_akhir = mj; sumber_imp = "file model_panen_selada_pribadi.joblib"
    else: print("PERINGATAN: file .joblib BUKAN model dari dataset ini; diabaikan (dipakai model baru dari dataset).")
imp = sorted(zip(FITUR, model_akhir.feature_importances_), key=lambda x: -x[1])
fitur_imp = [dict(fitur=f, nilai=float(v)) for f, v in imp]

# ---- Pemeriksaan: apakah model.js (website) sama dengan model dari data ini? ----
cek_web = None
if MODEL_JS:
    import subprocess, os
    d = os.path.dirname(os.path.abspath(MODEL_JS)); ix = np.linspace(0, len(df) - 1, 400).astype(int); Xc = df[FITUR].values[ix]
    TMP = os.path.join(tempfile.gettempdir(), "_x.json"); json.dump(Xc.tolist(), open(TMP, "w"))
    js = ("const fs=require('fs');eval(fs.readFileSync(%r,'utf8')+';globalThis.MODEL=MODEL');const {predictForest}=require(%r);"
          "console.log(JSON.stringify(JSON.parse(fs.readFileSync(%r,'utf8')).map(r=>predictForest(MODEL,r))));") % (MODEL_JS, os.path.join(d, "engine.js"), TMP)
    r = subprocess.run(["node", "-e", js], capture_output=True, text=True)
    pj = np.array(json.loads(r.stdout.strip().split("\n")[0])); pb = model_akhir.predict(Xc)
    cek_web = dict(n_contoh=int(len(ix)), selisih_rata2=float(np.abs(pj - pb).mean()), selisih_maks=float(np.abs(pj - pb).max()))
    print("model.js vs model dari data:", cek_web)

# ---- Sampel untuk grafik dan contoh perhitungan ----
rng = np.random.default_rng(7)
idx_sc = rng.choice(len(df), 700, replace=False)
scatter = [[round(float(df.sisa.iloc[i]), 1), round(float(df.pred_sisa.iloc[i]), 2)] for i in idx_sc]
idx_ct = np.sort(rng.choice(len(df), 10, replace=False))
contoh = [dict(plant=str(df.plant.iloc[i]), tanggal=df.tgl.iloc[i].strftime("%Y-%m-%d"), umur=int(df.umur.iloc[i]),
               umur_akhir_aktual=int(df.akhir.iloc[i]), umur_akhir_prediksi=round(float(pred_age.iloc[i]), 2)) for i in idx_ct]

# ---- CSV data perhitungan lengkap (prediksi di luar lipatan) ----
out = pd.DataFrame({"plant_id": df.plant, "tanggal_ukur": df.tgl.dt.strftime("%Y-%m-%d"), "tanggal_tanam": df.grup, "umur": df.umur,
                    "umur_akhir_aktual": df.akhir, "umur_akhir_prediksi": pred_age.round(2), "sisa_aktual": df.sisa,
                    "sisa_prediksi": df.pred_sisa.round(2), "selisih": (df.pred_sisa - df.sisa).round(2), "selisih_absolut": df.abs_err.round(2), "lipatan": lipatan})
out.to_csv("prediksi_training.csv", index=False, encoding="utf-8")

hasil = dict(
    meta=dict(n_baris=int(len(df)), n_tanaman=int(df.plant.nunique()), n_kelompok=int(df.grup.nunique()), tanam_awal=urut[0], tanam_akhir=urut[-1],
              ukur_awal=str(raw.tgl.min().date()), ukur_akhir=str(raw.tgl.max().date()), umur_min=int(df.umur.min()), umur_maks=int(df.umur.max()),
              akhir_min=int(df.akhir.min()), akhir_maks=int(df.akhir.max()), fitur=FITUR,
              model=dict(jenis="Random Forest Regressor", n_estimators=300, min_samples_leaf=3, random_state=42),
              sisa_rata2=float(df.sisa.mean()), sisa_sd=float(df.sisa.std()), sumber_kepentingan=sumber_imp),
    gkf=gkf, per_lipatan=per_lipatan, kron=kron, toleransi=tol, persentil=pers,
    per_umur=per_umur, per_batch=per_batch, kepentingan=fitur_imp, scatter=scatter, contoh=contoh, cek_model_web=cek_web)
json.dump(hasil, open("hasil_training.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print(json.dumps({"gkf": gkf, "kron_rf": kron["rf"], "tol": tol, "pers": pers, "umur": per_umur, "imp_top": fitur_imp[:4], "sumber": sumber_imp}, indent=1, ensure_ascii=False))
