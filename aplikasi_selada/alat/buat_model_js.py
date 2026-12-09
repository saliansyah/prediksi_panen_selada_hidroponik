"""Melatih model akhir dari data latih dan mengekspornya ke model.js (format yang dibaca engine.js).

Format model.js: var MODEL = {roots, f, t, r}; satu larik datar untuk 300 pohon, urutan preorder
  - simpul dalam : f = indeks fitur (0..12), t = ambang, anak kiri = i+1, anak kanan = r[i]
  - daun         : f = -1, t = nilai prediksi (umur akhir, hari)
Pakai: python buat_model_js.py DATA_LATIH.csv model.js
"""
import sys, subprocess, json, os, tempfile
import numpy as np
from sklearn.ensemble import RandomForestRegressor
from prep import prepare

CSV = sys.argv[1]; OUT = sys.argv[2]
df, raw, FITUR, log = prepare(CSV)
model = RandomForestRegressor(n_estimators=300, min_samples_leaf=3, random_state=42, n_jobs=-1).fit(df[FITUR], df["akhir"])
f32 = lambda v: np.format_float_positional(np.float32(v), unique=True, trim="-")

roots, F, T, R = [], [], [], []
for est in model.estimators_:
    t = est.tree_; base = len(F); roots.append(base)
    order, stack = [], [0]
    while stack:                                   # urutan preorder: anak kiri tepat setelah induknya
        n = stack.pop(); order.append(n)
        if t.children_left[n] != -1:
            stack.append(t.children_right[n]); stack.append(t.children_left[n])
    pos = {n: i for i, n in enumerate(order)}
    for n in order:
        if t.children_left[n] == -1:
            F.append(-1); T.append(f32(t.value[n, 0, 0])); R.append(0)
        else:
            F.append(int(t.feature[n])); T.append(f32(t.threshold[n])); R.append(base + pos[t.children_right[n]])
with open(OUT, "w", encoding="utf-8") as fh:
    fh.write("var MODEL = {\"roots\":[" + ",".join(map(str, roots)) + "],\"f\":[" + ",".join(map(str, F)) + "],\"t\":[" + ",".join(T) + "],\"r\":[" + ",".join(map(str, R)) + "]};\n")
print("model.js: %.2f MB, %d pohon, %d simpul" % (os.path.getsize(OUT) / 1e6, len(roots), len(F)))

# verifikasi: hasil engine.js + model.js harus sama dengan scikit-learn
X = df[FITUR].values; TMP = os.path.join(tempfile.gettempdir(), "_xm.json"); json.dump(X.tolist(), open(TMP, "w"))
d = os.path.dirname(os.path.abspath(OUT))
js = ("const fs=require('fs');eval(fs.readFileSync(%r,'utf8')+';globalThis.MODEL=MODEL');const {predictForest}=require(%r);"
      "const X=JSON.parse(fs.readFileSync(%r,'utf8'));console.log(JSON.stringify(X.map(r=>predictForest(MODEL,r))));") % (os.path.abspath(OUT), os.path.join(d, "engine.js"), TMP)
r = subprocess.run(["node", "-e", js], capture_output=True, text=True)
pj = np.array(json.loads(r.stdout.strip().split("\n")[0])); ps = model.predict(X)
print("verifikasi %d baris: selisih maks %.2e hari, rata-rata %.2e hari" % (len(X), np.abs(pj - ps).max(), np.abs(pj - ps).mean()))
