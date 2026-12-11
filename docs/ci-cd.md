# CI/CD

## CI
Berkas `.github/workflows/ci.yml` berjalan pada setiap push ke `main` dan pull request. Isinya membangun proyek dan menjalankan tes. Rilis tidak boleh dibuat bila CI merah.

## CD berbasis tag
Berkas `.github/workflows/release.yml` berjalan bila tag `v*` didorong, atau manual lewat `workflow_dispatch` dengan input `dry_run` (bawaan `true`).

- Job `detect` memeriksa berkas manifest yang ada; job build hanya jalan bila manifestnya ada. Tanpa manifest, workflow tetap hijau.
- Job build menjalankan `php artisan test`, lalu mengunggah artefak: arsip sumber Laravel siap produksi (tanpa .env dan tes).
- Job `release` hanya jalan bila `dry_run` bukan `true` dan pemicunya tag `v*`; ia membuat GitHub Release dengan `gh release create --generate-notes`.

Penerapan ke server dilakukan manual oleh pemilik; workflow tidak memegang kunci SSH atau rahasia.

## Cara membuat rilis
1. Pastikan CI di `main` hijau.
2. Uji dulu: `gh workflow run release.yml -f dry_run=true`.
3. Buat tag dan dorong: `git tag v0.1.0 && git push origin v0.1.0`.
4. Unduh artefak dari halaman Release di GitHub.
