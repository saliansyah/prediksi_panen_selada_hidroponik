function predictForest(M, x) {
  var s = 0, n = M.roots.length;
  for (var k = 0; k < n; k++) {
    var i = M.roots[k];
    while (M.f[i] >= 0) i = (Math.fround(x[M.f[i]]) <= Math.fround(M.t[i])) ? i + 1 : M.r[i];
    s += M.t[i];
  }
  return s / n;
}
if (typeof module !== "undefined") module.exports = { predictForest: predictForest };
