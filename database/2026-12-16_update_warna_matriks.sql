UPDATE matriks_risiko
SET warna = 'hijau'
WHERE level_kemungkinan = 2
  AND level_dampak = 3
  AND nilai_risiko = 11;F