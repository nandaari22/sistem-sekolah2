<?php
declare(strict_types=1);

/**
 * Modul: Bank Soal Ujian CBT 2 (5 Tipe Soal AKM + Impor Dokumen + Equation Matematika + Data Wali Kelas)
 * File: views/cbt2/cbtbanksoal.php
 */

if (!is_array($cbt2Db['cbt_bank_soal'] ?? null)) {
    $cbt2Db['cbt_bank_soal'] = [];
}
if (!is_array($cbt2Db['cbt_soal'] ?? null)) {
    $cbt2Db['cbt_soal'] = [];
}

if (!function_exists('cbt2SanitizeQuestionHtml')) {
    function cbt2SanitizeQuestionHtml(string $html): string
    {
        $raw = trim($html);
        if ($raw === '') {
            return '';
        }
        $raw = preg_replace('#<(script|style|iframe|object|embed|svg|form|noscript)[^>]*>[\s\S]*?</\1>#i', '', $raw) ?? $raw;
        $raw = preg_replace('#<(script|style|iframe|object|embed|input|button|meta|link)[^>]*/?>#i', '', $raw) ?? $raw;
        $raw = preg_replace('#<a\b[^>]*>\s*</a>#i', '', $raw) ?? $raw;
        $raw = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $raw) ?? $raw;
        $raw = preg_replace('/(href|src)\s*=\s*(?:"\s*(?:javascript|vbscript):[^"]*"|\'\s*(?:javascript|vbscript):[^\']*\')/i', '$1=""', $raw) ?? $raw;
        $raw = preg_replace_callback('/<img\b([^>]*)>/i', static function (array $m): string {
            $attrs = $m[1] ?? '';
            if (preg_match('/src\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $sm) !== 1) {
                return '';
            }
            $src = trim((string)(($sm[1] ?? '') !== '' ? $sm[1] : ($sm[2] ?? '')));
            $isSafe = preg_match('#^data:image/(png|jpeg|jpg|gif|webp|bmp);base64,[A-Za-z0-9+/=\s]+$#i', $src) === 1
                || preg_match('#^https?://[^\s"\']+$#i', $src) === 1
                || preg_match('#^/(?:assets|cbt2|api/media-library|public)/[^\s"\']+$#i', $src) === 1;
            if (!$isSafe) {
                return '';
            }
            $alt = '';
            if (preg_match('/alt\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $am) === 1) {
                $altText = ($am[1] ?? '') !== '' ? $am[1] : ($am[2] ?? '');
                $alt = ' alt="' . htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') . '"';
            }
            $cleanSrc = htmlspecialchars((string)preg_replace('/\s+/', '', $src), ENT_QUOTES, 'UTF-8');
            return '<img src="' . $cleanSrc . '"' . $alt . ' class="max-w-full h-auto rounded my-1" />';
        }, $raw) ?? $raw;

        return trim($raw);
    }
}

$cbt2PostManageBankId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsStaff) {
    $action = (string)($_POST['cbt2_action'] ?? '');

    if ($action === 'save_bank') {
        $editId = (int)($_POST['id_bank'] ?? 0);
        $kode = strtoupper(trim((string)($_POST['bank_kode'] ?? '')));
        $nama = trim((string)($_POST['bank_nama'] ?? ''));
        $mapelId = (int)($_POST['bank_mapel_id'] ?? 0);
        $jenisId = (int)($_POST['bank_jenis_id'] ?? 3);
        $guruId = (int)($_POST['bank_guru_id'] ?? 1);
        $level = trim((string)($_POST['bank_level'] ?? '7')) ?: '7';
        $opsi = max(3, min(5, (int)($_POST['opsi'] ?? 4)));
        $kkm = max(0, min(100, (int)($_POST['kkm'] ?? 75)));
        $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;

        $hasBobotInputs = isset($_POST['bobot_pg']) || isset($_POST['bobot_kompleks']) || isset($_POST['bobot_jodohkan']) || isset($_POST['bobot_isian']) || isset($_POST['bobot_esai']);
        $bPg = max(0, min(100, (int)($_POST['bobot_pg'] ?? 50)));
        $bKomp = max(0, min(100, (int)($_POST['bobot_kompleks'] ?? 15)));
        $bJodoh = max(0, min(100, (int)($_POST['bobot_jodohkan'] ?? 15)));
        $bIsian = max(0, min(100, (int)($_POST['bobot_isian'] ?? 10)));
        $bEsai = max(0, min(100, (int)($_POST['bobot_esai'] ?? 10)));

        $rawKelas = is_array($_POST['bank_kelas'] ?? null) ? $_POST['bank_kelas'] : [];
        $bankKelas = array_values(array_unique(array_filter(array_map('intval', $rawKelas), static fn(int $v): bool => $v > 0)));
        if (count($bankKelas) === 0) {
            $lvlKey = cbt2ParseLevelKey($level);
            foreach (($cbt2Db['master_kelas'] ?? []) as $mk) {
                if (cbt2ParseLevelKey((string)($mk['level_id'] ?? ($mk['nama_kelas'] ?? ''))) === $lvlKey) {
                    $bankKelas[] = (int)$mk['id_kelas'];
                }
            }
        }
        $nowTs = date('Y-m-d H:i:s');
        if ($kode === '') {
            $kode = 'BANK-' . ($editId > 0 ? $editId : cbt2NextId($cbt2Db['cbt_bank_soal'], 'id_bank'));
        }
        if ($nama === '') {
            $nama = $kode;
        }
        if ($editId > 0) {
            foreach ($cbt2Db['cbt_bank_soal'] as &$bk) {
                if ((int)($bk['id_bank'] ?? 0) === $editId) {
                    $bk['bank_kode'] = $kode;
                    $bk['bank_nama'] = $nama;
                    $bk['bank_mapel_id'] = $mapelId;
                    $bk['bank_jenis_id'] = $jenisId;
                    $bk['bank_guru_id'] = $guruId;
                    $bk['bank_level'] = $level;
                    $bk['bank_kelas'] = $bankKelas;
                    $bk['opsi'] = $opsi;
                    $bk['kkm'] = $kkm;
                    $bk['status'] = $status;
                    if ($hasBobotInputs) {
                        $bk['bobot_pg'] = $bPg;
                        $bk['bobot_kompleks'] = $bKomp;
                        $bk['bobot_jodohkan'] = $bJodoh;
                        $bk['bobot_isian'] = $bIsian;
                        $bk['bobot_esai'] = $bEsai;
                    }
                    $bk['date'] = $nowTs;
                    break;
                }
            }
            unset($bk);
            $cbt2FlashMsg = 'Bank soal dan bobot nilai berhasil diperbarui.';
        } else {
            $newId = cbt2NextId($cbt2Db['cbt_bank_soal'], 'id_bank');
            $cbt2Db['cbt_bank_soal'][] = [
                'id_bank' => $newId,
                'bank_jenis_id' => $jenisId,
                'bank_kode' => $kode,
                'bank_level' => $level,
                'bank_kelas' => $bankKelas,
                'bank_mapel_id' => $mapelId,
                'bank_jurusan_id' => 0,
                'bank_guru_id' => $guruId,
                'bank_nama' => $nama,
                'kkm' => $kkm,
                'jml_soal' => 0,
                'jml_esai' => 0,
                'tampil_pg' => 0,
                'tampil_esai' => 0,
                'bobot_pg' => $hasBobotInputs ? $bPg : 50,
                'bobot_esai' => $hasBobotInputs ? $bEsai : 10,
                'opsi' => $opsi,
                'date' => $nowTs,
                'status' => $status,
                'soal_agama' => '-',
                'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                'deskripsi' => '',
                'jml_kompleks' => 0,
                'tampil_kompleks' => 0,
                'bobot_kompleks' => $hasBobotInputs ? $bKomp : 15,
                'jml_jodohkan' => 0,
                'tampil_jodohkan' => 0,
                'bobot_jodohkan' => $hasBobotInputs ? $bJodoh : 15,
                'jml_isian' => 0,
                'tampil_isian' => 0,
                'bobot_isian' => $hasBobotInputs ? $bIsian : 10,
                'status_soal' => 1,
            ];
            $cbt2FlashMsg = 'Bank soal dan bobot nilai berhasil disimpan.';
        }
        cbt2SaveDb($cbt2Db);
        $cbt2BankMap = cbt2IndexBy($cbt2Db['cbt_bank_soal'] ?? [], 'id_bank');
    } elseif ($action === 'delete_bank') {
        $idBank = (int)($_POST['id_bank'] ?? 0);
        $removedBank = array_values(array_filter(
            $cbt2Db['cbt_bank_soal'] ?? [],
            static fn($bk): bool => (int)($bk['id_bank'] ?? 0) === $idBank
        ));
        $removedSoals = array_values(array_filter(
            $cbt2Db['cbt_soal'] ?? [],
            static fn($s): bool => (int)($s['bank_id'] ?? 0) === $idBank
        ));
        if (count($removedBank) > 0 && function_exists('cbt2ArchiveDeleted')) {
            $bkTitle = trim((string)($removedBank[0]['bank_nama'] ?? ($removedBank[0]['bank_kode'] ?? ('Bank Soal #' . $idBank))));
            cbt2ArchiveDeleted(
                'CBT 2 - Bank Soal',
                $bkTitle,
                'Kode: ' . (string)($removedBank[0]['bank_kode'] ?? '-') . ' (' . count($removedSoals) . ' soal)',
                ['cbt_bank_soal' => $removedBank, 'cbt_soal' => $removedSoals],
                (string)($cbt2UserRole ?? ($cbt2Role ?? 'admin'))
            );
        }
        $cbt2Db['cbt_bank_soal'] = array_values(array_filter(
            $cbt2Db['cbt_bank_soal'],
            static fn($bk): bool => (int)($bk['id_bank'] ?? 0) !== $idBank
        ));
        $cbt2Db['cbt_soal'] = array_values(array_filter(
            $cbt2Db['cbt_soal'],
            static fn($s): bool => (int)($s['bank_id'] ?? 0) !== $idBank
        ));
        cbt2SaveDb($cbt2Db);
        $cbt2BankMap = cbt2IndexBy($cbt2Db['cbt_bank_soal'] ?? [], 'id_bank');
        $cbt2FlashMsg = 'Bank soal beserta butir soalnya berhasil dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'save_bobot') {
        $idBank = (int)($_POST['id_bank'] ?? 0);
        foreach ($cbt2Db['cbt_bank_soal'] as &$bk) {
            if ((int)($bk['id_bank'] ?? 0) === $idBank) {
                $bk['bobot_pg'] = max(0, min(100, (int)($_POST['bobot_pg'] ?? 0)));
                $bk['bobot_kompleks'] = max(0, min(100, (int)($_POST['bobot_kompleks'] ?? 0)));
                $bk['bobot_jodohkan'] = max(0, min(100, (int)($_POST['bobot_jodohkan'] ?? 0)));
                $bk['bobot_isian'] = max(0, min(100, (int)($_POST['bobot_isian'] ?? 0)));
                $bk['bobot_esai'] = max(0, min(100, (int)($_POST['bobot_esai'] ?? 0)));
                break;
            }
        }
        unset($bk);
        cbt2SaveDb($cbt2Db);
        $cbt2BankMap = cbt2IndexBy($cbt2Db['cbt_bank_soal'] ?? [], 'id_bank');
        $cbt2FlashMsg = 'Bobot nilai kategori soal berhasil disimpan.';
    } elseif ($action === 'save_soal') {
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $cbt2PostManageBankId = $bankId;
        $soalId = (int)($_POST['id_soal'] ?? 0);
        $jenis = max(1, min(5, (int)($_POST['jenis'] ?? 1)));
        $soalText = cbt2SanitizeQuestionHtml(trim((string)($_POST['soal'] ?? '')));

        $normalizeImg = static function (string $raw): ?string {
            $val = trim($raw);
            if ($val === '') {
                return null;
            }
            if (
                preg_match('#^data:image/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,#i', $val) === 1
                || preg_match('#^https?://#i', $val) === 1
                || str_starts_with($val, '/')
            ) {
                return $val;
            }
            return null;
        };

        $fileImg = $normalizeImg((string)($_POST['file'] ?? ''));
        $fileA = $normalizeImg((string)($_POST['file_a'] ?? ''));
        $fileB = $normalizeImg((string)($_POST['file_b'] ?? ''));
        $fileC = $normalizeImg((string)($_POST['file_c'] ?? ''));
        $fileD = $normalizeImg((string)($_POST['file_d'] ?? ''));
        $fileE = $normalizeImg((string)($_POST['file_e'] ?? ''));
        $tipeFile = null;
        if ($fileImg !== null) {
            if (preg_match('#^data:(image/[a-zA-Z0-9+.\-]+);base64,#', $fileImg, $mm) === 1) {
                $tipeFile = strtolower($mm[1]);
            } elseif (preg_match('#\.(png|jpe?g|gif|webp|bmp|svg)(\?|$)#i', $fileImg, $mm) === 1) {
                $ext = strtolower($mm[1]);
                $tipeFile = 'image/' . ($ext === 'jpg' ? 'jpeg' : ($ext === 'svg' ? 'svg+xml' : $ext));
            }
        }

        if ($bankId > 0 && ($soalText !== '' || $fileImg !== null)) {
            $bankObj = $cbt2BankMap[(string)$bankId] ?? [];
            $mapelId = (int)($bankObj['bank_mapel_id'] ?? 0);
            $opsiA = cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_a'] ?? '')));
            $opsiB = cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_b'] ?? '')));
            $opsiC = cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_c'] ?? '')));
            $opsiD = cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_d'] ?? '')));
            $opsiE = cbt2SanitizeQuestionHtml(trim((string)($_POST['opsi_e'] ?? '')));

            $jawaban = '';
            if ($jenis === 1) {
                $jawaban = strtoupper(trim((string)($_POST['jawaban_pg'] ?? 'A')));
            } elseif ($jenis === 2) {
                $rawK = is_array($_POST['jawaban_kompleks'] ?? null) ? $_POST['jawaban_kompleks'] : ['A'];
                $cleanK = array_values(array_unique(array_map(static fn($x): string => strtoupper(trim((string)$x)), $rawK)));
                $jawaban = (string)json_encode(count($cleanK) > 0 ? $cleanK : ['A']);
            } elseif ($jenis === 3) {
                $lefts = is_array($_POST['jodoh_left'] ?? null) ? $_POST['jodoh_left'] : [];
                $rights = is_array($_POST['jodoh_right'] ?? null) ? $_POST['jodoh_right'] : [];
                $kiriArr = [];
                $kananArr = [];
                $jMap = [];
                $idxP = 0;
                foreach ($lefts as $rawIdx => $lVal) {
                    $lk = trim((string)$lVal);
                    $rk = trim((string)($rights[$rawIdx] ?? ''));
                    if ($lk !== '' || $rk !== '') {
                        $kiriArr[] = $lk !== '' ? $lk : ('Pernyataan ' . ($idxP + 1));
                        $kananArr[] = $rk !== '' ? $rk : ('Pasangan ' . ($idxP + 1));
                        $jMap[(string)$idxP] = [(string)$idxP];
                        $idxP++;
                    }
                }
                $jawaban = (string)json_encode([
                    'model' => '1',
                    'type' => '1',
                    'kiri' => $kiriArr,
                    'kanan' => $kananArr,
                    'jawaban' => $jMap,
                ], JSON_UNESCAPED_UNICODE);
            } elseif ($jenis === 4) {
                $jawaban = trim((string)($_POST['jawaban_isian'] ?? ''));
            } else {
                $jawaban = trim((string)($_POST['jawaban_esai'] ?? ''));
            }

            $nowSec = time();
            if ($soalId > 0) {
                foreach ($cbt2Db['cbt_soal'] as &$so) {
                    if ((int)($so['id_soal'] ?? 0) === $soalId) {
                        $so['jenis'] = $jenis;
                        $so['soal'] = $soalText;
                        $so['file'] = $fileImg;
                        $so['tipe_file'] = $tipeFile;
                        $so['opsi_a'] = $opsiA;
                        $so['opsi_b'] = $opsiB;
                        $so['opsi_c'] = $opsiC;
                        $so['opsi_d'] = $opsiD;
                        $so['opsi_e'] = $opsiE;
                        $so['file_a'] = $fileA;
                        $so['file_b'] = $fileB;
                        $so['file_c'] = $fileC;
                        $so['file_d'] = $fileD;
                        $so['file_e'] = $fileE;
                        $so['jawaban'] = $jawaban;
                        $so['tampilkan'] = isset($_POST['tampilkan']) ? 1 : 0;
                        $so['updated_on'] = $nowSec;
                        break;
                    }
                }
                unset($so);
                $cbt2FlashMsg = 'Butir soal berhasil diperbarui.';
            } else {
                $sameCount = count(array_filter(
                    $cbt2Db['cbt_soal'],
                    static fn($s): bool => (int)($s['bank_id'] ?? 0) === $bankId && (int)($s['jenis'] ?? 0) === $jenis
                ));
                $cbt2Db['cbt_soal'][] = [
                    'id_soal' => cbt2NextId($cbt2Db['cbt_soal'], 'id_soal'),
                    'bank_id' => $bankId,
                    'mapel_id' => $mapelId,
                    'jenis' => $jenis,
                    'nomor_soal' => $sameCount + 1,
                    'file' => $fileImg,
                    'file1' => null,
                    'tipe_file' => $tipeFile,
                    'soal' => $soalText,
                    'opsi_a' => $opsiA,
                    'opsi_b' => $opsiB,
                    'opsi_c' => $opsiC,
                    'opsi_d' => $opsiD,
                    'opsi_e' => $opsiE,
                    'file_a' => $fileA,
                    'file_b' => $fileB,
                    'file_c' => $fileC,
                    'file_d' => $fileD,
                    'file_e' => $fileE,
                    'jawaban' => $jawaban,
                    'created_on' => $nowSec,
                    'updated_on' => $nowSec,
                    'tampilkan' => isset($_POST['tampilkan']) ? 1 : 0,
                    'deskripsi' => '',
                    'kesulitan' => 2,
                    'timer' => 0,
                    'timer_menit' => 0,
                ];
                $cbt2FlashMsg = 'Soal berhasil disimpan.';
            }
            cbt2SyncBankQuestionCounts($cbt2Db, $bankId);
            cbt2SaveDb($cbt2Db);
        } else {
            $cbt2FlashMsg = 'Pertanyaan soal atau gambar soal wajib diisi.';
            $cbt2FlashType = 'error';
        }
    } elseif ($action === 'delete_soal') {
        $soalId = (int)($_POST['id_soal'] ?? 0);
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $cbt2PostManageBankId = $bankId;
        $removedSoal = array_values(array_filter(
            $cbt2Db['cbt_soal'] ?? [],
            static fn($s): bool => (int)($s['id_soal'] ?? 0) === $soalId
        ));
        if (count($removedSoal) > 0 && function_exists('cbt2ArchiveDeleted')) {
            cbt2ArchiveDeleted(
                'CBT 2 - Butir Soal',
                'Soal #' . (string)($removedSoal[0]['nomor_soal'] ?? $soalId) . ' (Bank #' . ($bankId ?: (int)($removedSoal[0]['bank_id'] ?? 0)) . ')',
                mb_substr(trim(strip_tags((string)($removedSoal[0]['soal'] ?? ''))), 0, 120),
                ['cbt_soal' => $removedSoal],
                (string)($cbt2UserRole ?? ($cbt2Role ?? 'admin'))
            );
        }
        $cbt2Db['cbt_soal'] = array_values(array_filter(
            $cbt2Db['cbt_soal'],
            static fn($s): bool => (int)($s['id_soal'] ?? 0) !== $soalId
        ));
        if ($bankId > 0) {
            cbt2SyncBankQuestionCounts($cbt2Db, $bankId);
        }
        cbt2SaveDb($cbt2Db);
        $cbt2FlashMsg = 'Butir soal berhasil dipindahkan ke Arsip Data Terhapus.';
    } elseif ($action === 'import_doc') {
        $bankId = (int)($_POST['bank_id'] ?? 0);
        $importMode = (string)($_POST['import_mode'] ?? 'append') === 'replace' ? 'replace' : 'append';
        $itemsDecoded = json_decode((string)($_POST['items_json'] ?? '[]'), true);
        if ($bankId > 0 && isset($cbt2BankMap[(string)$bankId]) && is_array($itemsDecoded) && count($itemsDecoded) > 0) {
            $cbt2PostManageBankId = $bankId;
            $bankObj = $cbt2BankMap[(string)$bankId];
            $mapelId = (int)($bankObj['bank_mapel_id'] ?? 0);
            if ($importMode === 'replace') {
                $replacedSoals = array_values(array_filter(
                    $cbt2Db['cbt_soal'] ?? [],
                    static fn($s): bool => (int)($s['bank_id'] ?? 0) === $bankId
                ));
                if (count($replacedSoals) > 0 && function_exists('cbt2ArchiveDeleted')) {
                    cbt2ArchiveDeleted(
                        'CBT 2 - Impor Soal (Ganti Semua)',
                        (string)($bankObj['bank_nama'] ?? ($bankObj['bank_kode'] ?? ('Bank #' . $bankId))),
                        count($replacedSoals) . ' butir soal diganti melalui Impor Dokumen',
                        ['cbt_soal' => $replacedSoals],
                        (string)($cbt2UserRole ?? ($cbt2Role ?? 'admin'))
                    );
                }
                $cbt2Db['cbt_soal'] = array_values(array_filter(
                    $cbt2Db['cbt_soal'],
                    static fn($s): bool => (int)($s['bank_id'] ?? 0) !== $bankId
                ));
            }
            $countsByJenis = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
            foreach ($cbt2Db['cbt_soal'] as $ex) {
                if ((int)($ex['bank_id'] ?? 0) === $bankId) {
                    $ej = max(1, min(5, (int)($ex['jenis'] ?? 1)));
                    $countsByJenis[$ej]++;
                }
            }
            $nextSoalId = cbt2NextId($cbt2Db['cbt_soal'], 'id_soal');
            $nowSec = time();
            $importedCount = 0;
            foreach ($itemsDecoded as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $j = max(1, min(5, (int)($item['jenis'] ?? 1)));
                $soalClean = cbt2SanitizeQuestionHtml((string)($item['soal'] ?? ''));
                if ($soalClean === '') {
                    continue;
                }
                $countsByJenis[$j]++;
                $cbt2Db['cbt_soal'][] = [
                    'id_soal' => $nextSoalId++,
                    'bank_id' => $bankId,
                    'mapel_id' => $mapelId,
                    'jenis' => $j,
                    'nomor_soal' => $countsByJenis[$j],
                    'file' => null,
                    'file1' => null,
                    'tipe_file' => null,
                    'soal' => $soalClean,
                    'opsi_a' => cbt2SanitizeQuestionHtml((string)($item['opsi_a'] ?? '')),
                    'opsi_b' => cbt2SanitizeQuestionHtml((string)($item['opsi_b'] ?? '')),
                    'opsi_c' => cbt2SanitizeQuestionHtml((string)($item['opsi_c'] ?? '')),
                    'opsi_d' => cbt2SanitizeQuestionHtml((string)($item['opsi_d'] ?? '')),
                    'opsi_e' => cbt2SanitizeQuestionHtml((string)($item['opsi_e'] ?? '')),
                    'file_a' => null,
                    'file_b' => null,
                    'file_c' => null,
                    'file_d' => null,
                    'file_e' => null,
                    'jawaban' => (string)($item['jawaban'] ?? ($j === 1 ? 'A' : ($j === 2 ? '["A"]' : ''))),
                    'created_on' => $nowSec,
                    'updated_on' => $nowSec,
                    'tampilkan' => 1,
                    'deskripsi' => '',
                    'kesulitan' => 2,
                    'timer' => 0,
                    'timer_menit' => 0,
                ];
                $importedCount++;
            }
            cbt2SyncBankQuestionCounts($cbt2Db, $bankId);
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = $importedCount . ' butir soal berhasil diimpor dari dokumen.';
        } else {
            $cbt2FlashMsg = 'Tidak ada butir soal valid untuk diimpor.';
            $cbt2FlashType = 'error';
        }
    }
}

$banks = array_values($cbt2Db['cbt_bank_soal'] ?? []);
$soalList = array_values($cbt2Db['cbt_soal'] ?? []);
$jadwals = array_values($cbt2Db['cbt_jadwal'] ?? []);

$jenisMeta = [
    1 => [
        'label' => 'Pilihan Ganda',
        'short' => 'PG',
        'bar' => 'from-sky-500 to-cyan-400',
        'dot' => 'bg-sky-500',
        'header' => 'bg-gradient-to-r from-sky-50 via-cyan-50/70 to-white border-sky-200/80',
        'text' => 'text-sky-700',
    ],
    2 => [
        'label' => 'PG Kompleks',
        'short' => 'Komp',
        'bar' => 'from-violet-500 to-purple-400',
        'dot' => 'bg-violet-500',
        'header' => 'bg-gradient-to-r from-violet-50 via-purple-50/70 to-white border-violet-200/80',
        'text' => 'text-violet-700',
    ],
    3 => [
        'label' => 'Menjodohkan',
        'short' => 'Jodoh',
        'bar' => 'from-amber-500 to-orange-400',
        'dot' => 'bg-amber-500',
        'header' => 'bg-gradient-to-r from-amber-50 via-orange-50/70 to-white border-amber-200/80',
        'text' => 'text-amber-700',
    ],
    4 => [
        'label' => 'Isian Singkat',
        'short' => 'Isian',
        'bar' => 'from-emerald-500 to-teal-400',
        'dot' => 'bg-emerald-500',
        'header' => 'bg-gradient-to-r from-emerald-50 via-teal-50/70 to-white border-emerald-200/80',
        'text' => 'text-emerald-700',
    ],
    5 => [
        'label' => 'Uraian / Esai',
        'short' => 'Esai',
        'bar' => 'from-rose-500 to-pink-400',
        'dot' => 'bg-rose-500',
        'header' => 'bg-gradient-to-r from-rose-50 via-pink-50/70 to-white border-rose-200/80',
        'text' => 'text-rose-700',
    ],
];

$bankStripGradients = [
    'from-teal-500 via-cyan-500 to-sky-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-emerald-500 via-teal-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
    'from-sky-500 via-blue-500 to-indigo-500',
    'from-rose-500 via-pink-500 to-fuchsia-500',
];
$bankIconGradients = [
    'from-teal-500 to-cyan-600',
    'from-indigo-500 to-violet-600',
    'from-emerald-500 to-teal-600',
    'from-amber-500 to-orange-600',
    'from-sky-500 to-blue-600',
    'from-rose-500 to-pink-600',
];

$soalStatsByBank = [];
$globalTypeCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($soalList as $s) {
    $bid = (string)($s['bank_id'] ?? '');
    $j = (int)($s['jenis'] ?? 1);
    if ($j < 1 || $j > 5) {
        $j = 1;
    }
    $globalTypeCounts[$j]++;
    if (!isset($soalStatsByBank[$bid])) {
        $soalStatsByBank[$bid] = ['total' => 0, 'counts' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]];
    }
    $soalStatsByBank[$bid]['total']++;
    $soalStatsByBank[$bid]['counts'][$j]++;
}

$scheduledBankIds = [];
foreach ($jadwals as $jw) {
    if ((int)($jw['status'] ?? 0) === 1) {
        $scheduledBankIds[(string)($jw['id_bank'] ?? '')] = true;
    }
}

$manageBankId = $cbt2PostManageBankId > 0 ? $cbt2PostManageBankId : (int)($_GET['bank_id'] ?? 0);
$managedBank = null;
if ($manageBankId > 0) {
    foreach ($banks as $bk) {
        if ((int)($bk['id_bank'] ?? 0) === $manageBankId) {
            $managedBank = $bk;
            break;
        }
    }
}

$editBankId = (int)($_GET['edit_bank'] ?? 0);
$editingBank = null;
if ($editBankId > 0) {
    foreach ($banks as $bk) {
        if ((int)($bk['id_bank'] ?? 0) === $editBankId) {
            $editingBank = $bk;
            break;
        }
    }
}

$editSoalId = (int)($_GET['edit_soal'] ?? 0);
$editingSoal = null;
if ($editSoalId > 0) {
    foreach ($soalList as $so) {
        if ((int)($so['id_soal'] ?? 0) === $editSoalId) {
            $editingSoal = $so;
            break;
        }
    }
}

$availableLevelSet = [];
foreach (($cbt2Db['level_kelas'] ?? []) as $lv) {
    $lVal = trim((string)($lv['level'] ?? ''));
    if ($lVal !== '') {
        $availableLevelSet[$lVal] = $lVal;
    }
}
foreach ($banks as $bk) {
    $lVal = trim((string)($bk['bank_level'] ?? ''));
    if ($lVal !== '') {
        $availableLevelSet[$lVal] = $lVal;
    }
}
$availableLevels = array_values($availableLevelSet);
sort($availableLevels, SORT_NATURAL);
if (count($availableLevels) === 0) {
    $availableLevels = ['7', '8', '9'];
}

// Guru Pembuat diambil langsung dari menu Data Wali Kelas aplikasi utama ($state['homeroomTeachers'])
$mainStateForWali = (isset($state) && is_array($state))
    ? $state
    : (class_exists('SchoolRepository') ? SchoolRepository::getStateForMenu('walikelas') : []);
$waliKelasGurus = [];
$hasMainHomeroomArray = is_array($mainStateForWali['homeroomTeachers'] ?? null);

if ($hasMainHomeroomArray) {
    $mainClassesList = is_array($mainStateForWali['classes'] ?? null) ? $mainStateForWali['classes'] : [];
    $mainClassNameById = [];
    $mainClassNameByTeacher = [];
    foreach ($mainClassesList as $mc) {
        if (!is_array($mc)) {
            continue;
        }
        $mcId = trim((string)($mc['id'] ?? ''));
        $mcName = trim((string)($mc['name'] ?? ''));
        $mcHt = strtolower(trim((string)($mc['homeroomTeacher'] ?? '')));
        if ($mcId !== '' && $mcName !== '') {
            $mainClassNameById[$mcId] = $mcName;
        }
        if ($mcHt !== '' && $mcName !== '' && !isset($mainClassNameByTeacher[$mcHt])) {
            $mainClassNameByTeacher[$mcHt] = $mcName;
        }
    }

    $guruByNipMap = [];
    $guruByNameMap = [];
    $maxGuruId = 0;
    foreach (($cbt2Db['master_guru'] ?? []) as $gr) {
        $gid = (int)($gr['id_guru'] ?? 0);
        if ($gid > $maxGuruId) {
            $maxGuruId = $gid;
        }
        $nipKey = strtolower(trim((string)($gr['nip'] ?? '')));
        $nameKey = strtolower(trim((string)($gr['nama_guru'] ?? '')));
        if ($nipKey !== '' && $nipKey !== '-') {
            $guruByNipMap[$nipKey] = $gr;
        }
        if ($nameKey !== '') {
            $guruByNameMap[$nameKey] = $gr;
        }
    }

    $addedNewGuru = false;
    $seenWaliIds = [];
    foreach ($mainStateForWali['homeroomTeachers'] as $ht) {
        if (!is_array($ht)) {
            continue;
        }
        $statusVal = trim((string)($ht['status'] ?? 'Aktif'));
        if ($statusVal !== '' && strcasecmp($statusVal, 'Aktif') !== 0) {
            continue;
        }
        $htName = trim((string)($ht['name'] ?? ''));
        if ($htName === '') {
            continue;
        }
        $htNip = trim((string)($ht['nip'] ?? ''));
        $htNipKey = strtolower($htNip);
        $htNameKey = strtolower($htName);

        $matchedGuru = ($htNipKey !== '' && $htNipKey !== '-') ? ($guruByNipMap[$htNipKey] ?? null) : null;
        if ($matchedGuru === null) {
            $matchedGuru = $guruByNameMap[$htNameKey] ?? null;
        }
        if ($matchedGuru === null) {
            $maxGuruId++;
            $newGid = $maxGuruId;
            $matchedGuru = [
                'id_guru' => $newGid,
                'id_user' => 0,
                'nip' => $htNip,
                'nama_guru' => $htName,
                'email' => trim((string)($ht['email'] ?? '')),
                'kode_guru' => sprintf('G%02d', $newGid),
                'username' => 'guru' . $newGid,
                'password' => '',
                'no_hp' => trim((string)($ht['phone'] ?? '')),
                'tgs_tambahan' => 'Wali Kelas',
                'status_aktif' => 'Aktif',
                'foto' => '/cbt2/img/guru.png',
            ];
            $cbt2Db['master_guru'][] = $matchedGuru;
            $cbt2GuruMap[(string)$newGid] = $matchedGuru;
            $guruByNameMap[$htNameKey] = $matchedGuru;
            if ($htNipKey !== '' && $htNipKey !== '-') {
                $guruByNipMap[$htNipKey] = $matchedGuru;
            }
            $addedNewGuru = true;
        }

        $gid = (int)($matchedGuru['id_guru'] ?? 0);
        if ($gid <= 0 || isset($seenWaliIds[$gid])) {
            continue;
        }
        $seenWaliIds[$gid] = true;

        $htClassId = trim((string)($ht['classId'] ?? ''));
        $kelasLabel = $htClassId !== '' ? ($mainClassNameById[$htClassId] ?? '') : ($mainClassNameByTeacher[$htNameKey] ?? '');
        $specialty = trim((string)($ht['subjectSpecialty'] ?? ''));
        $extraMeta = $kelasLabel !== ''
            ? ('Wali Kelas ' . $kelasLabel)
            : (($specialty !== '' && $specialty !== '-' && $specialty !== 'Umum') ? ('Wali Kelas · ' . $specialty) : 'Wali Kelas');

        $waliKelasGurus[] = [
            'id_guru' => $gid,
            'nama_guru' => $htName,
            'kelas_names' => $kelasLabel !== '' ? [$kelasLabel] : [],
            'label' => $htName . ' (' . $extraMeta . ')',
        ];
    }
    if ($addedNewGuru) {
        cbt2SaveDb($cbt2Db);
    }
} else {
    $waliKelasMap = [];
    $activeTpId = (int)($cbt2ActiveTp['id_tp'] ?? 0);
    $kelasByIdMap = [];
    foreach (($cbt2Db['master_kelas'] ?? []) as $mk) {
        $kid = (int)($mk['id_kelas'] ?? 0);
        if ($kid > 0) {
            $kelasByIdMap[$kid] = $mk;
        }
        $gid = (int)($mk['guru_id'] ?? 0);
        $namaKelas = trim((string)($mk['nama_kelas'] ?? ''));
        if ($gid > 0) {
            if (!isset($waliKelasMap[$gid])) {
                $waliKelasMap[$gid] = [];
            }
            if ($namaKelas !== '' && !in_array($namaKelas, $waliKelasMap[$gid], true)) {
                $waliKelasMap[$gid][] = $namaKelas;
            }
        }
    }
    $jabatanList = is_array($cbt2Db['jabatan_guru'] ?? null) ? $cbt2Db['jabatan_guru'] : [];
    $waliJabatanActive = array_filter(
        $jabatanList,
        static fn($jg): bool => (int)($jg['id_jabatan'] ?? 0) === 4 && ($activeTpId === 0 || (int)($jg['id_tp'] ?? 0) === $activeTpId)
    );
    $waliJabatanSource = count($waliJabatanActive) > 0
        ? $waliJabatanActive
        : array_filter($jabatanList, static fn($jg): bool => (int)($jg['id_jabatan'] ?? 0) === 4);
    foreach ($waliJabatanSource as $jg) {
        $gid = (int)($jg['id_guru'] ?? 0);
        if ($gid <= 0) {
            continue;
        }
        if (!isset($waliKelasMap[$gid])) {
            $waliKelasMap[$gid] = [];
        }
        $kId = (int)($jg['id_kelas'] ?? 0);
        $namaKelas = isset($kelasByIdMap[$kId]) ? trim((string)($kelasByIdMap[$kId]['nama_kelas'] ?? '')) : '';
        if ($namaKelas !== '' && !in_array($namaKelas, $waliKelasMap[$gid], true)) {
            $waliKelasMap[$gid][] = $namaKelas;
        }
    }
    foreach (($cbt2Db['master_guru'] ?? []) as $gr) {
        $gid = (int)($gr['id_guru'] ?? 0);
        if ($gid <= 0) {
            continue;
        }
        $hasTgs = stripos((string)($gr['tgs_tambahan'] ?? ''), 'wali kelas') !== false;
        if (!array_key_exists($gid, $waliKelasMap) && !$hasTgs) {
            continue;
        }
        $kelasNames = $waliKelasMap[$gid] ?? [];
        $namaGuru = trim((string)($gr['nama_guru'] ?? '-'));
        $waliKelasGurus[] = [
            'id_guru' => $gid,
            'nama_guru' => $namaGuru,
            'kelas_names' => $kelasNames,
            'label' => count($kelasNames) > 0 ? ($namaGuru . ' (Wali Kelas ' . implode(', ', $kelasNames) . ')') : ($namaGuru . ' (Wali Kelas)'),
        ];
    }
}
?>
<div class="space-y-3">
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <?php if ($managedBank !== null):
    $bankSoals = array_values(array_filter(
        $soalList,
        static fn(array $s): bool => (int)($s['bank_id'] ?? 0) === $manageBankId
    ));
    $mp = $cbt2MapelMap[(string)($managedBank['bank_mapel_id'] ?? '')] ?? [];
    $gr = $cbt2GuruMap[(string)($managedBank['bank_guru_id'] ?? '')] ?? [];
    $bankCounts = $soalStatsByBank[(string)$manageBankId]['counts'] ?? [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $totalInBank = count($bankSoals);
  ?>
    <!-- Vibrant Bank Header Banner -->
    <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-indigo-600 via-teal-600 to-emerald-600 cbt2-animated-gradient text-white px-4 py-3.5 shadow-md cbt2-fade-up">
      <span aria-hidden="true" class="pointer-events-none absolute -top-14 -right-12 w-52 h-52 rounded-full bg-white/15 blur-2xl cbt2-float-orb"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/3 w-60 h-60 rounded-full bg-cyan-300/20 blur-2xl cbt2-float-orb-reverse"></span>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt2-shimmer-sweep"></div>

      <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3 min-w-0">
          <a href="index.php?menu=ujian-cbt-2-cbtbanksoal"
             class="p-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white transition-colors shrink-0"
             title="Kembali ke Daftar Bank Soal">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
          </a>
          <div class="min-w-0">
            <div class="text-xs font-medium text-teal-100 flex flex-wrap items-center gap-x-2 gap-y-0.5 tabular-nums">
              <span class="font-mono font-bold text-white"><?= e((string)($managedBank['bank_kode'] ?? '-')) ?></span>
              <span>·</span>
              <span><?= e((string)($mp['nama_mapel'] ?? 'Mata Pelajaran')) ?></span>
              <span>·</span>
              <span>Tingkat <?= e((string)($managedBank['bank_level'] ?? '-')) ?></span>
              <span>·</span>
              <span>TP <?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?> (<?= e((string)($cbt2ActiveSmt['nama_smt'] ?? $cbt2ActiveSmt['smt'] ?? '-')) ?>)</span>
            </div>
            <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight mt-0.5 truncate">
              <?= e((string)($managedBank['bank_nama'] ?? '-')) ?>
            </h2>
            <p class="text-xs text-white/85 mt-1 tabular-nums">
              Penyusun: <?= e((string)($gr['nama_guru'] ?? '-')) ?> · KKM <?= (int)($managedBank['kkm'] ?? 75) ?> · <?= (int)($managedBank['opsi'] ?? 4) ?> Opsi PG ·
              <strong class="text-white"><?= $totalInBank ?> Butir Soal</strong>
            </p>
          </div>
        </div>

        <?php if ($cbt2IsStaff): ?>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" id="cbt2OpenCreateSoalBtn"
                    class="px-4 py-2.5 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md inline-flex items-center gap-1.5 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i> Buat Soal Baru
            </button>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Live 5-Type Composition + Filter Tabs -->
    <section class="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt2-fade-up cbt2-stagger-1">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
          <h3 class="font-display text-sm font-bold text-slate-900">Komposisi &amp; Filter Tipe Soal AKM</h3>
          <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
            Menampilkan <span id="cbt2SoalVisibleCount"><?= $totalInBank ?></span> dari <?= $totalInBank ?> butir soal
          </p>
        </div>
        <div class="relative w-full md:w-72">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="cbt2SoalSearchInput" placeholder="Cari isi soal atau kunci jawaban..."
                 class="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors">
          <button type="button" id="cbt2SoalSearchClear" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <!-- Animated Segmented Bar -->
      <div class="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
        <?php if ($totalInBank === 0): ?>
          <div class="h-full w-full bg-slate-200/70"></div>
        <?php else: ?>
          <?php foreach ([1, 2, 3, 4, 5] as $jType):
            $cnt = $bankCounts[$jType];
            if ($cnt === 0) {
                continue;
            }
            $pct = ($cnt / $totalInBank) * 100;
          ?>
            <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
                 class="h-full bg-gradient-to-r <?= $jenisMeta[$jType]['bar'] ?> cbt2-bar-grow"
                 title="<?= e($jenisMeta[$jType]['label']) ?>: <?= $cnt ?> soal"></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Interactive Filter Tabs -->
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-type="0"
                class="cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all whitespace-nowrap shrink-0 cursor-pointer bg-slate-900 text-white shadow-sm">
          Semua (<?= $totalInBank ?>)
        </button>
        <?php foreach ([1, 2, 3, 4, 5] as $jType):
          $jm = $jenisMeta[$jType];
        ?>
          <button type="button" data-type="<?= $jType ?>" data-active-grad="<?= e($jm['bar']) ?>" data-dot="<?= e($jm['dot']) ?>"
                  class="cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer bg-slate-100 text-slate-700 hover:bg-slate-200">
            <span class="cbt2-tab-dot w-2 h-2 rounded-full <?= $jm['dot'] ?>"></span>
            <span><?= e($jm['label']) ?> (<?= $bankCounts[$jType] ?>)</span>
          </button>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Questions List -->
    <?php if ($totalInBank === 0): ?>
      <div class="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2 cbt2-fade-up">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="book-open" class="w-5 h-5"></i>
        </div>
        <h4 class="font-display text-sm font-bold text-slate-900">Belum ada butir soal pada bank ini</h4>
        <p class="text-xs text-slate-500">Klik tombol Buat Soal Baru di kanan atas untuk menambahkan butir soal.</p>
      </div>
    <?php else: ?>
      <div id="cbt2SoalListWrap" class="space-y-3">
        <?php foreach ($bankSoals as $idx => $s):
          $sid = (int)($s['id_soal'] ?? 0);
          $j = max(1, min(5, (int)($s['jenis'] ?? 1)));
          $jm = $jenisMeta[$j];
          $soalSafeHtml = cbt2SanitizeQuestionHtml((string)($s['soal'] ?? ''));
          $fileImg = trim((string)($s['file'] ?? ''));
          $kompKeys = [];
          $jodohData = null;
          if ($j === 2) {
              $decodedK = json_decode((string)($s['jawaban'] ?? '[]'), true);
              if (is_array($decodedK)) {
                  $kompKeys = array_map(static fn($v): string => strtoupper(trim((string)$v)), $decodedK);
              }
          } elseif ($j === 3) {
              $decodedJ = json_decode((string)($s['jawaban'] ?? '{}'), true);
              if (is_array($decodedJ)) {
                  $jodohData = $decodedJ;
              }
          }
          $plainSearch = strtolower(trim(
              strip_tags($soalSafeHtml . ' ' . (string)($s['opsi_a'] ?? '') . ' ' . (string)($s['opsi_b'] ?? '') . ' ' . (string)($s['opsi_c'] ?? '') . ' ' . (string)($s['opsi_d'] ?? '') . ' ' . (string)($s['opsi_e'] ?? '') . ' ' . (string)($s['jawaban'] ?? ''))
          ));
          $soalJsonAttr = htmlspecialchars((string)json_encode([
              'id_soal' => $sid,
              'bank_id' => $manageBankId,
              'jenis' => $j,
              'soal' => (string)($s['soal'] ?? ''),
              'file' => $fileImg,
              'opsi_a' => (string)($s['opsi_a'] ?? ''),
              'opsi_b' => (string)($s['opsi_b'] ?? ''),
              'opsi_c' => (string)($s['opsi_c'] ?? ''),
              'opsi_d' => (string)($s['opsi_d'] ?? ''),
              'opsi_e' => (string)($s['opsi_e'] ?? ''),
              'file_a' => (string)($s['file_a'] ?? ''),
              'file_b' => (string)($s['file_b'] ?? ''),
              'file_c' => (string)($s['file_c'] ?? ''),
              'file_d' => (string)($s['file_d'] ?? ''),
              'file_e' => (string)($s['file_e'] ?? ''),
              'jawaban' => (string)($s['jawaban'] ?? ''),
              'tampilkan' => (int)($s['tampilkan'] ?? 1),
          ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
        ?>
          <article class="cbt2-soal-card bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs transition-all duration-200 hover:shadow-md cbt2-fade-up"
                   data-jenis="<?= $j ?>"
                   data-search="<?= e($plainSearch) ?>">
            <div class="px-4 py-2.5 border-b flex items-center justify-between gap-2.5 <?= $jm['header'] ?>">
              <div class="flex items-center gap-2 text-xs">
                <span class="w-6 h-6 rounded-lg bg-gradient-to-br <?= $jm['bar'] ?> text-white font-mono font-bold text-[11px] flex items-center justify-center shadow-xs tabular-nums">
                  <?= $idx + 1 ?>
                </span>
                <span class="font-semibold <?= $jm['text'] ?>"><?= e($jm['label']) ?></span>
                <span class="text-slate-300">·</span>
                <span class="text-slate-500 font-mono tabular-nums">No. <?= (int)($s['nomor_soal'] ?? ($idx + 1)) ?></span>
              </div>

              <?php if ($cbt2IsStaff): ?>
                <div class="flex items-center gap-1 shrink-0">
                  <button type="button" onclick="cbt2OpenSoalEdit(this)" data-soal="<?= $soalJsonAttr ?>"
                          class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-700 hover:text-teal-700 hover:bg-white/80 inline-flex items-center gap-1 transition-colors cursor-pointer" title="Edit Soal">
                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                    <span>Edit</span>
                  </button>
                  <button type="button" onclick="cbt2ShowDeleteConfirm(this)"
                          class="cbt2-del-trigger p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Soal">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  </button>
                  <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $manageBankId ?>" class="cbt2-del-confirm hidden items-center gap-1">
                    <input type="hidden" name="cbt2_action" value="delete_soal">
                    <input type="hidden" name="bank_id" value="<?= $manageBankId ?>">
                    <input type="hidden" name="id_soal" value="<?= $sid ?>">
                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Hapus</button>
                    <button type="button" onclick="cbt2CancelDeleteConfirm(this)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-semibold cursor-pointer">Batal</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>

            <div class="p-3 sm:p-3.5 space-y-2.5">
              <?php $soalHasHtml = preg_match('/<[a-z][\s\S]*>/i', $soalSafeHtml) === 1; ?>
              <div class="cbt2-math-render text-sm text-slate-900 leading-relaxed <?= $soalHasHtml ? '' : 'whitespace-pre-line ' ?>[&_img]:max-h-52 [&_img]:rounded-lg [&_img]:my-1.5">
                <?= $soalHasHtml ? $soalSafeHtml : e((string)($s['soal'] ?? '')) ?>
              </div>

              <?php if ($fileImg !== ''): ?>
                <div class="pt-1">
                  <img src="<?= e($fileImg) ?>" alt="Gambar Stimulus Soal" referrerpolicy="no-referrer"
                       class="max-h-60 rounded-xl border border-slate-200 bg-slate-50 object-contain">
                </div>
              <?php endif; ?>

              <?php
                $optsWithContent = [];
                foreach (['A', 'B', 'C', 'D', 'E'] as $optL) {
                    $low = strtolower($optL);
                    $ov = trim((string)($s['opsi_' . $low] ?? ''));
                    $oimg = trim((string)($s['file_' . $low] ?? ''));
                    if ($ov !== '' || $oimg !== '') {
                        $optsWithContent[] = ['letter' => $optL, 'val' => $ov, 'img' => $oimg];
                    }
                }
              ?>
              <?php if (count($optsWithContent) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700 pt-1">
                  <?php foreach ($optsWithContent as $oc):
                    $optL = $oc['letter'];
                    $ov = $oc['val'];
                    $oimg = $oc['img'];
                    $isAns = $j === 1
                        ? (strtoupper(trim((string)($s['jawaban'] ?? ''))) === $optL)
                        : ($j === 2 && in_array($optL, $kompKeys, true));
                    $optHasHtml = $ov !== '' && preg_match('/<[a-z][\s\S]*>/i', $ov) === 1;
                  ?>
                    <div class="px-3 py-2 rounded-xl border flex items-start gap-2 transition-colors <?= $isAns ? 'border-emerald-400 bg-gradient-to-r from-emerald-50 to-teal-50/70 font-semibold text-emerald-950' : 'border-slate-200 bg-slate-50/60' ?>">
                      <span class="font-mono font-bold shrink-0 <?= $isAns ? 'text-emerald-700' : 'text-slate-600' ?>"><?= $optL ?>.</span>
                      <div class="min-w-0 flex-1 space-y-1.5">
                        <?php if ($ov !== ''): ?>
                          <div class="cbt2-math-render min-w-0 [&_p]:inline [&_img]:max-h-24 [&_img]:rounded <?= $optHasHtml ? '' : 'whitespace-pre-line' ?>">
                            <?= $optHasHtml ? cbt2SanitizeQuestionHtml($ov) : e($ov) ?>
                          </div>
                        <?php endif; ?>
                        <?php if ($oimg !== ''): ?>
                          <img src="<?= e($oimg) ?>" alt="Gambar opsi <?= $optL ?>" referrerpolicy="no-referrer"
                               class="max-h-28 rounded-lg border border-slate-200 bg-white object-contain">
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php if ($j === 3 && is_array($jodohData)): ?>
                <div class="text-xs text-slate-700 bg-amber-50/60 border border-amber-200/70 px-3.5 py-2.5 rounded-xl space-y-1.5">
                  <?php
                    $kiriList = is_array($jodohData['kiri'] ?? null) ? $jodohData['kiri'] : [];
                    $kananList = is_array($jodohData['kanan'] ?? null) ? $jodohData['kanan'] : [];
                    $jAns = is_array($jodohData['jawaban'] ?? null) ? $jodohData['jawaban'] : [];
                    if (count($kiriList) > 0):
                        foreach ($kiriList as $kIdx => $kLabel):
                            $targetIndices = is_array($jAns[(string)$kIdx] ?? null) ? $jAns[(string)$kIdx] : [];
                            $targetLabels = [];
                            foreach ($targetIndices as $ri) {
                                if (isset($kananList[(int)$ri])) {
                                    $targetLabels[] = (string)$kananList[(int)$ri];
                                }
                            }
                  ?>
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-medium text-slate-900 cbt2-math-render"><?= e((string)$kLabel) ?></span>
                        <span class="text-amber-500 font-bold">&#8594;</span>
                        <span class="font-semibold text-amber-900 cbt2-math-render"><?= e(count($targetLabels) > 0 ? implode(', ', $targetLabels) : '-') ?></span>
                      </div>
                    <?php endforeach;
                    else:
                        foreach ($jAns as $kLeft => $vRight):
                    ?>
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-medium text-slate-900 cbt2-math-render"><?= e((string)$kLeft) ?></span>
                        <span class="text-amber-500 font-bold">&#8594;</span>
                        <span class="font-semibold text-amber-900 cbt2-math-render"><?= e(is_array($vRight) ? implode(', ', $vRight) : (string)$vRight) ?></span>
                      </div>
                    <?php endforeach; endif; ?>
                </div>
              <?php elseif ($j === 4 || $j === 5):
                $rawKunci = trim((string)($s['jawaban'] ?? ''));
                $kunciHasHtml = $rawKunci !== '' && preg_match('/<[a-z][\s\S]*>/i', $rawKunci) === 1;
              ?>
                <div class="text-xs text-emerald-900 bg-emerald-50/70 border border-emerald-200/70 px-3.5 py-2 rounded-xl flex items-start gap-1.5">
                  <span class="font-mono font-bold shrink-0">Kunci:</span>
                  <div class="cbt2-math-render min-w-0"><?= $rawKunci === '' ? '-' : ($kunciHasHtml ? cbt2SanitizeQuestionHtml($rawKunci) : e($rawKunci)) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div id="cbt2SoalNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="book-open" class="w-5 h-5"></i>
        </div>
        <h4 class="font-display text-sm font-bold text-slate-900">Tidak ada soal yang cocok dengan filter</h4>
        <p class="text-xs text-slate-500">Coba ubah kata kunci pencarian atau pilih tab Semua.</p>
      </div>
    <?php endif; ?>

    <?php if ($cbt2IsStaff): ?>
      <!-- Modal Create / Edit Butir Soal (5 Tipe AKM + Gambar + Rumus Matematika) -->
      <div id="cbt2SoalModal" class="<?= $editingSoal !== null ? 'flex' : 'hidden' ?> fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-xl my-auto cbt2-fade-up">
          <div class="px-6 py-3.5 bg-gradient-to-r from-teal-600 to-indigo-600 text-white flex items-center justify-between shrink-0">
            <h3 class="font-display text-base font-bold" id="cbt2SoalModalTitle">
              <?= $editingSoal !== null ? 'Edit Butir Soal' : 'Tambah Butir Soal (5 Tipe AKM)' ?>
            </h3>
            <button type="button" onclick="cbt2CloseSoalModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $manageBankId ?>" class="p-4 space-y-4 overflow-y-auto flex-1">
            <input type="hidden" name="cbt2_action" value="save_soal">
            <input type="hidden" name="bank_id" value="<?= $manageBankId ?>">
            <input type="hidden" name="id_soal" id="cbt2SoalIdInput" value="<?= (int)($editingSoal['id_soal'] ?? 0) ?>">
            <input type="hidden" name="tampilkan" id="cbt2SoalTampilInput" value="<?= (int)($editingSoal['tampilkan'] ?? 1) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Soal</label>
                <select name="jenis" id="cbt2SoalJenisSelect" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php $edJ = (int)($editingSoal['jenis'] ?? 1); ?>
                  <option value="1"<?= $edJ === 1 ? ' selected' : '' ?>>1. Pilihan Ganda</option>
                  <option value="2"<?= $edJ === 2 ? ' selected' : '' ?>>2. Pilihan Ganda Kompleks (Multi Jawaban)</option>
                  <option value="3"<?= $edJ === 3 ? ' selected' : '' ?>>3. Menjodohkan</option>
                  <option value="4"<?= $edJ === 4 ? ' selected' : '' ?>>4. Isian Singkat</option>
                  <option value="5"<?= $edJ === 5 ? ' selected' : '' ?>>5. Uraian / Esai</option>
                </select>
              </div>
              <div class="text-[11px] text-slate-500 bg-indigo-50/70 border border-indigo-200/70 rounded-xl px-3 py-2 leading-snug">
                Gunakan tombol <strong class="text-indigo-700">&#931; Rumus</strong> atau bungkus LaTeX dengan
                <code class="font-mono bg-white px-1 rounded">$...$</code> /
                <code class="font-mono bg-white px-1 rounded">$$...$$</code> agar tampil sebagai equation.
              </div>
            </div>

            <!-- Question Text + Equation Button + Live Preview -->
            <div class="space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-slate-700">Pertanyaan / Stimulus Soal</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2SoalTextInput'), 'Pertanyaan / Stimulus Soal', 'cbt2SoalPreview')"
                        class="px-2.5 py-1 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                  <span class="font-serif font-bold">&#931;</span>
                  <span>Sisipkan Rumus Matematika</span>
                </button>
              </div>
              <textarea name="soal" id="cbt2SoalTextInput" rows="3" required
                        placeholder="Tuliskan pertanyaan... Contoh rumus: Tentukan nilai dari $\frac{a+b}{2}$ atau $$\sqrt{x^2+y^2}$$"
                        class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"><?= e((string)($editingSoal['soal'] ?? '')) ?></textarea>
              <div id="cbt2SoalPreviewWrap" class="hidden bg-gradient-to-br from-indigo-50/60 to-sky-50/50 border border-indigo-200/80 rounded-xl px-3.5 py-2.5 space-y-1">
                <div class="text-[10px] font-bold text-indigo-700 uppercase tracking-wide">Pratinjau Equation Pertanyaan</div>
                <div id="cbt2SoalPreview" class="text-sm text-slate-900 leading-relaxed"></div>
              </div>
            </div>

            <!-- Question Stimulus Image Input (Available for ALL 5 types) -->
            <div class="p-3 bg-slate-50/80 border border-slate-200 rounded-xl space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="text-xs font-semibold text-slate-700 inline-flex items-center gap-1.5">
                  <i data-lucide="image-plus" class="w-3.5 h-3.5 text-teal-700"></i>
                  <span>Gambar Soal / Stimulus (Opsional)</span>
                </label>
                <label class="px-2.5 py-1 text-[11px] font-semibold bg-white hover:bg-teal-50 text-teal-700 border border-teal-300 rounded-lg inline-flex items-center gap-1 cursor-pointer transition-colors">
                  <i data-lucide="upload" class="w-3 h-3"></i>
                  <span>Upload Gambar</span>
                  <input type="file" accept="image/*" class="hidden" onchange="cbt2HandleImageUpload(this, 'cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')">
                </label>
              </div>
              <div id="cbt2ImgUploadErr" class="hidden text-[11px] text-rose-600 font-medium"></div>
              <div class="flex items-center gap-2">
                <input type="text" name="file" id="cbt2SoalFileInput" value="<?= e((string)($editingSoal['file'] ?? '')) ?>"
                       oninput="cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')"
                       placeholder="Atau tempel URL gambar soal (https://...)"
                       class="flex-1 px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-teal-500 outline-none">
                <button type="button" id="cbt2SoalFileRemoveBtn" onclick="cbt2ClearImageField('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')"
                        class="hidden px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg cursor-pointer shrink-0">Hapus</button>
              </div>
              <div id="cbt2SoalFilePreviewWrap" class="hidden pt-1">
                <img id="cbt2SoalFilePreview" src="" alt="Pratinjau Gambar Soal" class="max-h-44 rounded-lg border border-slate-200 bg-white object-contain" referrerpolicy="no-referrer">
              </div>
            </div>

            <!-- Opsi A-E + Gambar + Rumus Matematika (Available for ALL 5 categories!) -->
            <div id="cbt2ModalOpsiWrap" class="space-y-2.5 p-3.5 bg-slate-50/70 border border-slate-200 rounded-xl">
              <div class="flex flex-wrap items-center justify-between gap-1">
                <div id="cbt2ModalOpsiLabel" class="text-xs font-semibold text-slate-800">
                  Opsi Pilihan A–E, Gambar &amp; Kunci Jawaban
                </div>
                <span id="cbt2ModalOpsiHint" class="hidden text-[11px] text-slate-500">Tersedia di semua kategori soal</span>
              </div>
              <?php foreach (['A', 'B', 'C', 'D', 'E'] as $optL):
                $low = strtolower($optL);
                $optVal = (string)($editingSoal['opsi_' . $low] ?? '');
                $optImg = (string)($editingSoal['file_' . $low] ?? '');
                $pgAns = strtoupper(trim((string)($editingSoal['jawaban'] ?? 'A')));
                $kompArr = json_decode((string)($editingSoal['jawaban'] ?? '["A"]'), true);
                if (!is_array($kompArr)) {
                    $kompArr = ['A'];
                }
                $kompChecked = in_array($optL, array_map('strtoupper', $kompArr), true);
              ?>
                <div class="p-2.5 bg-white border border-slate-200 rounded-xl space-y-2">
                  <div class="flex items-center gap-2">
                    <input type="radio" name="jawaban_pg" id="cbt2PgRadio<?= $optL ?>" value="<?= $optL ?>" class="cbt2-pg-radio"<?= $pgAns === $optL ? ' checked' : '' ?> title="Set <?= $optL ?> sebagai kunci">
                    <input type="checkbox" name="jawaban_kompleks[]" id="cbt2KompCheck<?= $optL ?>" value="<?= $optL ?>" class="cbt2-komp-check hidden"<?= $kompChecked ? ' checked' : '' ?> title="Centang jika <?= $optL ?> benar">
                    <span class="w-6 text-xs font-mono font-bold text-slate-700 shrink-0"><?= $optL ?>.</span>
                    <input type="text" name="opsi_<?= $low ?>" id="cbt2OpsiInput<?= $optL ?>" value="<?= e($optVal) ?>"
                           oninput="cbt2UpdatePreview('cbt2OpsiInput<?= $optL ?>', 'cbt2OpsiPreview<?= $optL ?>', 'cbt2OpsiPreview<?= $optL ?>Wrap')"
                           placeholder="Teks pilihan <?= $optL ?><?= $optL === 'E' ? ' (opsional)' : '' ?>"
                           class="cbt2-opsi-text flex-1 min-w-0 px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:border-teal-500 outline-none"
                           data-letter="<?= $optL ?>">
                    <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2OpsiInput<?= $optL ?>'), 'Opsi <?= $optL ?>', 'cbt2OpsiPreview<?= $optL ?>')"
                            class="px-2 py-1.5 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0" title="Sisipkan rumus ke Opsi <?= $optL ?>">
                      <span class="font-serif font-bold">&#931;</span>
                      <span class="hidden sm:inline">Rumus</span>
                    </button>
                    <label class="px-2 py-1.5 text-[11px] font-semibold bg-slate-50 hover:bg-teal-50 text-teal-700 border border-slate-300 hover:border-teal-300 rounded-lg inline-flex items-center gap-1 cursor-pointer shrink-0" title="Upload gambar Opsi <?= $optL ?>">
                      <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
                      <span class="hidden sm:inline">Gambar</span>
                      <input type="file" accept="image/*" class="hidden" onchange="cbt2HandleImageUpload(this, 'cbt2OpsiFileInput<?= $optL ?>', 'cbt2OpsiFileWrap<?= $optL ?>', 'cbt2OpsiFilePreview<?= $optL ?>')">
                    </label>
                    <input type="hidden" name="file_<?= $low ?>" id="cbt2OpsiFileInput<?= $optL ?>" value="<?= e($optImg) ?>">
                  </div>

                  <div id="cbt2OpsiPreview<?= $optL ?>Wrap" class="hidden ml-6 px-2.5 py-1.5 bg-indigo-50/60 border border-indigo-200/80 rounded-lg text-xs text-slate-900">
                    <div id="cbt2OpsiPreview<?= $optL ?>"></div>
                  </div>

                  <div id="cbt2OpsiFileWrap<?= $optL ?>" class="hidden ml-6 items-center gap-2.5">
                    <img id="cbt2OpsiFilePreview<?= $optL ?>" src="" alt="Pratinjau Opsi <?= $optL ?>" class="max-h-24 rounded-lg border border-slate-200 bg-slate-50 object-contain" referrerpolicy="no-referrer">
                    <button type="button" onclick="cbt2ClearImageField('cbt2OpsiFileInput<?= $optL ?>', 'cbt2OpsiFileWrap<?= $optL ?>', 'cbt2OpsiFilePreview<?= $optL ?>')"
                            class="px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-rose-200 rounded-lg cursor-pointer">Hapus Gambar</button>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Jenis 3: Menjodohkan -->
            <div id="cbt2ModalJodohWrap" class="hidden p-3.5 bg-amber-50/60 border border-amber-200 rounded-xl space-y-2">
              <div class="text-xs font-semibold text-amber-900">Pasangan Pernyataan (Kiri &#8596; Kanan)</div>
              <div id="cbt2JodohRows" class="space-y-2"></div>
              <button type="button" id="cbt2AddJodohRowBtn" class="text-xs text-amber-800 hover:text-amber-950 font-semibold cursor-pointer">+ Tambah Baris Pasangan</button>
            </div>

            <!-- Jenis 4 & 5: Kunci / Pedoman Jawaban -->
            <div id="cbt2ModalKeyWrap" class="hidden space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <label id="cbt2ModalKeyLabel" class="block text-xs font-semibold text-slate-700">Kunci Jawaban Singkat (Auto-grade)</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2KeyTextInput'), document.getElementById('cbt2ModalKeyLabel').textContent, 'cbt2KeyPreview')"
                        class="px-2 py-1 text-[11px] font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg inline-flex items-center gap-1 cursor-pointer">
                  <span class="font-serif font-bold">&#931;</span>
                  <span>Rumus</span>
                </button>
              </div>
              <input type="text" id="cbt2KeyTextInput" name="jawaban_isian" value="<?= e((string)($editingSoal['jawaban'] ?? '')) ?>"
                     oninput="cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap')"
                     class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
              <div id="cbt2KeyPreviewWrap" class="hidden px-3 py-1.5 bg-indigo-50/60 border border-indigo-200/80 rounded-lg text-xs text-slate-900">
                <div id="cbt2KeyPreview"></div>
              </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
              <button type="button" onclick="cbt2CloseSoalModal()" class="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
              <button type="submit" class="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer">Simpan Soal</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

  <?php else:
    // =====================================================================
    // BANK SOAL UJIAN LIST VIEW
    // =====================================================================
    $totalBanks = count($banks);
    $totalQuestions = count($soalList);
    $activeBanksCount = count(array_filter($banks, static fn(array $b): bool => (int)($b['status'] ?? 0) === 1));
    $banksWithQuestions = count(array_filter(
        $banks,
        static fn(array $b): bool => (int)($soalStatsByBank[(string)($b['id_bank'] ?? '')]['total'] ?? 0) > 0
    ));
    $readinessPct = $totalBanks > 0 ? (int)round(($banksWithQuestions / $totalBanks) * 100) : 0;

    $distinctMapelIds = [];
    $distinctGuruIds = [];
    foreach ($banks as $bk) {
        $distinctMapelIds[(string)($bk['bank_mapel_id'] ?? '')] = true;
        $distinctGuruIds[(string)($bk['bank_guru_id'] ?? '')] = true;
    }
    $akmNonPgTotal = $globalTypeCounts[2] + $globalTypeCounts[3] + $globalTypeCounts[4] + $globalTypeCounts[5];
  ?>
    <!-- Vibrant Animated Hero Banner -->
    <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-teal-600 via-cyan-600 to-indigo-600 cbt2-animated-gradient text-white px-4 py-3.5 shadow-md cbt2-fade-up">
      <span aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 w-56 h-56 rounded-full bg-white/15 blur-2xl cbt2-float-orb"></span>
      <span aria-hidden="true" class="pointer-events-none absolute -bottom-16 left-1/3 w-64 h-64 rounded-full bg-emerald-300/20 blur-2xl cbt2-float-orb-reverse"></span>
      <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent cbt2-shimmer-sweep"></div>

      <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="space-y-1 min-w-0">
          <div class="inline-flex items-center gap-1.5 text-xs font-medium text-teal-100">
            <i data-lucide="sparkles" class="w-3.5 h-3.5 shrink-0"></i>
            <span class="tabular-nums">
              Tahun Pelajaran <?= e((string)($cbt2ActiveTp['tahun'] ?? '-')) ?> (<?= e((string)($cbt2ActiveSmt['nama_smt'] ?? $cbt2ActiveSmt['smt'] ?? '-')) ?>)
            </span>
          </div>
          <h2 class="font-display text-xl sm:text-2xl font-bold tracking-tight">Bank Soal Ujian</h2>
          <p class="text-xs sm:text-sm text-white/85 tabular-nums">
            <?= $totalBanks ?> Bank Soal · <?= $totalQuestions ?> Butir Soal Terhimpun ·
            <?= count($distinctMapelIds) ?> Mata Pelajaran · Kelola 5 Tipe Soal AKM &amp; Impor Dokumen
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
          <div class="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/25 text-right">
            <div class="font-mono text-lg font-bold leading-none tabular-nums" id="cbt2-live-clock-time"><?= date('H:i:s') ?></div>
            <div class="text-[11px] text-white/85 mt-1" id="cbt2-live-clock-date"><?= date('d M Y') ?></div>
          </div>
          <?php if ($cbt2IsStaff): ?>
            <button type="button" id="cbt2OpenCreateBankBtn"
                    class="px-4 py-3 bg-white text-teal-700 hover:bg-teal-50 text-xs font-bold rounded-xl shadow-md inline-flex items-center gap-2 transition-all hover:-translate-y-0.5 whitespace-nowrap shrink-0 cursor-pointer">
              <i data-lucide="plus" class="w-4 h-4"></i>
              <span>Buat Bank Soal</span>
            </button>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Vibrant KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-1">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-sky-100 text-xs font-semibold">
          <span>Total Bank Soal</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="folder-open" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $totalBanks ?></div>
        <div class="text-[11px] text-sky-100 mt-0.5 tabular-nums">
          <?= $activeBanksCount ?> aktif · <?= count($scheduledBankIds) ?> terjadwal ujian
        </div>
      </div>

      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-2">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-violet-100 text-xs font-semibold">
          <span>Total Butir Soal</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="layers" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $totalQuestions ?></div>
        <div class="text-[11px] text-violet-100 mt-0.5 tabular-nums">
          <?= $globalTypeCounts[1] ?> PG · <?= $akmNonPgTotal ?> AKM &amp; Esai
        </div>
      </div>

      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-3">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-emerald-100 text-xs font-semibold">
          <span>Mapel &amp; Penyusun</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="users" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= count($distinctMapelIds) ?></div>
        <div class="text-[11px] text-emerald-100 mt-0.5 tabular-nums">
          <?= count($distinctGuruIds) ?> Guru Penyusun · <?= count($availableLevels) ?> Tingkat
        </div>
      </div>

      <div class="group relative overflow-hidden rounded-xl bg-gradient-to-br from-amber-500 via-orange-500 to-rose-500 text-white p-3 sm:p-3.5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md cbt2-fade-up cbt2-stagger-4">
        <span aria-hidden="true" class="absolute -right-6 -bottom-6 w-20 h-20 rounded-full bg-white/10 transition-transform group-hover:scale-125"></span>
        <div class="flex items-center justify-between text-amber-50 text-xs font-semibold">
          <span>Kesiapan Bank Soal</span>
          <span class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center">
            <i data-lucide="calendar-check" class="w-4 h-4"></i>
          </span>
        </div>
        <div class="font-display text-2xl font-bold mt-1.5 tabular-nums"><?= $readinessPct ?>%</div>
        <div class="text-[11px] text-amber-50 mt-0.5 tabular-nums">
          <?= $banksWithQuestions ?> dari <?= $totalBanks ?> bank berisi butir soal
        </div>
      </div>
    </div>

    <!-- Live 5-Type Composition & Filter Bar -->
    <section class="bg-white border border-slate-200 rounded-xl p-3 sm:p-3.5 shadow-xs space-y-3 cbt2-fade-up cbt2-stagger-2">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
          <h3 class="font-display text-sm font-bold text-slate-900">Sebaran 5 Tipe Soal AKM &amp; Pencarian</h3>
          <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
            Menampilkan <span id="cbt2BankVisibleCount"><?= $totalBanks ?></span> dari <?= $totalBanks ?> bank soal aktif pada semester ini
          </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 tabular-nums">
          <?php foreach ([1, 2, 3, 4, 5] as $jType): ?>
            <span class="inline-flex items-center gap-1.5 font-medium">
              <span class="w-2.5 h-2.5 rounded-full <?= $jenisMeta[$jType]['dot'] ?>"></span>
              <span><?= e($jenisMeta[$jType]['short']) ?>: <strong class="text-slate-900"><?= $globalTypeCounts[$jType] ?></strong></span>
            </span>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="h-3 w-full bg-slate-100 rounded-full overflow-hidden flex">
        <?php if ($totalQuestions === 0): ?>
          <div class="h-full w-full bg-slate-200/70"></div>
        <?php else: ?>
          <?php foreach ([1, 2, 3, 4, 5] as $jType):
            $cnt = $globalTypeCounts[$jType];
            if ($cnt === 0) {
                continue;
            }
            $pct = ($cnt / $totalQuestions) * 100;
          ?>
            <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
                 class="h-full bg-gradient-to-r <?= $jenisMeta[$jType]['bar'] ?> cbt2-bar-grow"
                 title="<?= e($jenisMeta[$jType]['label']) ?>: <?= $cnt ?> soal"></div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 pt-1">
        <div class="relative lg:col-span-5">
          <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input type="text" id="cbt2BankSearchInput" placeholder="Cari kode bank, nama bank, mapel, atau guru..."
                 class="w-full pl-8 pr-8 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none transition-colors">
          <button type="button" id="cbt2BankSearchClear" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
          </button>
        </div>

        <div class="lg:col-span-3">
          <select id="cbt2BankMapelFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
            <option value="all">Semua Mata Pelajaran</option>
            <?php foreach (($cbt2Db['master_mapel'] ?? []) as $mp):
              if ((int)($mp['status'] ?? 1) !== 1) {
                  continue;
              }
            ?>
              <option value="<?= (int)($mp['id_mapel'] ?? 0) ?>"><?= e((string)($mp['nama_mapel'] ?? '-')) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="lg:col-span-2">
          <select id="cbt2BankLevelFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
            <option value="all">Semua Tingkat</option>
            <?php foreach ($availableLevels as $lvl): ?>
              <option value="<?= e($lvl) ?>">Tingkat <?= e($lvl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-1.5">
          <select id="cbt2BankStatusFilter" class="w-full px-3 py-2 text-xs bg-slate-50 focus:bg-white border border-slate-200 focus:border-teal-400 rounded-xl outline-none">
            <option value="all">Semua Status</option>
            <option value="scheduled">Terjadwal Ujian</option>
            <option value="ready">Sudah Ada Soal</option>
          </select>
          <button type="button" id="cbt2BankFilterReset" class="hidden p-2 text-slate-600 hover:text-rose-600 bg-slate-100 hover:bg-rose-50 rounded-xl shrink-0 cursor-pointer" title="Reset Filter">
            <i data-lucide="filter" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>
    </section>

    <!-- Bank Soal Cards Grid -->
    <?php if ($totalBanks === 0): ?>
      <section class="bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2 cbt2-fade-up">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="folder-open" class="w-5 h-5"></i>
        </div>
        <h3 class="font-display text-sm font-bold text-slate-900">Belum ada Bank Soal Ujian</h3>
        <p class="text-xs text-slate-500">Klik Buat Bank Soal untuk membuat bank soal baru pada tahun pelajaran aktif.</p>
      </section>
    <?php else: ?>
      <div id="cbt2BankCardsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <?php foreach ($banks as $bIdx => $b):
          $bid = (int)($b['id_bank'] ?? 0);
          $mp = $cbt2MapelMap[(string)($b['bank_mapel_id'] ?? '')] ?? [];
          $gr = $cbt2GuruMap[(string)($b['bank_guru_id'] ?? '')] ?? [];
          $stats = $soalStatsByBank[(string)$bid] ?? ['total' => 0, 'counts' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]];
          $kelasIds = cbt2ExtractBankKelasIds($b);
          $targetLabel = count($kelasIds) > 0
              ? cbt2FormatKelasNames($kelasIds, $cbt2KelasMap)
              : ('Tingkat ' . (string)($b['bank_level'] ?? '-'));
          $isScheduled = isset($scheduledBankIds[(string)$bid]);
          $stripGrad = $bankStripGradients[$bIdx % count($bankStripGradients)];
          $iconGrad = $bankIconGradients[$bIdx % count($bankIconGradients)];
          $staggerClass = $bIdx === 0 ? 'cbt2-stagger-1' : ($bIdx === 1 ? 'cbt2-stagger-2' : ($bIdx === 2 ? 'cbt2-stagger-3' : 'cbt2-stagger-4'));
          $searchHay = strtolower(trim(
              (string)($b['bank_kode'] ?? '') . ' '
              . (string)($b['bank_nama'] ?? '') . ' '
              . (string)($mp['nama_mapel'] ?? '') . ' '
              . (string)($gr['nama_guru'] ?? '')
          ));
          $bBobots = [
              1 => (int)($b['bobot_pg'] ?? 0),
              2 => (int)($b['bobot_kompleks'] ?? 0),
              3 => (int)($b['bobot_jodohkan'] ?? 0),
              4 => (int)($b['bobot_isian'] ?? 0),
              5 => (int)($b['bobot_esai'] ?? 0),
          ];
          $bankPayloadJson = htmlspecialchars((string)json_encode([
              'id_bank' => $bid,
              'bank_kode' => (string)($b['bank_kode'] ?? ''),
              'bank_nama' => (string)($b['bank_nama'] ?? ''),
              'bank_mapel_id' => (int)($b['bank_mapel_id'] ?? 0),
              'bank_guru_id' => (int)($b['bank_guru_id'] ?? 0),
              'bank_level' => (string)($b['bank_level'] ?? '7'),
              'bank_kelas' => array_map('intval', $kelasIds),
              'opsi' => (int)($b['opsi'] ?? 4),
              'kkm' => (int)($b['kkm'] ?? 75),
              'status' => (int)($b['status'] ?? 1),
              'bobot_pg' => $bBobots[1],
              'bobot_kompleks' => $bBobots[2],
              'bobot_jodohkan' => $bBobots[3],
              'bobot_isian' => $bBobots[4],
              'bobot_esai' => $bBobots[5],
          ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
        ?>
          <article class="cbt2-bank-card group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt2-fade-up <?= $staggerClass ?>"
                   data-search="<?= e($searchHay) ?>"
                   data-mapel="<?= (int)($b['bank_mapel_id'] ?? 0) ?>"
                   data-level="<?= e((string)($b['bank_level'] ?? '')) ?>"
                   data-scheduled="<?= $isScheduled ? '1' : '0' ?>"
                   data-has-soal="<?= $stats['total'] > 0 ? '1' : '0' ?>">
            <div>
              <div class="h-1 w-full bg-gradient-to-r <?= $stripGrad ?>"></div>
              <div class="p-3 sm:p-3.5 space-y-2.5">
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-start gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-br <?= $iconGrad ?> text-white flex items-center justify-center shrink-0 shadow-sm transition-transform duration-200 group-hover:scale-105">
                      <i data-lucide="book-open" class="w-5 h-5"></i>
                    </span>
                    <div class="min-w-0">
                      <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                        <span class="font-mono font-bold text-slate-800"><?= e((string)($b['bank_kode'] ?? '-')) ?></span>
                        <span>·</span>
                        <span class="font-medium text-teal-700"><?= e((string)($mp['nama_mapel'] ?? 'Mapel')) ?></span>
                        <span>·</span>
                        <span>Tingkat <?= e((string)($b['bank_level'] ?? '-')) ?></span>
                      </div>
                      <h3 class="font-display text-base font-bold text-slate-900 mt-0.5 truncate"><?= e((string)($b['bank_nama'] ?? '-')) ?></h3>
                      <p class="text-xs text-slate-500 mt-0.5 truncate">
                        Guru: <?= e((string)($gr['nama_guru'] ?? '-')) ?> · KKM <?= (int)($b['kkm'] ?? 75) ?> · <?= (int)($b['opsi'] ?? 4) ?> Opsi PG
                      </p>
                      <p class="text-[11px] text-teal-700 font-medium mt-0.5 truncate">
                        Target: <?= e($targetLabel) ?>
                      </p>
                    </div>
                  </div>

                  <div class="text-right shrink-0">
                    <div class="font-display text-2xl font-bold text-slate-900 leading-none tabular-nums"><?= $stats['total'] ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">Butir Soal</div>
                  </div>
                </div>

                <!-- Live Question Composition Meter -->
                <div class="space-y-2">
                  <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden flex">
                    <?php if ($stats['total'] === 0): ?>
                      <div class="h-full w-full bg-slate-200/70"></div>
                    <?php else: ?>
                      <?php foreach ([1, 2, 3, 4, 5] as $jType):
                        $c = $stats['counts'][$jType];
                        if ($c === 0) {
                            continue;
                        }
                        $pct = ($c / $stats['total']) * 100;
                      ?>
                        <div style="width: <?= number_format($pct, 2, '.', '') ?>%"
                             class="h-full bg-gradient-to-r <?= $jenisMeta[$jType]['bar'] ?> cbt2-bar-grow"></div>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </div>

                  <div class="grid grid-cols-5 gap-1.5 text-center">
                    <?php foreach ([1, 2, 3, 4, 5] as $jType):
                      $cnt = $stats['counts'][$jType];
                      $jm = $jenisMeta[$jType];
                    ?>
                      <div class="py-1.5 px-1 rounded-lg bg-slate-50/90 border border-slate-100">
                        <div class="text-[10px] font-medium text-slate-500"><?= e($jm['short']) ?></div>
                        <div class="font-mono text-xs font-bold tabular-nums mt-0.5 <?= $cnt > 0 ? $jm['text'] : 'text-slate-400' ?>"><?= $cnt ?></div>
                        <div class="text-[10px] font-mono text-slate-500 tabular-nums mt-0.5"><?= $bBobots[$jType] ?>%</div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Action Footer -->
            <div class="px-3.5 sm:px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
              <div class="text-[11px] font-medium tabular-nums">
                <?php if ($isScheduled): ?>
                  <span class="text-emerald-700 font-semibold">&#9679; Terjadwal di Ujian</span>
                <?php elseif ($stats['total'] > 0): ?>
                  <span class="text-sky-700 font-semibold">&#9679; Siap Dijadwalkan</span>
                <?php else: ?>
                  <span class="text-amber-700 font-semibold">&#9679; Belum Ada Butir Soal</span>
                <?php endif; ?>
              </div>

              <?php if ($cbt2IsStaff): ?>
                <div class="flex items-center gap-1.5 whitespace-nowrap shrink-0">
                  <button type="button" onclick="cbt2OpenDocImport(this)" data-bank="<?= $bankPayloadJson ?>"
                          class="px-2.5 py-1.5 bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 text-xs font-semibold rounded-lg inline-flex items-center gap-1 transition-colors cursor-pointer">
                    <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                    <span>Impor</span>
                  </button>
                  <a href="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $bid ?>"
                     class="px-3 py-1.5 bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white text-xs font-semibold rounded-lg shadow-xs transition-all">
                    Kelola Soal
                  </a>
                  <button type="button" onclick="cbt2OpenBankEdit(this)" data-bank="<?= $bankPayloadJson ?>"
                          class="p-1.5 text-slate-600 hover:text-teal-700 hover:bg-white rounded-lg transition-colors cursor-pointer" title="Edit Bank Soal">
                    <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                  </button>
                  <button type="button" onclick="cbt2ShowDeleteConfirm(this)"
                          class="cbt2-del-trigger p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer" title="Hapus Bank Soal">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                  </button>
                  <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal" class="cbt2-del-confirm hidden items-center gap-1">
                    <input type="hidden" name="cbt2_action" value="delete_bank">
                    <input type="hidden" name="id_bank" value="<?= $bid ?>">
                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold cursor-pointer">Hapus</button>
                    <button type="button" onclick="cbt2CancelDeleteConfirm(this)" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-semibold cursor-pointer">Batal</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <section id="cbt2BankNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-4 text-center space-y-2">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-cyan-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="folder-open" class="w-5 h-5"></i>
        </div>
        <h3 class="font-display text-sm font-bold text-slate-900">Tidak ada Bank Soal yang sesuai filter</h3>
        <p class="text-xs text-slate-500">Silakan ubah pencarian atau reset filter untuk melihat semua bank soal.</p>
      </section>
    <?php endif; ?>

    <?php if ($cbt2IsStaff):
      $editingKelasIds = $editingBank !== null ? cbt2ExtractBankKelasIds($editingBank) : [];
      $edPg = (int)($editingBank['bobot_pg'] ?? 50);
      $edKomp = (int)($editingBank['bobot_kompleks'] ?? 15);
      $edJodoh = (int)($editingBank['bobot_jodohkan'] ?? 15);
      $edIsian = (int)($editingBank['bobot_isian'] ?? 10);
      $edEsai = (int)($editingBank['bobot_esai'] ?? 10);
      $edTotal = $edPg + $edKomp + $edJodoh + $edIsian + $edEsai;
    ?>
      <!-- Modal Create / Edit Bank Soal -->
      <div id="cbt2BankModal" class="<?= $editingBank !== null ? 'flex' : 'hidden' ?> fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-xl cbt2-fade-up">
          <div class="px-5 py-3.5 bg-gradient-to-r from-teal-600 to-cyan-600 text-white flex items-center justify-between shrink-0">
            <h3 class="font-display text-base font-bold" id="cbt2BankModalTitle">
              <?= $editingBank !== null ? 'Edit Bank Soal' : 'Buat Bank Soal Baru' ?>
            </h3>
            <button type="button" onclick="cbt2CloseBankModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal" class="p-3.5 space-y-3 overflow-y-auto">
            <input type="hidden" name="cbt2_action" value="save_bank">
            <input type="hidden" name="id_bank" id="cbt2BankIdInput" value="<?= (int)($editingBank['id_bank'] ?? 0) ?>">
            <input type="hidden" name="status" id="cbt2BankStatusInput" value="<?= (int)($editingBank['status'] ?? 1) ?>">
            <input type="hidden" name="kkm" id="cbt2BankKkmInput" value="<?= (int)($editingBank['kkm'] ?? 75) ?>">

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bank Soal</label>
                <input type="text" name="bank_kode" id="cbt2BankKodeInput" required value="<?= e((string)($editingBank['bank_kode'] ?? '')) ?>" placeholder="MTK-7-PAS"
                       class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
                <select name="bank_mapel_id" id="cbt2BankMapelInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php foreach (($cbt2Db['master_mapel'] ?? []) as $mp):
                    if ((int)($mp['status'] ?? 1) !== 1) {
                        continue;
                    }
                    $mid = (int)($mp['id_mapel'] ?? 0);
                  ?>
                    <option value="<?= $mid ?>"<?= (int)($editingBank['bank_mapel_id'] ?? 0) === $mid ? ' selected' : '' ?>><?= e((string)($mp['nama_mapel'] ?? '-')) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bank Soal</label>
              <input type="text" name="bank_nama" id="cbt2BankNamaInput" required value="<?= e((string)($editingBank['bank_nama'] ?? '')) ?>" placeholder="Penilaian Akhir Semester..."
                     class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div class="col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Guru Pembuat (Data Wali Kelas)</label>
                <select name="bank_guru_id" id="cbt2BankGuruInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php if (count($waliKelasGurus) === 0): ?>
                    <option value="0">-- Belum ada data Wali Kelas di aplikasi utama --</option>
                  <?php else: ?>
                    <?php foreach ($waliKelasGurus as $wkg):
                      $gid = (int)$wkg['id_guru'];
                    ?>
                      <option value="<?= $gid ?>"<?= (int)($editingBank['bank_guru_id'] ?? 0) === $gid ? ' selected' : '' ?>><?= e((string)$wkg['label']) ?></option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Level Kelas</label>
                <select name="bank_level" id="cbt2BankLevelInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php foreach ($availableLevels as $lvl): ?>
                    <option value="<?= e($lvl) ?>"<?= (string)($editingBank['bank_level'] ?? '') === $lvl ? ' selected' : '' ?>>Tingkat <?= e($lvl) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Opsi PG</label>
                <select name="opsi" id="cbt2BankOpsiInput" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php $curOpsi = (int)($editingBank['opsi'] ?? 4); ?>
                  <option value="3"<?= $curOpsi === 3 ? ' selected' : '' ?>>3 Opsi (A-C)</option>
                  <option value="4"<?= $curOpsi === 4 ? ' selected' : '' ?>>4 Opsi (A-D)</option>
                  <option value="5"<?= $curOpsi === 5 ? ' selected' : '' ?>>5 Opsi (A-E)</option>
                </select>
              </div>
            </div>

            <?php if (count($cbt2Db['master_kelas'] ?? []) > 0): ?>
              <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <label class="block text-xs font-semibold text-slate-700">
                    Target Kelas Peserta (<span id="cbt2SelectedKelasCount"><?= count($editingKelasIds) ?></span> dipilih)
                  </label>
                  <div class="flex items-center gap-2 text-[11px]">
                    <button type="button" id="cbt2SelectLevelKelasBtn" class="text-teal-700 hover:underline font-semibold cursor-pointer">
                      Semua Tingkat <span id="cbt2SelectLevelLabel"><?= e((string)($editingBank['bank_level'] ?? ($availableLevels[0] ?? '7'))) ?></span>
                    </button>
                    <span class="text-slate-300">·</span>
                    <button type="button" id="cbt2SelectAllKelasBtn" class="text-slate-600 hover:underline font-medium cursor-pointer">
                      Semua Kelas
                    </button>
                  </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-32 overflow-y-auto p-2.5 bg-slate-50 border border-slate-200 rounded-xl" id="cbt2BankKelasChecks">
                  <?php foreach (($cbt2Db['master_kelas'] ?? []) as $mk):
                    $kidStr = (string)($mk['id_kelas'] ?? '');
                    $kLvl = cbt2ParseLevelKey((string)($mk['level_id'] ?? ($mk['nama_kelas'] ?? '')));
                    $checked = in_array($kidStr, $editingKelasIds, true);
                  ?>
                    <label class="cbt2-kelas-pill flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer transition-colors <?= $checked ? 'bg-teal-50 border-teal-300 text-teal-900 font-semibold' : 'bg-white border-slate-200 text-slate-600 hover:border-slate-300' ?>">
                      <input type="checkbox" name="bank_kelas[]" value="<?= e($kidStr) ?>" data-level="<?= e($kLvl) ?>" class="cbt2-bank-kelas-cb"<?= $checked ? ' checked' : '' ?>>
                      <span class="truncate"><?= e((string)($mk['nama_kelas'] ?? '-')) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <!-- Bobot Nilai per Kategori Soal -->
            <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-50/90 to-white p-3 space-y-2.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <div class="text-xs font-bold text-slate-800">Bobot Nilai per Kategori Soal (%)</div>
                  <p class="text-[11px] text-slate-500">Atur persentase bobot nilai untuk setiap tipe soal (ideal total 100%).</p>
                </div>
                <span id="cbt2BobotTotalBadge" class="font-mono text-xs font-bold tabular-nums <?= $edTotal === 100 ? 'text-emerald-700' : 'text-amber-700' ?>">
                  Total: <?= $edTotal ?>%
                </span>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                <?php
                  $bobotFields = [
                      ['name' => 'bobot_pg', 'label' => 'PG', 'text' => 'text-sky-700', 'focus' => 'focus:border-sky-500', 'val' => $edPg],
                      ['name' => 'bobot_kompleks', 'label' => 'PG Kompleks', 'text' => 'text-violet-700', 'focus' => 'focus:border-violet-500', 'val' => $edKomp],
                      ['name' => 'bobot_jodohkan', 'label' => 'Menjodohkan', 'text' => 'text-amber-700', 'focus' => 'focus:border-amber-500', 'val' => $edJodoh],
                      ['name' => 'bobot_isian', 'label' => 'Isian Singkat', 'text' => 'text-emerald-700', 'focus' => 'focus:border-emerald-500', 'val' => $edIsian],
                      ['name' => 'bobot_esai', 'label' => 'Uraian / Esai', 'text' => 'text-rose-700', 'focus' => 'focus:border-rose-500', 'val' => $edEsai],
                  ];
                  foreach ($bobotFields as $bf):
                ?>
                  <div class="space-y-1">
                    <label class="block text-[11px] font-semibold truncate <?= $bf['text'] ?>"><?= e($bf['label']) ?></label>
                    <div class="relative">
                      <input type="number" name="<?= e($bf['name']) ?>" id="cbt2_<?= e($bf['name']) ?>" min="0" max="100" step="1" value="<?= $bf['val'] ?>"
                             class="cbt2-bobot-input w-full pl-2.5 pr-6 py-1.5 text-xs font-mono font-bold tabular-nums bg-white border border-slate-300 rounded-lg outline-none <?= $bf['focus'] ?>">
                      <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[10px] font-semibold text-slate-400 pointer-events-none">%</span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div id="cbt2BobotWarn" class="<?= $edTotal === 100 ? 'hidden' : 'flex' ?> items-center justify-between gap-2 text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">
                <span>Total bobot saat ini <span id="cbt2BobotWarnNum"><?= $edTotal ?></span>%. Disarankan total = 100%.</span>
                <button type="button" id="cbt2BobotEqualizeBtn" class="font-semibold underline hover:text-amber-900 whitespace-nowrap cursor-pointer">Bagi Rata 20%</button>
              </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
              <button type="button" onclick="cbt2CloseBankModal()" class="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
              <button type="submit" class="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer">Simpan Bank Soal</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php if ($cbt2IsStaff): ?>
  <!-- Modal Impor Soal dari Dokumen (Mirror BankSoalDocImportModal) -->
  <div id="cbt2DocImportModal" class="hidden fixed inset-0 bg-slate-900/50 z-50 items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-xl border border-slate-200 max-w-3xl w-full p-4 space-y-4 my-6 max-h-[92vh] flex flex-col">
      <div class="flex items-start justify-between gap-4 shrink-0">
        <div>
          <h3 class="font-display text-base font-bold text-slate-900">Impor Soal dari Dokumen</h3>
          <p class="text-xs text-slate-500 mt-0.5">
            Target Bank: <span id="cbt2DocTargetLabel" class="font-semibold text-slate-700">-</span>
          </p>
        </div>
        <button type="button" onclick="cbt2CloseDocImport()" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer" aria-label="Tutup modal impor">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <!-- Format & Template info -->
      <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-lg flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div class="text-xs text-slate-600 space-y-0.5">
          <div class="font-semibold text-slate-800">Format Dokumen Didukung:</div>
          <div>
            Template Word <span class="font-mono text-[11px]">Format AKM (.docx)</span>, dokumen teks bernomor (<span class="font-mono text-[11px]">1. Soal / A. Opsi / Kunci: A</span>), <span class="font-mono text-[11px]">.rtf</span>, atau <span class="font-mono text-[11px]">.txt</span>.
          </div>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" onclick="cbt2DownloadFormatAkm()"
                  class="px-2.5 py-1.5 text-[11px] font-medium bg-white border border-slate-300 rounded-md hover:bg-slate-100 text-slate-700 inline-flex items-center gap-1 cursor-pointer">
            <i data-lucide="download" class="w-3 h-3"></i> Format AKM (.docx)
          </button>
        </div>
      </div>

      <!-- Upload Dropzone -->
      <label id="cbt2DocDropzone"
             class="border-2 border-dashed border-slate-300 hover:border-teal-500 hover:bg-slate-50/70 rounded-xl p-3.5 text-center transition-colors cursor-pointer shrink-0">
        <input type="file" id="cbt2DocFileInput" accept=".docx,.doc,.rtf,.html,.htm,.txt,.md" class="hidden">
        <div id="cbt2DocDropIdle" class="flex flex-col items-center gap-1.5">
          <i data-lucide="upload" class="w-6 h-6 text-teal-700"></i>
          <div id="cbt2DocFileLabel" class="text-xs font-semibold text-slate-800">
            Pilih atau seret file dokumen (.docx, .rtf, .txt, .html) ke sini
          </div>
          <div class="text-[11px] text-slate-500">
            Mendukung teks berformat, gambar soal, pilihan ganda, kompleks, menjodohkan, isian, dan uraian
          </div>
        </div>
        <div id="cbt2DocDropLoading" class="hidden flex-col items-center gap-1.5">
          <i data-lucide="loader-2" class="w-6 h-6 text-teal-700 animate-spin"></i>
          <span id="cbt2DocLoadingText" class="text-xs font-medium text-slate-700">Membaca dokumen...</span>
        </div>
      </label>

      <div id="cbt2DocErrorBox" class="hidden px-3.5 py-2.5 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg items-start gap-2 shrink-0">
        <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5"></i>
        <span id="cbt2DocErrorText"></span>
      </div>

      <!-- Preview Area -->
      <div id="cbt2DocPreviewWrap" class="hidden flex-1 min-h-0 flex-col space-y-3 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 bg-teal-50/70 border border-teal-200 rounded-lg px-3.5 py-2.5 shrink-0">
          <div class="flex flex-wrap items-center gap-2 text-xs text-teal-900">
            <i data-lucide="file-text" class="w-4 h-4 text-teal-700"></i>
            <span id="cbt2DocFormatTag" class="font-semibold">Dokumen</span>
            <span>·</span>
            <span id="cbt2DocSelCount" class="font-mono font-bold tabular-nums">0/0</span>
            <span>soal dipilih</span>
            <span id="cbt2DocTypeSummary" class="text-[11px] text-teal-700">(PG:0, Komp:0, Jodoh:0, Isian:0, Esai:0)</span>
          </div>
          <button type="button" id="cbt2DocToggleAllBtn" class="text-xs font-semibold text-teal-800 hover:underline cursor-pointer">
            Batal Pilih Semua
          </button>
        </div>

        <div id="cbt2DocWarningsBox" class="hidden px-3.5 py-2 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] rounded-lg space-y-0.5 shrink-0 max-h-20 overflow-y-auto"></div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700 shrink-0">
          <label class="flex items-center gap-1.5 cursor-pointer">
            <input type="radio" name="doc_import_mode_ui" value="append" checked>
            <span>Tambahkan ke soal yang sudah ada</span>
          </label>
          <label class="flex items-center gap-1.5 cursor-pointer">
            <input type="radio" name="doc_import_mode_ui" value="replace">
            <span class="text-red-700 font-medium">Ganti semua soal di bank ini</span>
          </label>
        </div>

        <div id="cbt2DocPreviewList" class="flex-1 min-h-0 overflow-y-auto space-y-2.5 pr-1"></div>
      </div>

      <form id="cbt2DocSubmitForm" method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal" class="flex justify-end gap-2 pt-3 border-t border-slate-200 shrink-0">
        <input type="hidden" name="cbt2_action" value="import_doc">
        <input type="hidden" name="bank_id" id="cbt2DocBankIdInput" value="0">
        <input type="hidden" name="import_mode" id="cbt2DocModeInput" value="append">
        <input type="hidden" name="items_json" id="cbt2DocItemsJsonInput" value="[]">
        <button type="button" onclick="cbt2CloseDocImport()" class="px-4 py-2 text-xs border border-slate-200 rounded-lg hover:bg-slate-50 cursor-pointer">Batal</button>
        <button type="submit" id="cbt2DocSubmitBtn" disabled
                class="px-4 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 disabled:opacity-50 text-white rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
          <i data-lucide="upload" class="w-3.5 h-3.5"></i>
          <span id="cbt2DocSubmitLabel">Impor 0 Soal</span>
        </button>
      </form>
    </div>
  </div>

  <!-- Modal Editor Rumus Matematika (Mirror MathEquationModal) -->
  <div id="cbt2MathModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-[2px] items-center justify-center p-4 z-[60]">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-indigo-100">
      <div class="px-5 py-4 border-b border-slate-100 bg-gradient-to-r from-indigo-600 to-sky-600 text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center shrink-0 font-serif font-bold text-base">&#931;</div>
          <div class="min-w-0">
            <h3 class="font-bold text-sm font-display truncate">Editor Rumus Matematika (Equation)</h3>
            <p class="text-[11px] text-sky-100 truncate">
              Sisipkan ke: <strong id="cbt2MathTargetLabel" class="text-white">Pertanyaan</strong>
            </p>
          </div>
        </div>
        <button type="button" onclick="cbt2CloseMathModal()" class="p-1.5 text-white/80 hover:text-white hover:bg-white/15 rounded-lg transition-colors cursor-pointer shrink-0" aria-label="Tutup editor rumus">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>

      <div class="p-5 space-y-4 overflow-y-auto flex-1">
        <!-- Category tabs -->
        <div id="cbt2MathCatTabs" class="flex flex-wrap gap-1.5 bg-slate-100/90 p-1 rounded-xl"></div>

        <!-- Clickable KaTeX Equation Palette -->
        <div id="cbt2MathPalette" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-2"></div>

        <!-- Formula input -->
        <div class="space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs font-semibold text-slate-700">Kode Rumus (LaTeX)</label>
            <div class="flex items-center gap-1.5 text-[11px]">
              <button type="button" id="cbt2MathModeInlineBtn"
                      class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer bg-indigo-50 border-indigo-300 text-indigo-800">
                Sebaris ($...$)
              </button>
              <button type="button" id="cbt2MathModeDisplayBtn"
                      class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer bg-white border-slate-200 text-slate-600 hover:bg-slate-50">
                Baris Baru ($$...$$)
              </button>
            </div>
          </div>
          <textarea id="cbt2MathLatexInput" rows="3"
                    placeholder="Contoh: \frac{-b \pm \sqrt{b^2 - 4ac}}{2a}"
                    class="w-full font-mono text-sm bg-slate-50 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 rounded-xl px-3.5 py-2.5 text-slate-900 outline-none">\frac{a}{b}</textarea>
        </div>

        <!-- Live equation preview -->
        <div class="bg-gradient-to-br from-indigo-50/60 via-white to-sky-50/60 border border-indigo-200/80 rounded-xl p-4 space-y-1.5">
          <div class="text-[11px] font-semibold text-indigo-700">Pratinjau Tampilan Equation</div>
          <div id="cbt2MathLivePreview" class="min-h-[52px] flex items-center justify-center text-lg md:text-xl text-slate-900 overflow-x-auto py-1"></div>
        </div>
      </div>

      <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
        <button type="button" id="cbt2MathClearBtn" class="text-xs font-medium text-slate-500 hover:text-rose-600 px-3 py-2 rounded-lg hover:bg-rose-50 transition-colors cursor-pointer">
          Kosongkan
        </button>
        <div class="flex items-center gap-2">
          <button type="button" onclick="cbt2CloseMathModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200/70 rounded-xl transition-colors cursor-pointer">Batal</button>
          <button type="button" id="cbt2MathInsertBtn" onclick="cbt2InsertMathFromModal()"
                  class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl transition-colors cursor-pointer disabled:opacity-50">
            <i data-lucide="check" class="w-3.5 h-3.5"></i> Sisipkan Rumus
          </button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script>
  (function () {
    // ---------------------------------------------------------
    // 1. Live Clock
    // ---------------------------------------------------------
    function tickClock() {
      var timeEl = document.getElementById('cbt2-live-clock-time');
      var dateEl = document.getElementById('cbt2-live-clock-date');
      if (!timeEl && !dateEl) return;
      var now = new Date();
      try {
        if (timeEl) {
          timeEl.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }
        if (dateEl) {
          dateEl.textContent = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        }
      } catch (e) {}
    }
    tickClock();
    setInterval(tickClock, 1000);

    // ---------------------------------------------------------
    // 2. Shared Delete Confirm helpers
    // ---------------------------------------------------------
    window.cbt2ShowDeleteConfirm = function (btn) {
      var parent = btn.parentElement;
      if (!parent) return;
      btn.classList.add('hidden');
      var form = parent.querySelector('.cbt2-del-confirm');
      if (form) {
        form.classList.remove('hidden');
        form.classList.add('inline-flex');
      }
    };
    window.cbt2CancelDeleteConfirm = function (btn) {
      var form = btn.closest('.cbt2-del-confirm');
      if (!form) return;
      form.classList.add('hidden');
      form.classList.remove('inline-flex');
      var trigger = form.parentElement ? form.parentElement.querySelector('.cbt2-del-trigger') : null;
      if (trigger) trigger.classList.remove('hidden');
    };

    // ---------------------------------------------------------
    // 3. KaTeX Rich Math Renderer (with currency $50 guard)
    // ---------------------------------------------------------
    var MATH_TOKEN_SRC = '(\\$\\$[\\s\\S]+?\\$\\$|\\\\\\[[\\s\\S]+?\\\\\\]|\\\\\\([\\s\\S]+?\\\\\\)|\\$(?!\\s)(?:\\\\.|[^$\\\\\\n])+(?<!\\s)\\$)';
    function makeMathRe() {
      return new RegExp(MATH_TOKEN_SRC, 'g');
    }
    window.cbt2HasMathFormula = function (txt) {
      if (!txt) return false;
      var re = makeMathRe();
      var m;
      while ((m = re.exec(txt)) !== null) {
        var raw = m[0];
        if (raw.charAt(0) === '$' && raw.slice(0, 2) !== '$$') {
          var inner = raw.slice(1, -1).trim();
          if (/^\d+([.,]\d+)?$/.test(inner) && txt.slice(m.index + raw.length, m.index + raw.length + 1) === ' ') {
            continue;
          }
        }
        return true;
      }
      return false;
    };

    function renderMathTextToFragment(text) {
      var frag = document.createDocumentFragment();
      if (!text) return frag;
      var re = makeMathRe();
      var lastIdx = 0;
      var match;
      while ((match = re.exec(text)) !== null) {
        var idx = match.index;
        var raw = match[0];
        if (raw.charAt(0) === '$' && raw.slice(0, 2) !== '$$') {
          var inner = raw.slice(1, -1).trim();
          if (/^\d+([.,]\d+)?$/.test(inner) && text.slice(idx + raw.length, idx + raw.length + 1) === ' ') {
            continue;
          }
        }
        if (idx > lastIdx) {
          frag.appendChild(document.createTextNode(text.slice(lastIdx, idx)));
        }
        var isDisplay = false;
        var tex = raw;
        if (raw.slice(0, 2) === '$$' && raw.slice(-2) === '$$') {
          isDisplay = true;
          tex = raw.slice(2, -2).trim();
        } else if (raw.slice(0, 2) === '\\[' && raw.slice(-2) === '\\]') {
          isDisplay = true;
          tex = raw.slice(2, -2).trim();
        } else if (raw.slice(0, 2) === '\\(' && raw.slice(-2) === '\\)') {
          tex = raw.slice(2, -2).trim();
        } else if (raw.charAt(0) === '$' && raw.slice(-1) === '$') {
          tex = raw.slice(1, -1).trim();
        }
        var holder = document.createElement(isDisplay ? 'div' : 'span');
        holder.className = isDisplay ? 'my-2 overflow-x-auto text-center py-1' : 'inline-block align-middle';
        if (window.katex && typeof window.katex.renderToString === 'function') {
          try {
            holder.innerHTML = window.katex.renderToString(tex, {
              displayMode: isDisplay,
              throwOnError: false,
              strict: false,
              trust: false,
              output: 'html'
            });
          } catch (e) {
            holder.textContent = raw;
          }
        } else {
          holder.textContent = raw;
        }
        frag.appendChild(holder);
        lastIdx = idx + raw.length;
      }
      if (lastIdx < text.length) {
        frag.appendChild(document.createTextNode(text.slice(lastIdx)));
      }
      return frag;
    }

    function renderMathInEl(el) {
      if (!el) return;
      var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
      var nodes = [];
      var n;
      while ((n = walker.nextNode())) {
        if (!n.nodeValue || !window.cbt2HasMathFormula(n.nodeValue)) continue;
        var p = n.parentElement;
        if (p && (p.closest('.katex') || p.tagName === 'SCRIPT' || p.tagName === 'STYLE' || p.tagName === 'TEXTAREA' || p.tagName === 'CODE')) continue;
        nodes.push(n);
      }
      nodes.forEach(function (tn) {
        var frag = renderMathTextToFragment(tn.nodeValue || '');
        if (tn.parentNode) tn.parentNode.replaceChild(frag, tn);
      });
    }

    window.cbt2RenderMathAll = function (root) {
      var scope = root || document;
      scope.querySelectorAll('.cbt2-math-render').forEach(renderMathInEl);
    };
    window.cbt2RenderMathAll(document);
    window.addEventListener('load', function () { window.cbt2RenderMathAll(document); });

    window.cbt2UpdatePreview = function (inputId, previewId, wrapId) {
      var inp = typeof inputId === 'string' ? document.getElementById(inputId) : inputId;
      var prev = typeof previewId === 'string' ? document.getElementById(previewId) : previewId;
      var wrap = typeof wrapId === 'string' ? document.getElementById(wrapId) : wrapId;
      if (!inp || !prev || !wrap) return;
      var val = inp.value || '';
      var hasMath = window.cbt2HasMathFormula(val);
      wrap.classList.toggle('hidden', !hasMath);
      if (hasMath) {
        prev.innerHTML = '';
        prev.appendChild(renderMathTextToFragment(val));
      }
    };

    var soalTextEl = document.getElementById('cbt2SoalTextInput');
    if (soalTextEl) {
      soalTextEl.addEventListener('input', function () {
        window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      });
    }

    // ---------------------------------------------------------
    // 4. Math Equation Modal (4 Categories Mirror MathText.tsx)
    // ---------------------------------------------------------
    var FORMULA_CATEGORIES = [
      {
        id: 'dasar',
        title: 'Dasar & Pecahan',
        items: [
          { label: 'Pecahan', preview: '\\frac{a}{b}', insert: '\\frac{a}{b}' },
          { label: 'Pecahan campuran', preview: 'a\\frac{b}{c}', insert: 'a\\frac{b}{c}' },
          { label: 'Pangkat', preview: 'x^{n}', insert: 'x^{2}' },
          { label: 'Indeks bawah', preview: 'x_{n}', insert: 'x_{1}' },
          { label: 'Akar kuadrat', preview: '\\sqrt{x}', insert: '\\sqrt{x}' },
          { label: 'Akar pangkat n', preview: '\\sqrt[n]{x}', insert: '\\sqrt[3]{x}' },
          { label: 'Nilai mutlak', preview: '|x|', insert: '|x|' },
          { label: 'Kuadrat binomial', preview: '(a+b)^{2}', insert: '(a+b)^{2}' },
          { label: 'Pecahan bertingkat', preview: '\\frac{a+b}{c-d}', insert: '\\frac{a+b}{c-d}' },
          { label: 'Derajat', preview: '90^{\\circ}', insert: '^{\\circ}' }
        ]
      },
      {
        id: 'operasi',
        title: 'Operasi & Relasi',
        items: [
          { label: 'Kali', preview: '\\times', insert: ' \\times ' },
          { label: 'Bagi', preview: '\\div', insert: ' \\div ' },
          { label: 'Plus minus', preview: '\\pm', insert: ' \\pm ' },
          { label: 'Titik kali', preview: '\\cdot', insert: ' \\cdot ' },
          { label: 'Tidak sama', preview: '\\neq', insert: ' \\neq ' },
          { label: 'Kurang sama', preview: '\\le', insert: ' \\le ' },
          { label: 'Lebih sama', preview: '\\ge', insert: ' \\ge ' },
          { label: 'Kira-kira', preview: '\\approx', insert: ' \\approx ' },
          { label: 'Tak hingga', preview: '\\infty', insert: '\\infty' },
          { label: 'Panah kanan', preview: '\\rightarrow', insert: ' \\rightarrow ' },
          { label: 'Implikasi', preview: '\\Rightarrow', insert: ' \\Rightarrow ' },
          { label: 'Ekuivalen', preview: '\\Leftrightarrow', insert: ' \\Leftrightarrow ' }
        ]
      },
      {
        id: 'aljabar',
        title: 'Aljabar & Kalkulus',
        items: [
          { label: 'Rumus ABC', preview: 'x = \\frac{-b \\pm \\sqrt{b^2-4ac}}{2a}', insert: 'x = \\frac{-b \\pm \\sqrt{b^{2} - 4ac}}{2a}' },
          { label: 'Sigma', preview: '\\sum_{i=1}^{n} x_i', insert: '\\sum_{i=1}^{n} x_{i}' },
          { label: 'Integral tentu', preview: '\\int_{a}^{b} f(x)\\,dx', insert: '\\int_{a}^{b} f(x)\\,dx' },
          { label: 'Integral', preview: '\\int x^{n}\\,dx', insert: '\\int x^{n}\\,dx' },
          { label: 'Limit', preview: '\\lim_{x \\to 0}', insert: '\\lim_{x \\to 0} \\frac{f(x)}{x}' },
          { label: 'Logaritma', preview: '\\log_{a} b', insert: '\\log_{a} b' },
          { label: 'Log natural', preview: '\\ln x', insert: '\\ln x' },
          { label: 'Sinus', preview: '\\sin \\theta', insert: '\\sin \\theta' },
          { label: 'Cosinus', preview: '\\cos \\theta', insert: '\\cos \\theta' },
          { label: 'Tangen', preview: '\\tan \\theta', insert: '\\tan \\theta' },
          { label: 'Matriks 2x2', preview: '\\begin{pmatrix}a & b \\\\ c & d\\end{pmatrix}', insert: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}' },
          { label: 'Sistem persamaan', preview: '\\begin{cases}x+y=5 \\\\ x-y=1\\end{cases}', insert: '\\begin{cases} x + y = 5 \\\\ x - y = 1 \\end{cases}' }
        ]
      },
      {
        id: 'yunani',
        title: 'Yunani & Geometri',
        items: [
          { label: 'Pi', preview: '\\pi', insert: '\\pi' },
          { label: 'Theta', preview: '\\theta', insert: '\\theta' },
          { label: 'Alpha', preview: '\\alpha', insert: '\\alpha' },
          { label: 'Beta', preview: '\\beta', insert: '\\beta' },
          { label: 'Gamma', preview: '\\gamma', insert: '\\gamma' },
          { label: 'Delta', preview: '\\Delta', insert: '\\Delta' },
          { label: 'Sudut', preview: '\\angle ABC', insert: '\\angle ABC' },
          { label: 'Tegak lurus', preview: '\\perp', insert: ' \\perp ' },
          { label: 'Sejajar', preview: '\\parallel', insert: ' \\parallel ' },
          { label: 'Segitiga', preview: '\\triangle ABC', insert: '\\triangle ABC' },
          { label: 'Elemen', preview: '\\in', insert: ' \\in ' },
          { label: 'Gabungan', preview: '\\cup', insert: ' \\cup ' },
          { label: 'Irisan', preview: '\\cap', insert: ' \\cap ' },
          { label: 'Himpunan kosong', preview: '\\emptyset', insert: '\\emptyset' }
        ]
      }
    ];

    var activeMathInput = null;
    var activeMathPreviewId = null;
    var mathActiveCat = 'dasar';
    var mathDisplayMode = false;
    var mathLatexInp = document.getElementById('cbt2MathLatexInput');
    var mathPreviewEl = document.getElementById('cbt2MathLivePreview');
    var mathInlineBtn = document.getElementById('cbt2MathModeInlineBtn');
    var mathDisplayBtn = document.getElementById('cbt2MathModeDisplayBtn');
    var mathCatTabsEl = document.getElementById('cbt2MathCatTabs');
    var mathPaletteEl = document.getElementById('cbt2MathPalette');

    function refreshMathModalPreview() {
      if (!mathPreviewEl || !mathLatexInp) return;
      var tex = mathLatexInp.value.trim();
      var insBtn = document.getElementById('cbt2MathInsertBtn');
      if (insBtn) insBtn.disabled = !tex;
      if (!tex) {
        mathPreviewEl.innerHTML = '<span class="text-xs text-slate-400">Klik tombol simbol di atas atau ketik rumus untuk melihat tampilan equation.</span>';
        return;
      }
      if (window.katex && typeof window.katex.renderToString === 'function') {
        try {
          mathPreviewEl.innerHTML = window.katex.renderToString(tex, {
            displayMode: mathDisplayMode,
            throwOnError: false,
            strict: false,
            trust: false,
            output: 'html'
          });
          return;
        } catch (e) {}
      }
      mathPreviewEl.textContent = (mathDisplayMode ? '$$' : '$') + tex + (mathDisplayMode ? '$$' : '$');
    }

    function insertLatexSnippet(snippet) {
      if (!mathLatexInp) return;
      var cur = mathLatexInp.value || '';
      var start = typeof mathLatexInp.selectionStart === 'number' ? mathLatexInp.selectionStart : cur.length;
      var end = typeof mathLatexInp.selectionEnd === 'number' ? mathLatexInp.selectionEnd : cur.length;
      mathLatexInp.value = cur.slice(0, start) + snippet + cur.slice(end);
      refreshMathModalPreview();
      mathLatexInp.focus();
      var caret = start + snippet.length;
      if (typeof mathLatexInp.setSelectionRange === 'function') {
        mathLatexInp.setSelectionRange(caret, caret);
      }
    }

    function renderMathModalPalette() {
      if (!mathCatTabsEl || !mathPaletteEl) return;
      mathCatTabsEl.innerHTML = '';
      FORMULA_CATEGORIES.forEach(function (cat) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = cat.title;
        btn.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap ' +
          (mathActiveCat === cat.id ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-white hover:text-slate-900');
        btn.addEventListener('click', function () {
          mathActiveCat = cat.id;
          renderMathModalPalette();
        });
        mathCatTabsEl.appendChild(btn);
      });

      var curCat = FORMULA_CATEGORIES.find(function (c) { return c.id === mathActiveCat; }) || FORMULA_CATEGORIES[0];
      mathPaletteEl.innerHTML = '';
      curCat.items.forEach(function (item) {
        var b = document.createElement('button');
        b.type = 'button';
        b.title = item.label;
        b.className = 'flex flex-col items-center justify-center gap-1 p-2.5 rounded-xl bg-white border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/60 transition-colors cursor-pointer min-h-[58px]';
        var texSpan = document.createElement('span');
        texSpan.className = 'text-sm text-slate-900 pointer-events-none';
        if (window.katex && typeof window.katex.renderToString === 'function') {
          try {
            texSpan.innerHTML = window.katex.renderToString(item.preview, { displayMode: false, throwOnError: false, strict: false, trust: false, output: 'html' });
          } catch (e) { texSpan.textContent = item.preview; }
        } else {
          texSpan.textContent = item.preview;
        }
        var lblSpan = document.createElement('span');
        lblSpan.className = 'text-[10px] font-medium text-slate-500 text-center leading-tight line-clamp-1';
        lblSpan.textContent = item.label;
        b.appendChild(texSpan);
        b.appendChild(lblSpan);
        b.addEventListener('click', function () { insertLatexSnippet(item.insert); });
        mathPaletteEl.appendChild(b);
      });
    }

    function syncMathModeButtons() {
      if (mathInlineBtn) {
        mathInlineBtn.className = 'px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer ' +
          (!mathDisplayMode ? 'bg-indigo-50 border-indigo-300 text-indigo-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50');
      }
      if (mathDisplayBtn) {
        mathDisplayBtn.className = 'px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer ' +
          (mathDisplayMode ? 'bg-indigo-50 border-indigo-300 text-indigo-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50');
      }
      refreshMathModalPreview();
    }

    if (mathInlineBtn) mathInlineBtn.addEventListener('click', function () { mathDisplayMode = false; syncMathModeButtons(); });
    if (mathDisplayBtn) mathDisplayBtn.addEventListener('click', function () { mathDisplayMode = true; syncMathModeButtons(); });
    if (mathLatexInp) mathLatexInp.addEventListener('input', refreshMathModalPreview);
    var mathClrBtn = document.getElementById('cbt2MathClearBtn');
    if (mathClrBtn) mathClrBtn.addEventListener('click', function () { if (mathLatexInp) mathLatexInp.value = ''; refreshMathModalPreview(); });

    window.cbt2OpenMathModal = function (targetInput, label, previewId) {
      activeMathInput = targetInput;
      activeMathPreviewId = previewId || null;
      var lbl = document.getElementById('cbt2MathTargetLabel');
      if (lbl) lbl.textContent = label || 'Pertanyaan / Stimulus Soal';
      renderMathModalPalette();
      syncMathModeButtons();
      var m = document.getElementById('cbt2MathModal');
      if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
      setTimeout(function () { if (mathLatexInp) mathLatexInp.focus(); }, 60);
    };
    window.cbt2CloseMathModal = function () {
      var m = document.getElementById('cbt2MathModal');
      if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    };
    window.cbt2InsertMathFromModal = function () {
      var clean = mathLatexInp ? mathLatexInp.value.trim() : '';
      if (!clean || !activeMathInput) { window.cbt2CloseMathModal(); return; }
      var token = mathDisplayMode ? ('\n$$' + clean + '$$\n') : ('$' + clean + '$');
      var cur = activeMathInput.value || '';
      var start = typeof activeMathInput.selectionStart === 'number' ? activeMathInput.selectionStart : cur.length;
      var end = typeof activeMathInput.selectionEnd === 'number' ? activeMathInput.selectionEnd : cur.length;
      activeMathInput.value = cur.slice(0, start) + token + cur.slice(end);
      activeMathInput.dispatchEvent(new Event('input', { bubbles: true }));
      if (activeMathPreviewId) {
        window.cbt2UpdatePreview(activeMathInput, activeMathPreviewId, activeMathPreviewId + 'Wrap');
      }
      window.cbt2CloseMathModal();
      setTimeout(function () {
        if (activeMathInput && typeof activeMathInput.focus === 'function') {
          activeMathInput.focus();
          var pos = start + token.length;
          if (typeof activeMathInput.setSelectionRange === 'function') {
            activeMathInput.setSelectionRange(pos, pos);
          }
        }
      }, 40);
    };

    // ---------------------------------------------------------
    // 5. Image Upload & Preview Helpers (Soal Modal)
    // ---------------------------------------------------------
    window.cbt2SyncImagePreview = function (inputId, wrapId, imgId) {
      var inp = document.getElementById(inputId);
      var wrap = document.getElementById(wrapId);
      var img = document.getElementById(imgId);
      if (!inp || !wrap || !img) return;
      var val = (inp.value || '').trim();
      var valid = val !== '' && (/^data:image\/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,/i.test(val) || /^https?:\/\//i.test(val) || val.charAt(0) === '/');
      if (valid) {
        img.src = val;
        wrap.classList.remove('hidden');
        if (wrapId.indexOf('OpsiFileWrap') !== -1) wrap.classList.add('flex');
      } else {
        img.src = '';
        wrap.classList.add('hidden');
        wrap.classList.remove('flex');
      }
      if (inputId === 'cbt2SoalFileInput') {
        var rmBtn = document.getElementById('cbt2SoalFileRemoveBtn');
        if (rmBtn) rmBtn.classList.toggle('hidden', !valid);
      }
    };
    window.cbt2ClearImageField = function (inputId, wrapId, imgId) {
      var inp = document.getElementById(inputId);
      if (inp) inp.value = '';
      window.cbt2SyncImagePreview(inputId, wrapId, imgId);
    };
    window.cbt2HandleImageUpload = function (fileInput, targetInputId, wrapId, imgId) {
      var errEl = document.getElementById('cbt2ImgUploadErr');
      if (errEl) { errEl.textContent = ''; errEl.classList.add('hidden'); }
      var file = fileInput.files && fileInput.files[0];
      fileInput.value = '';
      if (!file) return;
      if (!file.type || file.type.indexOf('image/') !== 0) {
        if (errEl) { errEl.textContent = 'File harus berupa gambar (PNG, JPG, GIF, atau WEBP).'; errEl.classList.remove('hidden'); }
        return;
      }
      if (file.size > 3 * 1024 * 1024) {
        if (errEl) { errEl.textContent = 'Ukuran gambar maksimal 3 MB.'; errEl.classList.remove('hidden'); }
        return;
      }
      var reader = new FileReader();
      reader.onload = function () {
        var inp = document.getElementById(targetInputId);
        if (inp && typeof reader.result === 'string') {
          inp.value = reader.result;
          window.cbt2SyncImagePreview(targetInputId, wrapId, imgId);
        }
      };
      reader.readAsDataURL(file);
    };

    // ---------------------------------------------------------
    // 6. Kelola Soal Filters & Soal Modal Controller
    // ---------------------------------------------------------
    var activeSoalType = 0;
    var soalSearchInp = document.getElementById('cbt2SoalSearchInput');
    var soalSearchClr = document.getElementById('cbt2SoalSearchClear');
    var soalTabs = document.querySelectorAll('.cbt2-type-tab');
    var soalCards = document.querySelectorAll('.cbt2-soal-card');
    var soalVisCntEl = document.getElementById('cbt2SoalVisibleCount');
    var soalNoMatchEl = document.getElementById('cbt2SoalNoMatch');

    function applySoalFilters() {
      var q = soalSearchInp ? soalSearchInp.value.trim().toLowerCase() : '';
      if (soalSearchClr) soalSearchClr.classList.toggle('hidden', q === '');
      var visible = 0;
      soalCards.forEach(function (card) {
        var j = Number(card.getAttribute('data-jenis') || 1);
        var hay = card.getAttribute('data-search') || '';
        var show = (activeSoalType === 0 || j === activeSoalType) && (!q || hay.indexOf(q) !== -1);
        card.classList.toggle('hidden', !show);
        if (show) visible++;
      });
      if (soalVisCntEl) soalVisCntEl.textContent = String(visible);
      if (soalNoMatchEl) soalNoMatchEl.classList.toggle('hidden', visible > 0 || soalCards.length === 0);
    }

    soalTabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeSoalType = Number(btn.getAttribute('data-type') || 0);
        soalTabs.forEach(function (b) {
          var t = Number(b.getAttribute('data-type') || 0);
          var isSel = (t === activeSoalType);
          var grad = b.getAttribute('data-active-grad') || '';
          var dot = b.querySelector('.cbt2-tab-dot');
          var dotColor = b.getAttribute('data-dot') || '';
          b.className = 'cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer ' +
            (isSel ? (t === 0 ? 'bg-slate-900 text-white shadow-sm' : ('bg-gradient-to-r ' + grad + ' text-white shadow-sm')) : 'bg-slate-100 text-slate-700 hover:bg-slate-200');
          if (dot) dot.className = 'cbt2-tab-dot w-2 h-2 rounded-full ' + (isSel ? 'bg-white' : dotColor);
        });
        applySoalFilters();
      });
    });
    if (soalSearchInp) soalSearchInp.addEventListener('input', applySoalFilters);
    if (soalSearchClr) {
      soalSearchClr.addEventListener('click', function () { if (soalSearchInp) soalSearchInp.value = ''; applySoalFilters(); });
    }

    var jenisSelect = document.getElementById('cbt2SoalJenisSelect');
    function syncModalJenisFields() {
      if (!jenisSelect) return;
      var v = Number(jenisSelect.value || 1);
      var opsiLabel = document.getElementById('cbt2ModalOpsiLabel');
      var opsiHint = document.getElementById('cbt2ModalOpsiHint');
      var jodohWrap = document.getElementById('cbt2ModalJodohWrap');
      var keyWrap = document.getElementById('cbt2ModalKeyWrap');
      var keyLabel = document.getElementById('cbt2ModalKeyLabel');
      var keyInp = document.getElementById('cbt2KeyTextInput');

      if (opsiLabel) {
        if (v === 1) opsiLabel.textContent = 'Opsi Pilihan A\u2013E, Gambar & Kunci Jawaban';
        else if (v === 2) opsiLabel.textContent = 'Opsi Pilihan A\u2013E, Gambar & Jawaban Benar (Centang Minimal 1)';
        else opsiLabel.textContent = 'Opsi Pilihan A\u2013E & Gambar Pendukung (Opsional)';
      }
      if (opsiHint) opsiHint.classList.toggle('hidden', v < 3);
      document.querySelectorAll('.cbt2-opsi-text').forEach(function (inp) {
        var L = inp.getAttribute('data-letter') || 'A';
        inp.placeholder = 'Teks pilihan ' + L + ((v >= 3 || L === 'E') ? ' (opsional)' : '');
      });
      document.querySelectorAll('.cbt2-pg-radio').forEach(function (el) { el.classList.toggle('hidden', v !== 1); });
      document.querySelectorAll('.cbt2-komp-check').forEach(function (el) { el.classList.toggle('hidden', v !== 2); });
      if (jodohWrap) jodohWrap.classList.toggle('hidden', v !== 3);
      if (keyWrap) keyWrap.classList.toggle('hidden', v !== 4 && v !== 5);
      if (keyLabel) keyLabel.textContent = (v === 4) ? 'Kunci Jawaban Singkat (Auto-grade)' : 'Pedoman Jawaban Esai';
      if (keyInp) keyInp.name = (v === 5) ? 'jawaban_esai' : 'jawaban_isian';
    }
    if (jenisSelect) {
      jenisSelect.addEventListener('change', syncModalJenisFields);
      syncModalJenisFields();
    }

    function createJodohRowEl(leftVal, rightVal, idxNum) {
      var wrapOuter = document.createElement('div');
      wrapOuter.className = 'space-y-1';
      var grid = document.createElement('div');
      grid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2';
      var prevRow = document.createElement('div');
      prevRow.className = 'hidden grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] px-2 py-1 bg-white/80 border border-amber-100 rounded-lg';
      var prevL = document.createElement('div');
      var prevR = document.createElement('div');
      prevRow.appendChild(prevL);
      prevRow.appendChild(prevR);

      var inpL, inpR;
      function syncPairPrev() {
        var lv = inpL ? inpL.value : '';
        var rv = inpR ? inpR.value : '';
        var show = window.cbt2HasMathFormula(lv) || window.cbt2HasMathFormula(rv);
        prevRow.classList.toggle('hidden', !show);
        prevRow.classList.toggle('grid', show);
        if (show) {
          prevL.innerHTML = ''; prevL.appendChild(renderMathTextToFragment(lv));
          prevR.innerHTML = ''; prevR.appendChild(renderMathTextToFragment(rv));
        }
      }
      function makeSide(name, val, ph, lbl) {
        var w = document.createElement('div');
        w.className = 'flex items-center gap-1';
        var inp = document.createElement('input');
        inp.type = 'text';
        inp.name = name;
        inp.value = val || '';
        inp.placeholder = ph;
        inp.className = 'flex-1 min-w-0 px-2.5 py-1.5 text-xs bg-white border border-amber-200 rounded-lg';
        inp.addEventListener('input', syncPairPrev);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'p-1.5 text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-lg cursor-pointer shrink-0 font-serif font-bold text-xs leading-none';
        btn.title = 'Sisipkan rumus';
        btn.textContent = '\u03A3';
        btn.addEventListener('click', function () { window.cbt2OpenMathModal(inp, lbl, null); });
        w.appendChild(inp);
        w.appendChild(btn);
        return { wrap: w, inp: inp };
      }
      var sL = makeSide('jodoh_left[]', leftVal, 'Pernyataan Kiri', 'Menjodohkan Kiri #' + idxNum);
      var sR = makeSide('jodoh_right[]', rightVal, 'Pasangan Kanan', 'Menjodohkan Kanan #' + idxNum);
      inpL = sL.inp;
      inpR = sR.inp;
      grid.appendChild(sL.wrap);
      grid.appendChild(sR.wrap);
      wrapOuter.appendChild(grid);
      wrapOuter.appendChild(prevRow);
      syncPairPrev();
      return wrapOuter;
    }

    function setJodohRows(pairs) {
      var box = document.getElementById('cbt2JodohRows');
      if (!box) return;
      box.innerHTML = '';
      pairs.forEach(function (p, i) { box.appendChild(createJodohRowEl(p[0], p[1], i + 1)); });
    }
    var addJodohBtn = document.getElementById('cbt2AddJodohRowBtn');
    if (addJodohBtn) {
      addJodohBtn.addEventListener('click', function () {
        var box = document.getElementById('cbt2JodohRows');
        if (!box) return;
        var n = box.children.length + 1;
        box.appendChild(createJodohRowEl('Pernyataan ' + n, 'Pasangan ' + n, n));
      });
    }

    function syncAllSoalModalPreviews() {
      window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
      window.cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview');
      ['A', 'B', 'C', 'D', 'E'].forEach(function (L) {
        window.cbt2UpdatePreview('cbt2OpsiInput' + L, 'cbt2OpsiPreview' + L, 'cbt2OpsiPreview' + L + 'Wrap');
        window.cbt2SyncImagePreview('cbt2OpsiFileInput' + L, 'cbt2OpsiFileWrap' + L, 'cbt2OpsiFilePreview' + L);
      });
      window.cbt2UpdatePreview('cbt2KeyTextInput', 'cbt2KeyPreview', 'cbt2KeyPreviewWrap');
    }

    window.cbt2OpenSoalCreate = function () {
      var modal = document.getElementById('cbt2SoalModal');
      if (!modal) return;
      document.getElementById('cbt2SoalModalTitle').textContent = 'Tambah Butir Soal (5 Tipe AKM)';
      document.getElementById('cbt2SoalIdInput').value = '0';
      document.getElementById('cbt2SoalJenisSelect').value = '1';
      document.getElementById('cbt2SoalTampilInput').value = '1';
      document.getElementById('cbt2SoalTextInput').value = '';
      document.getElementById('cbt2SoalFileInput').value = '';
      ['A', 'B', 'C', 'D', 'E'].forEach(function (L) {
        var inp = document.getElementById('cbt2OpsiInput' + L);
        if (inp) inp.value = '';
        var fInp = document.getElementById('cbt2OpsiFileInput' + L);
        if (fInp) fInp.value = '';
        var rad = document.getElementById('cbt2PgRadio' + L);
        if (rad) rad.checked = (L === 'A');
        var chk = document.getElementById('cbt2KompCheck' + L);
        if (chk) chk.checked = (L === 'A');
      });
      setJodohRows([['Pernyataan 1', 'Pasangan A'], ['Pernyataan 2', 'Pasangan B']]);
      document.getElementById('cbt2KeyTextInput').value = '';
      syncModalJenisFields();
      syncAllSoalModalPreviews();
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    };

    window.cbt2OpenSoalEdit = function (btn) {
      var raw = btn.getAttribute('data-soal');
      if (!raw) return;
      var data = JSON.parse(raw);
      var modal = document.getElementById('cbt2SoalModal');
      if (!modal) return;
      var j = Number(data.jenis || 1);
      document.getElementById('cbt2SoalModalTitle').textContent = 'Edit Butir Soal';
      document.getElementById('cbt2SoalIdInput').value = String(data.id_soal || 0);
      document.getElementById('cbt2SoalJenisSelect').value = String(j);
      document.getElementById('cbt2SoalTampilInput').value = String(data.tampilkan ?? 1);
      document.getElementById('cbt2SoalTextInput').value = data.soal || '';
      document.getElementById('cbt2SoalFileInput').value = data.file || '';
      ['A', 'B', 'C', 'D', 'E'].forEach(function (L) {
        var low = L.toLowerCase();
        var inp = document.getElementById('cbt2OpsiInput' + L);
        if (inp) inp.value = data['opsi_' + low] || '';
        var fInp = document.getElementById('cbt2OpsiFileInput' + L);
        if (fInp) fInp.value = data['file_' + low] || '';
      });
      if (j === 1) {
        var ans = String(data.jawaban || 'A').toUpperCase();
        ['A', 'B', 'C', 'D', 'E'].forEach(function (L) {
          var rad = document.getElementById('cbt2PgRadio' + L);
          if (rad) rad.checked = (ans === L);
        });
      } else if (j === 2) {
        var kArr = ['A'];
        try { kArr = JSON.parse(data.jawaban || '["A"]'); } catch (e) {}
        kArr = Array.isArray(kArr) ? kArr.map(function (x) { return String(x).toUpperCase(); }) : ['A'];
        ['A', 'B', 'C', 'D', 'E'].forEach(function (L) {
          var chk = document.getElementById('cbt2KompCheck' + L);
          if (chk) chk.checked = kArr.indexOf(L) !== -1;
        });
      } else if (j === 3) {
        var pairs = [['Pernyataan 1', 'Pasangan A'], ['Pernyataan 2', 'Pasangan B']];
        try {
          var jd = JSON.parse(data.jawaban || '{}');
          if (Array.isArray(jd.kiri) && jd.kiri.length > 0) {
            pairs = jd.kiri.map(function (kl, idx) {
              var rIdx = Number((jd.jawaban && jd.jawaban[String(idx)] && jd.jawaban[String(idx)][0]) ?? idx);
              return [kl, (jd.kanan && jd.kanan[rIdx]) || ''];
            });
          } else if (jd.jawaban && typeof jd.jawaban === 'object') {
            pairs = Object.keys(jd.jawaban).map(function (k) {
              var v = jd.jawaban[k];
              return [k, Array.isArray(v) ? (v[0] || '') : String(v || '')];
            });
          }
        } catch (e) {}
        setJodohRows(pairs.length > 0 ? pairs : [['Pernyataan 1', 'Pasangan A']]);
      } else {
        document.getElementById('cbt2KeyTextInput').value = data.jawaban || '';
      }
      syncModalJenisFields();
      syncAllSoalModalPreviews();
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    };
    window.cbt2CloseSoalModal = function () {
      var modal = document.getElementById('cbt2SoalModal');
      if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    };
    var createSoalBtn = document.getElementById('cbt2OpenCreateSoalBtn');
    if (createSoalBtn) createSoalBtn.addEventListener('click', window.cbt2OpenSoalCreate);
    if (document.getElementById('cbt2SoalModal') && !document.getElementById('cbt2SoalModal').classList.contains('hidden')) {
      syncAllSoalModalPreviews();
    }

    // ---------------------------------------------------------
    // 7. Bank Soal List Filters & Bank Modal Controller
    // ---------------------------------------------------------
    var bSearch = document.getElementById('cbt2BankSearchInput');
    var bClear = document.getElementById('cbt2BankSearchClear');
    var bMapel = document.getElementById('cbt2BankMapelFilter');
    var bLevel = document.getElementById('cbt2BankLevelFilter');
    var bStatus = document.getElementById('cbt2BankStatusFilter');
    var bReset = document.getElementById('cbt2BankFilterReset');
    var bCards = document.querySelectorAll('.cbt2-bank-card');
    var bCountEl = document.getElementById('cbt2BankVisibleCount');
    var bNoMatchEl = document.getElementById('cbt2BankNoMatch');

    function applyBankFilters() {
      var q = bSearch ? bSearch.value.trim().toLowerCase() : '';
      var mp = bMapel ? bMapel.value : 'all';
      var lv = bLevel ? bLevel.value : 'all';
      var st = bStatus ? bStatus.value : 'all';
      var hasFilter = (q !== '' || mp !== 'all' || lv !== 'all' || st !== 'all');
      if (bClear) bClear.classList.toggle('hidden', q === '');
      if (bReset) bReset.classList.toggle('hidden', !hasFilter);
      var visible = 0;
      bCards.forEach(function (card) {
        var cSearch = card.getAttribute('data-search') || '';
        var cMapel = card.getAttribute('data-mapel') || '';
        var cLevel = card.getAttribute('data-level') || '';
        var cSched = card.getAttribute('data-scheduled') === '1';
        var cHasSoal = card.getAttribute('data-has-soal') === '1';
        var ok = (!q || cSearch.indexOf(q) !== -1)
          && (mp === 'all' || cMapel === mp)
          && (lv === 'all' || cLevel === lv)
          && (st === 'all' || (st === 'scheduled' && cSched) || (st === 'ready' && cHasSoal));
        card.classList.toggle('hidden', !ok);
        if (ok) visible++;
      });
      if (bCountEl) bCountEl.textContent = String(visible);
      if (bNoMatchEl) bNoMatchEl.classList.toggle('hidden', visible > 0 || bCards.length === 0);
    }
    [bSearch, bMapel, bLevel, bStatus].forEach(function (el) {
      if (el) el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applyBankFilters);
    });
    if (bClear) bClear.addEventListener('click', function () { if (bSearch) bSearch.value = ''; applyBankFilters(); });
    if (bReset) {
      bReset.addEventListener('click', function () {
        if (bSearch) bSearch.value = '';
        if (bMapel) bMapel.value = 'all';
        if (bLevel) bLevel.value = 'all';
        if (bStatus) bStatus.value = 'all';
        applyBankFilters();
      });
    }

    function syncKelasBadges() {
      var cbs = document.querySelectorAll('.cbt2-bank-kelas-cb');
      var cnt = 0;
      cbs.forEach(function (cb) {
        var pill = cb.closest('.cbt2-kelas-pill');
        if (cb.checked) {
          cnt++;
          if (pill) pill.className = 'cbt2-kelas-pill flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer transition-colors bg-teal-50 border-teal-300 text-teal-900 font-semibold';
        } else {
          if (pill) pill.className = 'cbt2-kelas-pill flex items-center gap-2 px-2.5 py-1.5 rounded-lg border text-xs cursor-pointer transition-colors bg-white border-slate-200 text-slate-600 hover:border-slate-300';
        }
      });
      var cntEl = document.getElementById('cbt2SelectedKelasCount');
      if (cntEl) cntEl.textContent = String(cnt);
    }
    function syncBobotTotal() {
      var sum = 0;
      document.querySelectorAll('.cbt2-bobot-input').forEach(function (inp) {
        sum += Math.max(0, Math.min(100, Number(inp.value || 0)));
      });
      var badge = document.getElementById('cbt2BobotTotalBadge');
      var warn = document.getElementById('cbt2BobotWarn');
      var warnNum = document.getElementById('cbt2BobotWarnNum');
      var balanced = (sum === 100);
      if (badge) {
        badge.textContent = 'Total: ' + sum + '%';
        badge.className = 'font-mono text-xs font-bold tabular-nums ' + (balanced ? 'text-emerald-700' : 'text-amber-700');
      }
      if (warnNum) warnNum.textContent = String(sum);
      if (warn) {
        warn.classList.toggle('hidden', balanced);
        warn.classList.toggle('flex', !balanced);
      }
    }
    document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) { cb.addEventListener('change', syncKelasBadges); });
    document.querySelectorAll('.cbt2-bobot-input').forEach(function (inp) { inp.addEventListener('input', syncBobotTotal); });

    var levelInp = document.getElementById('cbt2BankLevelInput');
    function selectMatchingLevelClasses(lvl) {
      var lbl = document.getElementById('cbt2SelectLevelLabel');
      if (lbl) lbl.textContent = lvl;
      var cbs = document.querySelectorAll('.cbt2-bank-kelas-cb');
      var matched = 0;
      cbs.forEach(function (cb) {
        var match = (cb.getAttribute('data-level') === String(lvl));
        cb.checked = match;
        if (match) matched++;
      });
      if (matched === 0) cbs.forEach(function (cb) { cb.checked = true; });
      syncKelasBadges();
    }
    if (levelInp) {
      levelInp.addEventListener('change', function () {
        var lbl = document.getElementById('cbt2SelectLevelLabel');
        if (lbl) lbl.textContent = levelInp.value;
        if (Number(document.getElementById('cbt2BankIdInput').value || 0) === 0) {
          selectMatchingLevelClasses(levelInp.value);
        }
      });
    }
    var btnLvl = document.getElementById('cbt2SelectLevelKelasBtn');
    if (btnLvl) btnLvl.addEventListener('click', function () { if (levelInp) selectMatchingLevelClasses(levelInp.value); });
    var btnAll = document.getElementById('cbt2SelectAllKelasBtn');
    if (btnAll) btnAll.addEventListener('click', function () {
      document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) { cb.checked = true; });
      syncKelasBadges();
    });
    var eqBtn = document.getElementById('cbt2BobotEqualizeBtn');
    if (eqBtn) eqBtn.addEventListener('click', function () {
      document.querySelectorAll('.cbt2-bobot-input').forEach(function (inp) { inp.value = '20'; });
      syncBobotTotal();
    });

    window.cbt2OpenBankCreate = function () {
      var modal = document.getElementById('cbt2BankModal');
      if (!modal) return;
      document.getElementById('cbt2BankModalTitle').textContent = 'Buat Bank Soal Baru';
      document.getElementById('cbt2BankIdInput').value = '0';
      document.getElementById('cbt2BankStatusInput').value = '1';
      document.getElementById('cbt2BankKkmInput').value = '75';
      document.getElementById('cbt2BankKodeInput').value = '';
      document.getElementById('cbt2BankNamaInput').value = '';
      document.getElementById('cbt2BankOpsiInput').value = '4';
      var guruSel = document.getElementById('cbt2BankGuruInput');
      if (guruSel && guruSel.options.length > 0) guruSel.selectedIndex = 0;
      if (levelInp && levelInp.options.length > 0) {
        levelInp.selectedIndex = 0;
        selectMatchingLevelClasses(levelInp.value);
      }
      document.getElementById('cbt2_bobot_pg').value = '50';
      document.getElementById('cbt2_bobot_kompleks').value = '15';
      document.getElementById('cbt2_bobot_jodohkan').value = '15';
      document.getElementById('cbt2_bobot_isian').value = '10';
      document.getElementById('cbt2_bobot_esai').value = '10';
      syncBobotTotal();
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    };
    window.cbt2OpenBankEdit = function (btn) {
      var raw = btn.getAttribute('data-bank');
      if (!raw) return;
      var data = JSON.parse(raw);
      var modal = document.getElementById('cbt2BankModal');
      if (!modal) return;
      document.getElementById('cbt2BankModalTitle').textContent = 'Edit Bank Soal';
      document.getElementById('cbt2BankIdInput').value = String(data.id_bank || 0);
      document.getElementById('cbt2BankStatusInput').value = String(data.status ?? 1);
      document.getElementById('cbt2BankKkmInput').value = String(data.kkm ?? 75);
      document.getElementById('cbt2BankKodeInput').value = data.bank_kode || '';
      document.getElementById('cbt2BankNamaInput').value = data.bank_nama || '';
      document.getElementById('cbt2BankMapelInput').value = String(data.bank_mapel_id || '');
      document.getElementById('cbt2BankGuruInput').value = String(data.bank_guru_id || '');
      if (levelInp) {
        levelInp.value = String(data.bank_level || '7');
        var lbl = document.getElementById('cbt2SelectLevelLabel');
        if (lbl) lbl.textContent = levelInp.value;
      }
      document.getElementById('cbt2BankOpsiInput').value = String(data.opsi || 4);
      var selIds = Array.isArray(data.bank_kelas) ? data.bank_kelas.map(String) : [];
      document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) {
        cb.checked = selIds.indexOf(String(cb.value)) !== -1;
      });
      syncKelasBadges();
      document.getElementById('cbt2_bobot_pg').value = String(data.bobot_pg ?? 0);
      document.getElementById('cbt2_bobot_kompleks').value = String(data.bobot_kompleks ?? 0);
      document.getElementById('cbt2_bobot_jodohkan').value = String(data.bobot_jodohkan ?? 0);
      document.getElementById('cbt2_bobot_isian').value = String(data.bobot_isian ?? 0);
      document.getElementById('cbt2_bobot_esai').value = String(data.bobot_esai ?? 0);
      syncBobotTotal();
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    };
    window.cbt2CloseBankModal = function () {
      var modal = document.getElementById('cbt2BankModal');
      if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
    };
    var openBankBtn = document.getElementById('cbt2OpenCreateBankBtn');
    if (openBankBtn) openBankBtn.addEventListener('click', window.cbt2OpenBankCreate);

    // ---------------------------------------------------------
    // 8. Document Import Modal & Client Parser (DOCX / RTF / HTML / TXT)
    // ---------------------------------------------------------
    var docState = { bankId: 0, items: [], selected: [] };

    function setDocError(msg) {
      var box = document.getElementById('cbt2DocErrorBox');
      var txt = document.getElementById('cbt2DocErrorText');
      if (!box || !txt) return;
      if (msg) {
        txt.textContent = msg;
        box.classList.remove('hidden');
        box.classList.add('flex');
      } else {
        txt.textContent = '';
        box.classList.add('hidden');
        box.classList.remove('flex');
      }
    }

    function setDocLoading(loading, fileName) {
      var idle = document.getElementById('cbt2DocDropIdle');
      var load = document.getElementById('cbt2DocDropLoading');
      var lbl = document.getElementById('cbt2DocLoadingText');
      if (idle) idle.classList.toggle('hidden', loading);
      if (load) {
        load.classList.toggle('hidden', !loading);
        load.classList.toggle('flex', loading);
      }
      if (lbl && fileName) lbl.textContent = 'Membaca dokumen ' + fileName + '...';
    }

    function renderDocPreviewList() {
      var listEl = document.getElementById('cbt2DocPreviewList');
      var selCountEl = document.getElementById('cbt2DocSelCount');
      var summaryEl = document.getElementById('cbt2DocTypeSummary');
      var toggleBtn = document.getElementById('cbt2DocToggleAllBtn');
      var subBtn = document.getElementById('cbt2DocSubmitBtn');
      var subLbl = document.getElementById('cbt2DocSubmitLabel');
      var jsonInp = document.getElementById('cbt2DocItemsJsonInput');
      if (!listEl) return;

      var jenisNames = { 1: 'Pilihan Ganda', 2: 'PG Kompleks', 3: 'Menjodohkan', 4: 'Isian Singkat', 5: 'Uraian / Esai' };
      var counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
      var picked = [];
      docState.items.forEach(function (it, idx) {
        if (docState.selected[idx]) {
          picked.push(it);
          counts[it.jenis] = (counts[it.jenis] || 0) + 1;
        }
      });

      if (selCountEl) selCountEl.textContent = picked.length + '/' + docState.items.length;
      if (summaryEl) summaryEl.textContent = '(PG:' + counts[1] + ', Komp:' + counts[2] + ', Jodoh:' + counts[3] + ', Isian:' + counts[4] + ', Esai:' + counts[5] + ')';
      var allSel = docState.items.length > 0 && picked.length === docState.items.length;
      if (toggleBtn) toggleBtn.textContent = allSel ? 'Batal Pilih Semua' : 'Pilih Semua';
      if (subBtn) subBtn.disabled = picked.length === 0;
      if (subLbl) subLbl.textContent = 'Impor ' + picked.length + ' Soal';
      if (jsonInp) jsonInp.value = JSON.stringify(picked);

      listEl.innerHTML = '';
      docState.items.forEach(function (item, idx) {
        var checked = !!docState.selected[idx];
        var card = document.createElement('div');
        card.className = 'p-3 rounded-lg border text-xs space-y-2 cursor-pointer transition-colors ' + (checked ? 'border-teal-300 bg-white' : 'border-slate-200 bg-slate-50 opacity-60');
        card.addEventListener('click', function () {
          docState.selected[idx] = !docState.selected[idx];
          renderDocPreviewList();
        });

        var topRow = document.createElement('div');
        topRow.className = 'flex items-center justify-between gap-2';
        var leftBadge = document.createElement('div');
        leftBadge.className = 'flex items-center gap-2 font-semibold text-slate-800';
        leftBadge.innerHTML = '<span class="w-4 h-4 rounded border inline-flex items-center justify-center text-[10px] ' +
          (checked ? 'bg-teal-700 border-teal-700 text-white' : 'bg-white border-slate-400 text-transparent') + '">\u2713</span>' +
          '<span class="font-mono">#' + (idx + 1) + '</span><span>\u00B7</span><span class="text-teal-700">' + (jenisNames[item.jenis] || 'Soal') + '</span>';
        topRow.appendChild(leftBadge);
        if (item.warnings && item.warnings.length > 0) {
          var wSpan = document.createElement('span');
          wSpan.className = 'text-[11px] text-amber-700 font-medium';
          wSpan.textContent = item.warnings[0];
          topRow.appendChild(wSpan);
        }
        card.appendChild(topRow);

        var body = document.createElement('div');
        body.className = 'cbt2-math-render text-slate-800 leading-relaxed [&_img]:max-h-24 [&_img]:rounded [&_img]:my-1';
        body.innerHTML = item.soal || '';
        card.appendChild(body);

        if (item.jenis === 1 || item.jenis === 2) {
          var kArr = [];
          if (item.jenis === 2) {
            try { kArr = JSON.parse(item.jawaban || '[]').map(function (x) { return String(x).toUpperCase(); }); } catch (e) {}
          }
          var optGrid = document.createElement('div');
          optGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-1 pt-1';
          ['A', 'B', 'C', 'D', 'E'].forEach(function (opt) {
            var val = item['opsi_' + opt.toLowerCase()] || '';
            if (!val) return;
            var isKey = item.jenis === 1 ? (String(item.jawaban || '').toUpperCase() === opt) : (kArr.indexOf(opt) !== -1);
            var cell = document.createElement('div');
            cell.className = 'px-2 py-1 rounded border text-[11px] flex items-start gap-1 ' + (isKey ? 'border-teal-400 bg-teal-50 text-teal-900 font-semibold' : 'border-slate-200 text-slate-700');
            var lSpan = document.createElement('span');
            lSpan.className = 'font-mono font-bold shrink-0';
            lSpan.textContent = opt + '.';
            var vSpan = document.createElement('span');
            vSpan.className = 'cbt2-math-render [&_p]:inline [&_img]:max-h-14 [&_img]:rounded';
            if (val.indexOf('<') !== -1) vSpan.innerHTML = val;
            else vSpan.textContent = val;
            cell.appendChild(lSpan);
            cell.appendChild(vSpan);
            optGrid.appendChild(cell);
          });
          card.appendChild(optGrid);
        } else if (item.jenis === 3) {
          try {
            var jd = JSON.parse(item.jawaban || '{}');
            if (Array.isArray(jd.kiri)) {
              var jBox = document.createElement('div');
              jBox.className = 'bg-slate-50 border border-slate-200 rounded p-2 space-y-1 text-[11px] text-slate-700';
              jd.kiri.forEach(function (kLabel, kIdx) {
                var rList = (jd.jawaban && jd.jawaban[String(kIdx)]) || [];
                var targets = rList.map(function (ri) { return jd.kanan && jd.kanan[Number(ri)]; }).filter(Boolean);
                var rowDiv = document.createElement('div');
                rowDiv.innerHTML = '<span class="font-medium text-slate-900"></span><span class="mx-1.5 text-slate-400">\u2192</span><span class="text-teal-800 font-semibold"></span>';
                rowDiv.children[0].textContent = kLabel;
                rowDiv.children[2].textContent = targets.join(', ') || '-';
                jBox.appendChild(rowDiv);
              });
              card.appendChild(jBox);
            }
          } catch (e) {}
        } else {
          var ansBox = document.createElement('div');
          ansBox.className = 'text-[11px] font-mono bg-slate-50 px-2.5 py-1 rounded text-slate-700';
          ansBox.textContent = 'Kunci: ' + (item.jawaban || '-');
          card.appendChild(ansBox);
        }
        listEl.appendChild(card);
      });
      window.cbt2RenderMathAll(listEl);
    }

    // Parsing helpers mirroring server/cbt2DocxImport.ts
    function docStripTagsToText(html) {
      var tmp = document.createElement('div');
      tmp.innerHTML = String(html || '')
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<\/(p|div|li|tr|h[1-6])>/gi, '\n');
      return (tmp.textContent || tmp.innerText || '')
        .replace(/\u00a0/g, ' ')
        .replace(/[ \t]+\n/g, '\n')
        .replace(/\n{3,}/g, '\n\n')
        .replace(/[ \t]{2,}/g, ' ')
        .trim();
    }
    function docSanitizeHtml(html) {
      var d = document.createElement('div');
      d.innerHTML = String(html || '')
        .replace(/<(script|style|iframe|object|embed|svg|form|noscript)[^>]*>[\s\S]*?<\/\1>/gi, '')
        .replace(/<(script|style|iframe|object|embed|input|button|meta|link)[^>]*\/?>/gi, '')
        .replace(/<a\b[^>]*>\s*<\/a>/gi, '');
      d.querySelectorAll('*').forEach(function (el) {
        Array.from(el.attributes).forEach(function (at) {
          if (/^on/i.test(at.name)) el.removeAttribute(at.name);
          if ((at.name === 'href' || at.name === 'src') && /^\s*(javascript|vbscript):/i.test(at.value)) el.removeAttribute(at.name);
        });
        if (el.tagName === 'IMG') {
          var src = (el.getAttribute('src') || '').trim();
          var safe = /^data:image\/(?:png|jpeg|jpg|gif|webp|bmp);base64,/i.test(src) || /^https?:\/\//i.test(src) || /^\/(?:assets|cbt2|api\/media-library|public)\//i.test(src);
          if (!safe) el.remove();
          else el.className = 'max-w-full h-auto rounded my-1';
        }
      });
      return d.innerHTML.trim();
    }
    function docCleanOptionHtml(raw) {
      var s = docSanitizeHtml(raw);
      if (!s) return '';
      if (!/<(img|table|ul|ol|strong|em|b|i|u|sub|sup)\b/i.test(s)) return docStripTagsToText(s);
      var m = s.match(/^<p(?:\s[^>]*)?>([\s\S]*)<\/p>$/i);
      if (m && !/<p\b/i.test(m[1])) return m[1].trim();
      return s;
    }
    function docCleanQuestionHtml(raw) {
      var s = docSanitizeHtml(raw);
      if (!s) return '';
      if (!docStripTagsToText(s) && !/<img\b/i.test(s)) return '';
      return s;
    }
    function isDocKunciMarked(val) {
      var c = String(val || '').trim().toLowerCase();
      if (!c || /^(0|-|tidak|salah|no|false|n)$/i.test(c)) return false;
      return /^(v|\u2713|\u2714|\u2611|x|1|y|ya|benar|true|kunci|\*)$/i.test(c);
    }
    function normDocJenis(raw, fb) {
      var t = String(raw || '').trim().toLowerCase();
      if (!t) return fb;
      if (t === '1' || t === 'pg' || t.indexOf('pilihan ganda biasa') !== -1) return 1;
      if (t === '2' || t.indexOf('kompleks') !== -1 || t.indexOf('multi') !== -1) return 2;
      if (t === '3' || t.indexOf('jodoh') !== -1) return 3;
      if (t === '4' || t.indexOf('isian') !== -1 || t.indexOf('singkat') !== -1) return 4;
      if (t === '5' || t.indexOf('urai') !== -1 || t.indexOf('esai') !== -1 || t.indexOf('essay') !== -1) return 5;
      return fb;
    }
    function parseDocTableElement(tableEl, contextText) {
      var rows = Array.from(tableEl.querySelectorAll(':scope > tbody > tr, :scope > tr'));
      if (rows.length < 2) return { formatTag: null, items: [], warnings: [] };
      var grid = [];
      var occupied = {};
      rows.forEach(function (tr, rIdx) {
        var rowCells = [];
        var colCursor = 0;
        Array.from(tr.children).forEach(function (cellEl) {
          if (cellEl.tagName !== 'TD' && cellEl.tagName !== 'TH') return;
          while (occupied[rIdx + ':' + colCursor]) {
            rowCells[colCursor] = Object.assign({}, occupied[rIdx + ':' + colCursor], { spanned: true });
            colCursor++;
          }
          var rs = Math.max(1, Number(cellEl.getAttribute('rowspan') || 1) || 1);
          var cs = Math.max(1, Number(cellEl.getAttribute('colspan') || 1) || 1);
          var cellObj = { html: cellEl.innerHTML, text: docStripTagsToText(cellEl.innerHTML), spanned: false };
          for (var dc = 0; dc < cs; dc++) {
            rowCells[colCursor + dc] = dc === 0 ? cellObj : Object.assign({}, cellObj, { spanned: true });
            for (var dr = 1; dr < rs; dr++) {
              occupied[(rIdx + dr) + ':' + (colCursor + dc)] = cellObj;
            }
          }
          colCursor += cs;
        });
        while (occupied[rIdx + ':' + colCursor]) {
          rowCells[colCursor] = Object.assign({}, occupied[rIdx + ':' + colCursor], { spanned: true });
          colCursor++;
        }
        if (rowCells.length > 0) grid.push(rowCells);
      });
      if (grid.length < 2) return { formatTag: null, items: [], warnings: [] };

      var h0 = grid[0].map(function (c) { return (c ? c.text : '').toUpperCase(); });
      var h1 = (grid[1] || []).map(function (c) { return (c ? c.text : '').toUpperCase(); });
      var jH0 = h0.join(' | ');
      var jH1 = h1.join(' | ');
      var ctxLow = String(contextText || '').toLowerCase();
      var sectionHint = ctxLow.indexOf('urai') !== -1 || ctxLow.indexOf('esai') !== -1 ? 5
        : ctxLow.indexOf('isian') !== -1 ? 4
        : ctxLow.indexOf('jodoh') !== -1 ? 3
        : ctxLow.indexOf('kompleks') !== -1 ? 2
        : ctxLow.indexOf('pilihan ganda') !== -1 ? 1 : null;
      var items = [], warnings = [];

      // Layout 1: format_soal.docx (PG)
      if (h0.some(function (h) { return h.indexOf('JAWABAN A') !== -1 || h === 'A'; }) && (h0.some(function (h) { return h.indexOf('SOAL') !== -1; }) || h0.some(function (h) { return h.indexOf('KUNCI') !== -1 || h.indexOf('JAWABAN BENAR') !== -1; }))) {
        var cNo = h0.findIndex(function (h) { return h === 'NO' || h.indexOf('NO ') === 0; });
        var cS = h0.findIndex(function (h) { return h.indexOf('SOAL') !== -1; });
        var cA = h0.findIndex(function (h) { return h.indexOf('JAWABAN A') !== -1 || h === 'A'; });
        var cB = h0.findIndex(function (h) { return h.indexOf('JAWABAN B') !== -1 || h === 'B'; });
        var cC = h0.findIndex(function (h) { return h.indexOf('JAWABAN C') !== -1 || h === 'C'; });
        var cD = h0.findIndex(function (h) { return h.indexOf('JAWABAN D') !== -1 || h === 'D'; });
        var cE = h0.findIndex(function (h) { return h.indexOf('JAWABAN E') !== -1 || h === 'E'; });
        var cK = h0.findIndex(function (h) { return h.indexOf('JAWABAN BENAR') !== -1 || h.indexOf('KUNCI') !== -1; });
        for (var r = 1; r < grid.length; r++) {
          var row = grid[r];
          var sH = cS >= 0 && row[cS] ? docCleanQuestionHtml(row[cS].html) : '';
          var oA = cA >= 0 && row[cA] ? docCleanOptionHtml(row[cA].html) : '';
          var oB = cB >= 0 && row[cB] ? docCleanOptionHtml(row[cB].html) : '';
          var oC = cC >= 0 && row[cC] ? docCleanOptionHtml(row[cC].html) : '';
          var oD = cD >= 0 && row[cD] ? docCleanOptionHtml(row[cD].html) : '';
          var oE = cE >= 0 && row[cE] ? docCleanOptionHtml(row[cE].html) : '';
          if (!sH && !oA && !oB && !oC && !oD && !oE) continue;
          var rK = (cK >= 0 && row[cK] ? row[cK].text : '').trim().toUpperCase();
          var kunci = /^[A-E]$/.test(rK) ? rK : (/^[1-5]$/.test(rK) ? ['A', 'B', 'C', 'D', 'E'][Number(rK) - 1] : ((rK.match(/[A-E]/) || [])[0] || ''));
          var qw = [];
          if (!kunci) qw.push('Nomor ' + ((cNo >= 0 && row[cNo] ? row[cNo].text : '') || (items.length + 1)) + ': kunci jawaban belum diisi.');
          warnings.push.apply(warnings, qw);
          items.push({ jenis: 1, soal: sH || '(Pertanyaan kosong)', opsi_a: oA, opsi_b: oB, opsi_c: oC, opsi_d: oD, opsi_e: oE, jawaban: kunci || 'A', warnings: qw.length ? qw : undefined });
        }
        return { formatTag: 'Format Soal PG (.docx)', items: items, warnings: warnings };
      }

      // Layout 2: AKM Menjodohkan
      if ((jH0.indexOf('BARIS') !== -1 && jH0.indexOf('KOLOM') !== -1) || (jH1.indexOf('NAMA BARIS') !== -1 && jH1.indexOf('NAMA KOLOM') !== -1)) {
        var stR = (jH1.indexOf('KODE') !== -1 || jH1.indexOf('NAMA BARIS') !== -1) ? 2 : 1;
        var subH = stR === 2 ? h1 : h0;
        var colS = h0.findIndex(function (h) { return h.indexOf('SOAL') !== -1; });
        var cBK = subH.findIndex(function (h) { return h === 'KODE' || h.indexOf('KODE BARIS') !== -1; });
        var cBN = subH.findIndex(function (h) { return h.indexOf('NAMA BARIS') !== -1; });
        var cKK = subH.findIndex(function (h, i) { return i > cBN && (h === 'KODE' || h.indexOf('KODE KOLOM') !== -1); });
        var cKN = subH.findIndex(function (h) { return h.indexOf('NAMA KOLOM') !== -1; });
        var cKB = subH.findIndex(function (h, i) { return i > cKN && h.indexOf('BARIS') !== -1; });
        var cKC = subH.findIndex(function (h, i) { return i > cKN && h.indexOf('KOLOM') !== -1; });
        var jGroups = [], curJ = null;
        for (var r2 = stR; r2 < grid.length; r2++) {
          var row2 = grid[r2];
          var sc = row2[colS >= 0 ? colS : 1];
          var isNew = !(row2[0] && row2[0].spanned) && ((sc && !sc.spanned) || !curJ);
          if (isNew) {
            if (curJ) jGroups.push(curJ);
            curJ = { soalHtml: sc ? docCleanQuestionHtml(sc.html) : '', kiri: [], kanan: [], kunciRows: [] };
          }
          if (!curJ) continue;
          var bk = (row2[cBK >= 0 ? cBK : 3] ? row2[cBK >= 0 ? cBK : 3].text : '').trim();
          var bn = docStripTagsToText(row2[cBN >= 0 ? cBN : 4] ? row2[cBN >= 0 ? cBN : 4].html : '');
          if (bn) curJ.kiri.push({ kode: bk || String(curJ.kiri.length + 1), nama: bn });
          var kk = (row2[cKK >= 0 ? cKK : 5] ? row2[cKK >= 0 ? cKK : 5].text : '').trim();
          var kn = docStripTagsToText(row2[cKN >= 0 ? cKN : 6] ? row2[cKN >= 0 ? cKN : 6].html : '');
          if (kn) curJ.kanan.push({ kode: kk || String.fromCharCode(65 + curJ.kanan.length), nama: kn });
          var kb = (row2[cKB >= 0 ? cKB : 7] ? row2[cKB >= 0 ? cKB : 7].text : '').trim();
          var kc = (row2[cKC >= 0 ? cKC : 8] ? row2[cKC >= 0 ? cKC : 8].text : '').trim();
          if (kb && kc) curJ.kunciRows.push({ bk: kb, kc: kc });
        }
        if (curJ) jGroups.push(curJ);
        jGroups.forEach(function (g) {
          if (!g.soalHtml && g.kiri.length === 0 && g.kanan.length === 0) return;
          var jMap = {}, many = false;
          g.kunciRows.forEach(function (kr) {
            var li = g.kiri.findIndex(function (x) { return x.kode.toLowerCase() === kr.bk.toLowerCase(); });
            if (li < 0 && Number(kr.bk) >= 1 && Number(kr.bk) <= g.kiri.length) li = Number(kr.bk) - 1;
            if (li < 0) return;
            var mapped = [];
            kr.kc.split(/[,;\s]+/).filter(Boolean).forEach(function (tk) {
              var low = tk.toLowerCase();
              var ri = g.kanan.findIndex(function (x) { return x.kode.toLowerCase() === low; });
              if (ri < 0 && low.length === 1 && low >= 'a' && low <= 'z') {
                var idxL = low.charCodeAt(0) - 97;
                if (idxL < g.kanan.length) ri = idxL;
              }
              if (ri >= 0 && mapped.indexOf(String(ri)) === -1) mapped.push(String(ri));
            });
            if (mapped.length > 1) many = true;
            if (mapped.length > 0) jMap[String(li)] = mapped;
          });
          items.push({
            jenis: 3,
            soal: g.soalHtml || '(Pertanyaan Menjodohkan)',
            opsi_a: '', opsi_b: '', opsi_c: '', opsi_d: '', opsi_e: '',
            jawaban: JSON.stringify({ model: '1', type: many ? '2' : '1', kiri: g.kiri.map(function (x) { return x.nama; }), kanan: g.kanan.map(function (x) { return x.nama; }), jawaban: jMap })
          });
        });
        return { formatTag: 'Format AKM (.docx)', items: items, warnings: warnings };
      }

      // Layout 3: AKM PG & PG Kompleks
      if (h0.some(function (h) { return h.indexOf('OPSI') !== -1; }) && h0.some(function (h) { return h.indexOf('JAWABAN') !== -1; })) {
        var pNo = h0.findIndex(function (h) { return h === 'NO' || h.indexOf('NO ') === 0; });
        var pS = h0.findIndex(function (h) { return h.indexOf('SOAL') !== -1; });
        var pJ = h0.findIndex(function (h) { return h.indexOf('JENIS') !== -1; });
        var pO = h0.findIndex(function (h) { return h.indexOf('OPSI') !== -1; });
        var pJaw = h0.findIndex(function (h) { return h.indexOf('JAWABAN') !== -1; });
        var pKun = h0.findIndex(function (h) { return h.indexOf('KUNCI') !== -1; });
        var pGroups = [], curP = null;
        for (var r3 = 1; r3 < grid.length; r3++) {
          var row3 = grid[r3];
          var nc = row3[pNo >= 0 ? pNo : 0], sc3 = row3[pS >= 0 ? pS : 1], jc3 = pJ >= 0 ? row3[pJ] : null;
          var nt = nc ? nc.text.trim() : '';
          var sh3 = sc3 ? docCleanQuestionHtml(sc3.html) : '';
          var jv3 = normDocJenis(jc3 ? jc3.text : '', sectionHint === 2 ? 2 : 1) === 2 ? 2 : 1;
          var startsRowspan = nc && !nc.spanned && (!!nt || !!sh3);
          var startsNoSpan = (!nc || !nc.spanned) && (!sc3 || !sc3.spanned) && (!!nt || !!sh3) && (!curP || nt !== curP.noText || (!!sh3 && sh3 !== curP.soalHtml));
          if (!curP || startsRowspan || startsNoSpan) {
            if (curP) pGroups.push(curP);
            curP = { noText: nt, soalHtml: sh3, jenis: jv3, options: [] };
          }
          var rOpsi = (pO >= 0 && row3[pO] ? row3[pO].text : '').trim().toUpperCase().replace(/[^A-Z]/g, '');
          var letter = (rOpsi.length === 1 && rOpsi >= 'A' && rOpsi <= 'Z') ? rOpsi : String.fromCharCode(65 + curP.options.length);
          var optH = pJaw >= 0 && row3[pJaw] ? docCleanOptionHtml(row3[pJaw].html) : '';
          var rKunci = pKun >= 0 && row3[pKun] ? row3[pKun].text : '';
          curP.options.push({ letter: letter, html: optH, marked: isDocKunciMarked(rKunci), kText: rKunci.trim() });
        }
        if (curP) pGroups.push(curP);
        pGroups.forEach(function (g) {
          if (!g.soalHtml && !g.options.some(function (o) { return !!o.html; })) return;
          var qw = [], oMap = {}, marked = [];
          g.options.forEach(function (o) {
            if (o.letter >= 'A' && o.letter <= 'E') {
              oMap[o.letter] = o.html;
              if (o.marked) marked.push(o.letter);
            }
          });
          if (marked.length === 0) {
            var lit = g.options.map(function (o) { return o.kText.toUpperCase(); }).find(function (t) { return /^[A-E](?:\s*,\s*[A-E])*$/.test(t); });
            if (lit) lit.split(/\s*,\s*/).forEach(function (l) { if (marked.indexOf(l) === -1) marked.push(l); });
          }
          if (marked.length === 0) qw.push('Nomor ' + (g.noText || (items.length + 1)) + ': kolom KUNCI belum ditandai (v).');
          warnings.push.apply(warnings, qw);
          items.push({
            jenis: g.jenis,
            soal: g.soalHtml || '(Pertanyaan kosong)',
            opsi_a: oMap['A'] || '', opsi_b: oMap['B'] || '', opsi_c: oMap['C'] || '', opsi_d: oMap['D'] || '', opsi_e: oMap['E'] || '',
            jawaban: g.jenis === 2 ? JSON.stringify(marked.length ? marked : ['A']) : (marked[0] || 'A'),
            warnings: qw.length ? qw : undefined
          });
        });
        return { formatTag: 'Format AKM (.docx)', items: items, warnings: warnings };
      }

      // Layout 4: AKM Isian & Esai
      if (h0.some(function (h) { return h.indexOf('SOAL') !== -1; }) && (h0.some(function (h) { return h.indexOf('JAWABAN') !== -1; }) || h0.some(function (h) { return h.indexOf('JENIS') !== -1; }))) {
        var iS = h0.findIndex(function (h) { return h.indexOf('SOAL') !== -1; });
        var iJ = h0.findIndex(function (h) { return h.indexOf('JENIS') !== -1; });
        var iA = h0.findIndex(function (h) { return h.indexOf('JAWABAN') !== -1 || h.indexOf('KUNCI') !== -1; });
        for (var r4 = 1; r4 < grid.length; r4++) {
          var row4 = grid[r4];
          var sh4 = iS >= 0 && row4[iS] ? docCleanQuestionHtml(row4[iS].html) : '';
          var jw4 = iA >= 0 && row4[iA] ? docStripTagsToText(row4[iA].html) : '';
          if (!sh4 && !jw4) continue;
          var tp4 = normDocJenis(iJ >= 0 && row4[iJ] ? row4[iJ].text : '', sectionHint === 5 ? 5 : 4) === 5 ? 5 : 4;
          items.push({ jenis: tp4, soal: sh4 || '(Pertanyaan kosong)', opsi_a: '', opsi_b: '', opsi_c: '', opsi_d: '', opsi_e: '', jawaban: jw4 });
        }
        return { formatTag: 'Format AKM (.docx)', items: items, warnings: warnings };
      }
      return { formatTag: null, items: [], warnings: [] };
    }

    function stripRtfText(rtf) {
      var out = '', depth = 0, skipDepth = -1, i = 0;
      var skipSet = { fonttbl: 1, colortbl: 1, stylesheet: 1, info: 1, pict: 1, object: 1, header: 1, footer: 1, headerl: 1, headerr: 1, headerf: 1, footerl: 1, footerr: 1, footerf: 1 };
      while (i < rtf.length) {
        var ch = rtf[i];
        if (ch === '{') { depth++; if (rtf.slice(i + 1, i + 3) === '\\*' && skipDepth === -1) skipDepth = depth; i++; continue; }
        if (ch === '}') { if (depth === skipDepth) skipDepth = -1; depth = Math.max(0, depth - 1); i++; continue; }
        if (skipDepth !== -1) { i++; continue; }
        if (ch === '\\') {
          var nxt = rtf[i + 1];
          if (!nxt) break;
          if (nxt === '\\' || nxt === '{' || nxt === '}') { out += nxt; i += 2; continue; }
          if (nxt === "'") { var code = parseInt(rtf.slice(i + 2, i + 4), 16); if (!isNaN(code)) out += String.fromCharCode(code); i += 4; continue; }
          if (nxt === '\r' || nxt === '\n') { out += '\n'; i += 2; continue; }
          var cm = rtf.slice(i + 1).match(/^([a-zA-Z]+)(-?\d+)?[ ]?/);
          if (cm) {
            var w = cm[1].toLowerCase();
            if (skipSet[w]) skipDepth = depth;
            else if (w === 'par' || w === 'line') out += '\n';
            else if (w === 'tab') out += ' ';
            else if (w === 'u' && cm[2]) { var uc = Number(cm[2]); out += String.fromCharCode(uc < 0 ? uc + 65536 : uc); }
            i += 1 + cm[0].length;
            continue;
          }
          i += 2;
          continue;
        }
        if (ch !== '\r' && ch !== '\n') out += ch;
        i++;
      }
      return out;
    }

    function parseNumberedDocText(rawText) {
      var lines = String(rawText || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n').map(function (l) { return l.replace(/\s+$/, ''); });
      var blocks = [], curBlock = null;
      lines.forEach(function (rawLine) {
        var trimmed = rawLine.trim();
        if (!curBlock && /^(cara pengisian|catatan|template dokumen soal|contoh pengisian)/i.test(trimmed)) return;
        var qStart = trimmed.match(/^(?:no\.?|soal(?:\s+no\.?)?)\s*\d{1,3}\s*[\.\):\-]\s*(.+)$/i) || trimmed.match(/^\d{1,3}[\.\)]\s+(.+)$/);
        if (qStart) {
          if (curBlock) blocks.push(curBlock);
          var fl = qStart[1].trim(), tagJ = null;
          var tm = fl.match(/^\[(pg|pilihan\s*ganda|kompleks|pg\s*kompleks|jodohkan|menjodohkan|isian|isian\s*singkat|esai|essay|uraian)\]\s*(.*)$/i);
          if (tm) { tagJ = normDocJenis(tm[1], null); fl = tm[2].trim(); }
          curBlock = { lines: fl ? [fl] : [], tagJenis: tagJ };
        } else if (curBlock) {
          curBlock.lines.push(trimmed);
        }
      });
      if (curBlock) blocks.push(curBlock);
      var items = [];
      blocks.forEach(function (block) {
        var soalLines = [], opts = {}, curOpt = null, rawKunci = '', expJ = block.tagJenis;
        block.lines.forEach(function (line) {
          if (!line) return;
          if (/^(?:pengacakan(?:\s+soal)?|acak\s*soal|acak\s*opsi|gambar|audio|video)(?:\s+(?:soal|opsi\s*[A-Ea-e1-5]))?\s*[:=]/i.test(line)) { curOpt = null; return; }
          var jm = line.match(/^(?:Jenis|Tipe)(?:\s+Soal)?\s*[:=]\s*(.+)$/i);
          if (jm) { expJ = normDocJenis(jm[1], expJ); curOpt = null; return; }
          var km = line.match(/^(?:Kunci(?:\s+Jawaban)?|Jawaban(?:\s+Benar)?)\s*[:=]\s*(.+)$/i);
          if (km) { rawKunci = km[1].trim(); curOpt = null; return; }
          var om = line.match(/^(\*?)\s*([A-Ea-e])[\.\)]\s+(.+)$/);
          if (om) {
            var letter = om[2].toUpperCase(), val = om[3].trim();
            if (/\(\s*kunci\s*\)|\*\s*$/i.test(val)) { val = val.replace(/\(\s*kunci\s*\)|\*\s*$/gi, '').trim(); rawKunci = rawKunci ? (rawKunci + ',' + letter) : letter; }
            else if (om[1] === '*') { rawKunci = rawKunci ? (rawKunci + ',' + letter) : letter; }
            opts[letter] = val; curOpt = letter; return;
          }
          if (curOpt) opts[curOpt] = (opts[curOpt] + ' ' + line).trim();
          else soalLines.push(line);
        });
        var st = soalLines.join('<br />').trim();
        if (!st) return;
        var hasOpts = Object.keys(opts).length >= 2;
        var multi = rawKunci.toUpperCase().split(/[,;\s]+/).filter(function (x) { return /^[A-E]$/.test(x); });
        var j = expJ || (hasOpts ? (multi.length > 1 ? 2 : 1) : 4);
        var jw = j === 1 ? (multi[0] || 'A') : (j === 2 ? JSON.stringify(multi.length ? multi : ['A']) : rawKunci);
        items.push({
          jenis: j, soal: '<p>' + st + '</p>',
          opsi_a: opts['A'] || '', opsi_b: opts['B'] || '', opsi_c: opts['C'] || '', opsi_d: opts['D'] || '', opsi_e: opts['E'] || '',
          jawaban: jw,
          warnings: ((j === 1 || j === 2) && hasOpts && multi.length === 0) ? ['Kunci jawaban tidak terdeteksi, diisi default A.'] : undefined
        });
      });
      return items;
    }

    async function processDocImportFile(file) {
      if (!file) return;
      setDocError('');
      document.getElementById('cbt2DocPreviewWrap').classList.add('hidden');
      document.getElementById('cbt2DocFileLabel').textContent = 'File dipilih: ' + file.name + ' (klik untuk ganti)';
      setDocLoading(true, file.name);
      try {
        var buf = await file.arrayBuffer();
        var u8 = new Uint8Array(buf);
        if (u8.length >= 4 && u8[0] === 0xd0 && u8[1] === 0xcf && u8[2] === 0x11 && u8[3] === 0xe0) {
          throw new Error('File .doc format biner lama tidak dapat dibaca langsung. Silakan buka di Microsoft Word lalu Save As menjadi .docx.');
        }
        var lower = (file.name || '').toLowerCase();
        var head = new TextDecoder('utf-8', { fatal: false }).decode(u8.slice(0, 512)).trimStart();
        var html = '', plain = '';
        if (lower.endsWith('.rtf') || head.indexOf('{\\rtf') === 0) {
          plain = stripRtfText(new TextDecoder('utf-8', { fatal: false }).decode(u8));
        } else if (lower.endsWith('.html') || lower.endsWith('.htm') || /^<!doctype|^<html|^<table|^<body/i.test(head)) {
          html = new TextDecoder('utf-8', { fatal: false }).decode(u8);
          plain = docStripTagsToText(html);
        } else if (lower.endsWith('.txt') || lower.endsWith('.md') || (lower.endsWith('.doc') && !(u8[0] === 80 && u8[1] === 75))) {
          plain = new TextDecoder('utf-8', { fatal: false }).decode(u8);
        } else {
          if (!window.mammoth) throw new Error('Library pembaca dokumen Word (.docx) belum siap.');
          var hRes = await window.mammoth.convertToHtml({ arrayBuffer: buf });
          var tRes = await window.mammoth.extractRawText({ arrayBuffer: buf });
          html = hRes.value || '';
          plain = tRes.value || '';
        }

        var allItems = [], allWarnings = [], formats = {};
        if (html) {
          var parser = new DOMParser();
          var docDom = parser.parseFromString(html, 'text/html');
          docDom.querySelectorAll('table').forEach(function (tbl) {
            if (tbl.parentElement && tbl.parentElement.closest('table')) return;
            var prevTxt = '';
            var cur = tbl.previousElementSibling;
            for (var step = 0; step < 3 && cur; step++) {
              prevTxt = (cur.textContent || '') + ' ' + prevTxt;
              cur = cur.previousElementSibling;
            }
            var parsed = parseDocTableElement(tbl, prevTxt);
            if (parsed.formatTag && parsed.items.length > 0) {
              formats[parsed.formatTag] = 1;
              allItems.push.apply(allItems, parsed.items);
              allWarnings.push.apply(allWarnings, parsed.warnings);
            }
          });
        }
        function extractNumberedFromHtml(rawHtml) {
          var olDepth = 0, counters = [];
          var expanded = String(rawHtml || '')
            .replace(/<script[\s\S]*?<\/script>/gi, '')
            .replace(/<style[\s\S]*?<\/style>/gi, '')
            .replace(/<(\/?)(ol|ul)(\s[^>]*)?>|<(\/?)li(\s[^>]*)?>/gi, function (_m, slashList, listTag, _a, slashLi) {
              if (listTag) {
                if (slashList === '/') { olDepth = Math.max(0, olDepth - 1); counters.pop(); return '\n'; }
                olDepth++; counters.push(0); return '\n';
              }
              if (slashLi === '/') return '\n';
              if (olDepth > 0 && counters.length > 0) {
                counters[counters.length - 1] += 1;
                var cnt = counters[counters.length - 1];
                if (olDepth === 1) return cnt + '. ';
                return String.fromCharCode(64 + Math.min(26, cnt)) + '. ';
              }
              return '\n';
            });
          return docStripTagsToText(expanded);
        }

        if (allItems.length === 0 && plain.trim()) {
          var tItems = parseNumberedDocText(plain);
          if (tItems.length === 0 && html && /<ol\b/i.test(html)) {
            tItems = parseNumberedDocText(extractNumberedFromHtml(html));
          }
          if (tItems.length > 0) {
            formats['Dokumen Teks Bernomor'] = 1;
            allItems.push.apply(allItems, tItems);
          }
        }
        if (allItems.length === 0) {
          throw new Error('Tidak ada butir soal yang terbaca dari dokumen. Pastikan menggunakan Format AKM (.docx), Format PG (.docx), atau format bernomor (1. Soal / A. Opsi / Kunci: A).');
        }

        docState.items = allItems;
        docState.selected = allItems.map(function () { return true; });
        document.getElementById('cbt2DocFormatTag').textContent = Object.keys(formats).join(' + ') || 'Dokumen Soal';
        var wBox = document.getElementById('cbt2DocWarningsBox');
        if (wBox) {
          if (allWarnings.length > 0) {
            wBox.innerHTML = '';
            allWarnings.forEach(function (w) {
              var row = document.createElement('div');
              row.textContent = '\u26A0 ' + w;
              wBox.appendChild(row);
            });
            wBox.classList.remove('hidden');
          } else {
            wBox.classList.add('hidden');
          }
        }
        var pw = document.getElementById('cbt2DocPreviewWrap');
        if (pw) { pw.classList.remove('hidden'); pw.classList.add('flex'); }
        renderDocPreviewList();
      } catch (err) {
        setDocError(err && err.message ? err.message : 'Gagal memproses dokumen.');
      } finally {
        setDocLoading(false);
      }
    }

    var docFileInp = document.getElementById('cbt2DocFileInput');
    var docDrop = document.getElementById('cbt2DocDropzone');
    if (docFileInp) {
      docFileInp.addEventListener('change', function (e) {
        var f = e.target.files && e.target.files[0];
        e.target.value = '';
        if (f) void processDocImportFile(f);
      });
    }
    if (docDrop) {
      docDrop.addEventListener('dragover', function (e) { e.preventDefault(); docDrop.classList.add('border-teal-500', 'bg-teal-50/70'); });
      docDrop.addEventListener('dragleave', function () { docDrop.classList.remove('border-teal-500', 'bg-teal-50/70'); });
      docDrop.addEventListener('drop', function (e) {
        e.preventDefault();
        docDrop.classList.remove('border-teal-500', 'bg-teal-50/70');
        var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (f) void processDocImportFile(f);
      });
    }
    var docToggleAllBtn = document.getElementById('cbt2DocToggleAllBtn');
    if (docToggleAllBtn) {
      docToggleAllBtn.addEventListener('click', function () {
        var all = docState.selected.length > 0 && docState.selected.every(Boolean);
        docState.selected = docState.items.map(function () { return !all; });
        renderDocPreviewList();
      });
    }
    document.querySelectorAll('input[name="doc_import_mode_ui"]').forEach(function (rad) {
      rad.addEventListener('change', function () {
        var mi = document.getElementById('cbt2DocModeInput');
        if (mi) mi.value = rad.value;
      });
    });

    window.cbt2OpenDocImport = function (btn) {
      var raw = btn.getAttribute('data-bank');
      if (!raw) return;
      var bank = JSON.parse(raw);
      docState = { bankId: Number(bank.id_bank || 0), items: [], selected: [] };
      document.getElementById('cbt2DocTargetLabel').textContent = (bank.bank_kode || '-') + ' \u00B7 ' + (bank.bank_nama || '-');
      document.getElementById('cbt2DocBankIdInput').value = String(docState.bankId);
      document.getElementById('cbt2DocItemsJsonInput').value = '[]';
      document.getElementById('cbt2DocSubmitBtn').disabled = true;
      document.getElementById('cbt2DocSubmitLabel').textContent = 'Impor 0 Soal';
      document.getElementById('cbt2DocFileLabel').textContent = 'Pilih atau seret file dokumen (.docx, .rtf, .txt, .html) ke sini';
      document.getElementById('cbt2DocPreviewWrap').classList.add('hidden');
      setDocError('');
      setDocLoading(false);
      var m = document.getElementById('cbt2DocImportModal');
      if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    };
    window.cbt2CloseDocImport = function () {
      var m = document.getElementById('cbt2DocImportModal');
      if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    };
    window.cbt2DownloadFormatAkm = async function () {
      setDocError('');
      var urls = ['public/cbt2/format/format_soal_akm.docx', 'cbt2/format/format_soal_akm.docx', '/api/cbt/format-doc/akm'];
      for (var i = 0; i < urls.length; i++) {
        try {
          var res = await fetch(urls[i]);
          if (!res.ok) continue;
          var ct = (res.headers.get('content-type') || '').toLowerCase();
          if (ct.indexOf('text/html') !== -1) continue;
          var buf = await res.arrayBuffer();
          if (buf.byteLength < 100) continue;
          var blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' });
          var url = URL.createObjectURL(blob);
          var a = document.createElement('a');
          a.href = url;
          a.download = 'format_soal_akm.docx';
          document.body.appendChild(a);
          a.click();
          a.remove();
          setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
          return;
        } catch (e) {}
      }
      setDocError('Gagal mengunduh file format_soal_akm.docx.');
    };

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  })();
</script>
