\# Aplikasi Penyampaian Surat Dispensasi SPM

Aplikasi Web Berbasis PHP (Satker → Kanwil DJPb)



\## 1. Executive Summary



\### Problem Statement

Proses penyampaian permohonan dispensasi SPM dari Satker ke Kanwil saat ini masih melalui email/manual, sehingga sulit dimonitor, rawan tercecer, dan tidak terstruktur.



\### Proposed Solution

Membangun aplikasi web berbasis PHP yang memungkinkan Satker mengajukan usulan dispensasi secara terstruktur, Kanwil memonitor dan memprosesnya, serta menghasilkan surat balasan secara otomatis melalui template Word.



\### Success Criteria

\- 100% usulan dispensasi dilakukan melalui aplikasi.

\- Waktu pemrosesan usulan berkurang ≥30%.

\- 100% usulan memiliki status yang jelas (Diusulkan/Diproses/Selesai/Ditolak).

\- >80% surat balasan Kanwil dihasilkan secara otomatis via template Word.

\- Waktu pencarian usulan ≤ 5 detik (dataset ≤10.000 record).



\---



\## 2. User Experience \& Functionality



\### User Personas

1\. \*\*Satker\*\* – pengaju permohonan dispensasi SPM.  

2\. \*\*Kanwil DJPb\*\* – pemeriksa, pemroses, dan penerbit surat balasan.  

3\. \*\*Admin (opsional)\*\* – mengelola user dan template surat.



\---



\### User Stories \& Acceptance Criteria



\#### 2.1 Satker – Mengajukan Permohonan

\*\*User Story:\*\*  

Sebagai Satker, saya ingin mengisi form usulan dan mengunggah dokumen agar permohonan saya dapat diproses Kanwil.



\*\*Field yang diinput:\*\*

\- Kode Satker  

\- Nomor Surat  

\- Tanggal Surat  

\- Upload Permohonan (PDF/ZIP/RAR)  

\- Multiple input detail SPM:

&#x20; - Jenis SPM  

&#x20; - Nomor SPM  

&#x20; - Tanggal SPM  

&#x20; - Nilai  

&#x20; - Alasan Keterlambatan  



\*\*Acceptance Criteria:\*\*

\- Validasi file \& field wajib.

\- Dapat menambah banyak baris SPM.

\- Status awal otomatis \*\*Diusulkan\*\*.

\- Satker bisa melihat daftar usulan \& status.



\---



\#### 2.2 Kanwil – Monitoring Usulan

\*\*User Story:\*\*  

Sebagai Kanwil, saya ingin melihat daftar usulan agar bisa memproses permohonan.



\*\*Monitoring Table Columns:\*\*

\- Tanggal Usulan  

\- Kode Satker  

\- Nomor \& Tanggal Surat Satker  

\- Jumlah SPM  

\- Total Nilai  

\- Status  

\- Aksi (Detail, Export Word, Upload Balasan, Tolak)



\*\*Acceptance Criteria:\*\*

\- Tabel dapat di-filter \& sort.

\- Detail usulan dapat dilihat lengkap.

\- File permohonan dapat diunduh.



\---



\#### 2.3 Kanwil – Export Surat Balasan (Mirip Mail Merge)

\*\*User Story:\*\*  

Sebagai Kanwil, saya ingin men-generate surat balasan otomatis agar tidak mengulang mengetik.



\*\*Mechanism:\*\*

\- Template Word (.docx) dengan placeholder.

\- Cloning row tabel untuk daftar SPM (PHPWord).

\- Form input nomor \& tanggal surat balasan.

\- Setelah export: status → \*\*Diproses\*\*.



\*\*Acceptance Criteria:\*\*

\- Output file .docx valid.

\- Placeholder terisi otomatis.

\- Tabel SPM muncul lengkap dalam Word.



\---



\#### 2.4 Kanwil – Upload Balasan (Selesai)

\*\*User Story:\*\*  

Sebagai Kanwil, saya ingin meng-upload surat balasan agar usulan dinyatakan selesai.



\*\*File:\*\* PDF (disarankan)



\*\*Acceptance Criteria:\*\*

\- Upload berhasil → status \*\*Selesai\*\*.

\- Satker dapat mengunduh balasan.



\---



\#### 2.5 Kanwil – Menolak Usulan

\*\*User Story:\*\*  

Sebagai Kanwil, saya ingin menolak usulan dengan catatan agar Satker mengetahui alasannya.



\*\*Acceptance Criteria:\*\*

\- Tombol "Tolak" hanya muncul jika belum Selesai.

\- Form catatan (wajib).

\- Status → \*\*Ditolak\*\*.

\- Catatan ditampilkan ke Satker.



\---



\### Non-Goals (di luar cakupan versi awal)

\- Tidak ada SSO/LDAP.

\- Tidak ada integrasi SAKTI/SIMAK/SAI.

\- Tidak ada e-sign/digital signature.

\- Tidak ada dashboard grafik lanjutan.



\---



\## 3. AI System Requirements  

\_(Tidak digunakan pada versi ini)\_  

Aplikasi tidak mengimplementasikan AI pada MVP.



\---



\## 4. Technical Specifications



\### 4.1 Architecture Overview



\---



\### 4.2 Integration Points

\- Tidak ada integrasi eksternal (MVP).

\- Potensial integrasi:

&#x20; - SMTP untuk email notifikasi

&#x20; - SSO DJPb

&#x20; - Sistem lain bila diperlukan



\---



\### 4.3 Database Schema (High-Level)



\#### Tabel: `users`

\- id  

\- username  

\- password\_hash  

\- nama\_lengkap  

\- role (SATKER/KANWIL/ADMIN)  

\- kode\_satker (nullable)  



\#### Tabel: `dispensasi\_surat`

\- id  

\- kode\_satker  

\- nomor\_surat\_satker  

\- tanggal\_surat\_satker  

\- file\_permohonan  

\- status  

\- catatan\_penolakan  

\- nomor\_surat\_balasan  

\- tanggal\_surat\_balasan  

\- file\_balasan  

\- created\_by  



\#### Tabel: `dispensasi\_spm\_detail`

\- id  

\- dispensasi\_surat\_id  

\- jenis\_spm  

\- nomor\_spm  

\- tanggal\_spm  

\- nilai  

\- alasan  



\#### Tabel: `status\_log`

\- id  

\- dispensasi\_surat\_id  

\- status\_lama  

\- status\_baru  

\- catatan  

\- changed\_by  



\#### Tabel: `templates\_surat`

\- id  

\- nama\_template  

\- file\_path  

\- is\_active  



\---



\### 4.4 Export to Word

\- Menggunakan \*\*PHPWord\*\*

\- Placeholder template: `{{kode\_satker}}`, `{{nomor\_surat\_balasan}}`, dll.

\- Tabel SPM: `cloneRow('spm.jenis\_spm', jumlah\_spm)`



\---



\### 4.5 Security \& Privacy

\- Penyimpanan password: bcrypt/argon2.

\- File upload divalidasi MIME \& ukuran.

\- File disimpan di folder non-public, diakses via controlled download.

\- Input sanitization \& prepared statements.

\- Session timeout + httpOnly cookies.

\- Logging aktivitas penting.



\---



\## 5. Risks \& Roadmap



\### Phased Rollout



\#### \*\*MVP\*\*

\- Input Satker (header + detail SPM).  

\- Upload permohonan.  

\- Monitoring Kanwil.  

\- Export Word.  

\- Upload balasan.  

\- Tolak usulan + catatan.  

\- CRUD template surat.



\#### \*\*v1.1\*\*

\- Pencarian \& filter lanjutan.  

\- Export data ke Excel.  

\- Dashboard rekap sederhana.



\#### \*\*v2.0\*\*

\- Email notifikasi otomatis.  

\- Integrasi dengan SSO DJPb.  

\- Analitik lanjutan.



\---



\### Technical Risks

\- Perubahan format template Word.  

\- Kemungkinan error manipulasi file Word (PHPWord).  

\- Validasi file upload yang tidak ketat → risiko keamanan.  

\- Adopsi user Satker awal yang mungkin lambat.



\---



\## Lisensi

Internal DJPb / Pemerintah — sesuai kebijakan instansi.



\---



\## Kontak Pengembangan

Untuk pengembangan lebih lanjut, dokumentasi tambahan berada pada folder `/docs` (opsional).



