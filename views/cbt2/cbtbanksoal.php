<?php
declare(strict_types=1);

/**
 * Modul: Bank Soal Ujian CBT 2 (5 Tipe Soal AKM + CRUD Bank & Soal PHP 8.0)
 * File: views/cbt2/cbtbanksoal.php
 */

if (!is_array($cbt2Db['cbt_bank_soal'] ?? null)) {
    $cbt2Db['cbt_bank_soal'] = [];
}
if (!is_array($cbt2Db['cbt_soal'] ?? null)) {
    $cbt2Db['cbt_soal'] = [];
}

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
            $cbt2FlashMsg = 'Bank soal baru berhasil disimpan.';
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
                (string)($cbt2Role ?? 'admin')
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
        $soalId = (int)($_POST['id_soal'] ?? 0);
        $jenis = max(1, min(5, (int)($_POST['jenis'] ?? 1)));
        $soalText = trim((string)($_POST['soal'] ?? ''));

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
            $opsiA = trim((string)($_POST['opsi_a'] ?? ''));
            $opsiB = trim((string)($_POST['opsi_b'] ?? ''));
            $opsiC = trim((string)($_POST['opsi_c'] ?? ''));
            $opsiD = trim((string)($_POST['opsi_d'] ?? ''));
            $opsiE = trim((string)($_POST['opsi_e'] ?? ''));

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
                $cbt2FlashMsg = 'Butir soal baru berhasil ditambahkan ke bank soal.';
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
                (string)($cbt2Role ?? 'admin')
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

$manageBankId = (int)($_GET['bank_id'] ?? 0);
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

// Guru Pembuat diambil khusus dari data Wali Kelas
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
$waliKelasGurus = [];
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
      <div class="flex flex-wrap items-center gap-2" id="cbt2SoalTypeTabs">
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
      <div class="bg-white border border-slate-200 rounded-xl p-5 text-center space-y-2 cbt2-fade-up">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="book-open" class="w-5 h-5"></i>
        </div>
        <h4 class="font-display text-sm font-bold text-slate-900">Belum ada butir soal pada bank ini</h4>
        <p class="text-xs text-slate-500">Klik tombol Buat Soal Baru di kanan atas untuk menambahkan butir soal.</p>
      </div>
    <?php else: ?>
      <div id="cbt2SoalList" class="space-y-3">
        <?php foreach ($bankSoals as $idx => $so):
          $sid = (int)($so['id_soal'] ?? 0);
          $jType = (int)($so['jenis'] ?? 1);
          if ($jType < 1 || $jType > 5) {
              $jType = 1;
          }
          $jm = $jenisMeta[$jType];
          $kompleksKeys = [];
          $jodohParsed = null;
          if ($jType === 2) {
              $dec = json_decode((string)($so['jawaban'] ?? '[]'), true);
              if (is_array($dec)) {
                  $kompleksKeys = array_map(static fn($x): string => strtoupper(trim((string)$x)), $dec);
              }
          } elseif ($jType === 3) {
              $decJ = json_decode((string)($so['jawaban'] ?? '{}'), true);
              if (is_array($decJ)) {
                  $jodohParsed = $decJ;
              }
          }
          $plainSearch = strtolower(trim(
              strip_tags((string)($so['soal'] ?? '')) . ' '
              . strip_tags((string)($so['opsi_a'] ?? '')) . ' '
              . strip_tags((string)($so['opsi_b'] ?? '')) . ' '
              . strip_tags((string)($so['opsi_c'] ?? '')) . ' '
              . strip_tags((string)($so['opsi_d'] ?? '')) . ' '
              . strip_tags((string)($so['opsi_e'] ?? '')) . ' '
              . (string)($so['jawaban'] ?? '')
          ));
          $soalPayloadJson = htmlspecialchars((string)json_encode([
              'id_soal' => $sid,
              'bank_id' => $manageBankId,
              'jenis' => $jType,
              'soal' => (string)($so['soal'] ?? ''),
              'file' => !empty($so['file']) ? (string)$so['file'] : '',
              'opsi_a' => (string)($so['opsi_a'] ?? ''),
              'opsi_b' => (string)($so['opsi_b'] ?? ''),
              'opsi_c' => (string)($so['opsi_c'] ?? ''),
              'opsi_d' => (string)($so['opsi_d'] ?? ''),
              'opsi_e' => (string)($so['opsi_e'] ?? ''),
              'file_a' => !empty($so['file_a']) ? (string)$so['file_a'] : '',
              'file_b' => !empty($so['file_b']) ? (string)$so['file_b'] : '',
              'file_c' => !empty($so['file_c']) ? (string)$so['file_c'] : '',
              'file_d' => !empty($so['file_d']) ? (string)$so['file_d'] : '',
              'file_e' => !empty($so['file_e']) ? (string)$so['file_e'] : '',
              'jawaban' => (string)($so['jawaban'] ?? ''),
              'tampilkan' => (int)($so['tampilkan'] ?? 1),
          ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
          $isSafeImg = static function (?string $u): bool {
              $s = trim((string)$u);
              return $s !== '' && (
                  preg_match('#^data:image/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,#i', $s) === 1
                  || preg_match('#^https?://#i', $s) === 1
                  || str_starts_with($s, '/')
              );
          };
          $stimImg = $isSafeImg($so['file'] ?? null) ? trim((string)$so['file']) : '';
        ?>
          <article class="cbt2-soal-card bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-xs transition-all duration-200 hover:shadow-md cbt2-fade-up"
                   data-jenis="<?= $jType ?>" data-search="<?= e($plainSearch) ?>">
            <div class="px-4 py-2.5 border-b flex items-center justify-between gap-2.5 <?= $jm['header'] ?>">
              <div class="flex items-center gap-2 text-xs">
                <span class="w-6 h-6 rounded-lg bg-gradient-to-br <?= $jm['bar'] ?> text-white font-mono font-bold text-[11px] flex items-center justify-center shadow-xs tabular-nums">
                  <?= $idx + 1 ?>
                </span>
                <span class="font-semibold <?= $jm['text'] ?>"><?= e($jm['label']) ?></span>
                <span class="text-slate-300">·</span>
                <span class="text-slate-500 font-mono tabular-nums">No. <?= (int)($so['nomor_soal'] ?? ($idx + 1)) ?></span>
                <?php if ((int)($so['tampilkan'] ?? 1) === 0): ?>
                  <span class="text-[10px] font-semibold text-rose-600">Disembunyikan</span>
                <?php endif; ?>
              </div>

              <?php if ($cbt2IsStaff): ?>
                <div class="flex items-center gap-1 shrink-0">
                  <button type="button" onclick="cbt2OpenSoalEdit(this)" data-soal="<?= $soalPayloadJson ?>"
                          class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-700 hover:text-teal-700 hover:bg-white/80 inline-flex items-center gap-1 transition-colors cursor-pointer"
                          title="Edit Soal">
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
              <?php if (trim((string)($so['soal'] ?? '')) !== ''): ?>
                <div class="cbt2-math-render text-sm text-slate-900 leading-relaxed whitespace-pre-line"><?= e(strip_tags((string)($so['soal'] ?? ''))) ?></div>
              <?php endif; ?>

              <?php if ($stimImg !== ''): ?>
                <div class="pt-0.5">
                  <img src="<?= e($stimImg) ?>" alt="Gambar soal" class="max-h-56 max-w-full rounded-xl border border-slate-200 object-contain bg-slate-50">
                </div>
              <?php endif; ?>

              <?php
                $populatedOpts = [];
                foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                    $lk = strtolower($opt);
                    $val = trim((string)($so['opsi_' . $lk] ?? ''));
                    $oImg = $isSafeImg($so['file_' . $lk] ?? null) ? trim((string)$so['file_' . $lk]) : '';
                    if ($val !== '' || $oImg !== '') {
                        $populatedOpts[] = ['opt' => $opt, 'val' => $val, 'img' => $oImg];
                    }
                }
              ?>
              <?php if (count($populatedOpts) > 0): ?>
                <div class="space-y-1.5 pt-1">
                  <?php if ($jType >= 3): ?>
                    <div class="text-[11px] font-semibold text-slate-500">Opsi Pendukung (A–E)</div>
                  <?php endif; ?>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700">
                    <?php foreach ($populatedOpts as $po):
                      $isAns = ($jType === 1 && strtoupper(trim((string)($so['jawaban'] ?? ''))) === $po['opt'])
                          || ($jType === 2 && in_array($po['opt'], $kompleksKeys, true));
                    ?>
                      <div class="px-3 py-2 rounded-xl border flex items-start gap-2 transition-colors <?= $isAns ? 'border-emerald-400 bg-gradient-to-r from-emerald-50 to-teal-50/70 font-semibold text-emerald-950' : 'border-slate-200 bg-slate-50/60' ?>">
                        <span class="font-mono font-bold shrink-0 <?= $isAns ? 'text-emerald-700' : 'text-slate-600' ?>"><?= $po['opt'] ?>.</span>
                        <div class="min-w-0 flex-1 space-y-1.5">
                          <?php if ($po['val'] !== ''): ?>
                            <div class="cbt2-math-render leading-relaxed"><?= e(strip_tags($po['val'])) ?></div>
                          <?php endif; ?>
                          <?php if ($po['img'] !== ''): ?>
                            <img src="<?= e($po['img']) ?>" alt="Gambar opsi <?= $po['opt'] ?>" class="max-h-32 max-w-full rounded-lg border border-slate-200 object-contain bg-white">
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <?php if ($jType === 3 && is_array($jodohParsed)):
                $kiriArr = is_array($jodohParsed['kiri'] ?? null) ? $jodohParsed['kiri'] : [];
                $kananArr = is_array($jodohParsed['kanan'] ?? null) ? $jodohParsed['kanan'] : [];
                $jAnsMap = is_array($jodohParsed['jawaban'] ?? null) ? $jodohParsed['jawaban'] : [];
              ?>
                <div class="text-xs text-slate-700 bg-amber-50/60 border border-amber-200/70 px-3.5 py-2.5 rounded-xl space-y-1.5">
                  <?php if (count($kiriArr) > 0): ?>
                    <?php foreach ($kiriArr as $kIdx => $kLabel):
                      $pairIdxs = is_array($jAnsMap[(string)$kIdx] ?? null) ? $jAnsMap[(string)$kIdx] : [];
                      $pairNames = [];
                      foreach ($pairIdxs as $rIdx) {
                          if (isset($kananArr[(int)$rIdx])) {
                              $pairNames[] = (string)$kananArr[(int)$rIdx];
                          }
                      }
                    ?>
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="cbt2-math-render font-medium text-slate-900"><?= e((string)$kLabel) ?></span>
                        <span class="text-amber-500 font-bold">&rarr;</span>
                        <span class="cbt2-math-render font-semibold text-amber-900"><?= e(count($pairNames) > 0 ? implode(', ', $pairNames) : '-') ?></span>
                      </div>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <?php foreach ($jAnsMap as $kLabel => $vals): ?>
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="cbt2-math-render font-medium text-slate-900"><?= e((string)$kLabel) ?></span>
                        <span class="text-amber-500 font-bold">&rarr;</span>
                        <span class="cbt2-math-render font-semibold text-amber-900"><?= e(is_array($vals) ? implode(', ', array_map('strval', $vals)) : (string)$vals) ?></span>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              <?php elseif ($jType === 4 || $jType === 5): ?>
                <div class="cbt2-math-render text-xs text-emerald-900 bg-emerald-50/70 border border-emerald-200/70 px-3.5 py-2 rounded-xl">
                  <span class="font-semibold">Kunci:</span> <?= e((string)($so['jawaban'] ?? '-')) ?>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div id="cbt2SoalNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-5 text-center space-y-2">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-cyan-500 text-white flex items-center justify-center mx-auto shadow-sm">
          <i data-lucide="book-open" class="w-5 h-5"></i>
        </div>
        <h4 class="font-display text-sm font-bold text-slate-900">Tidak ada soal yang cocok dengan filter</h4>
        <p class="text-xs text-slate-500">Coba ubah kata kunci pencarian atau pilih tab Semua.</p>
      </div>
    <?php endif; ?>

    <?php if ($cbt2IsStaff): ?>
      <!-- Modal Tambah / Edit Butir Soal (5 Tipe AKM + Gambar + Opsi A-E + Rumus Matematika) -->
      <div id="cbt2SoalModal" class="<?= $editingSoal !== null ? 'flex' : 'hidden' ?> fixed inset-0 bg-slate-900/55 backdrop-blur-xs z-50 items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-3xl w-full max-h-[92vh] flex flex-col overflow-hidden shadow-xl my-auto cbt2-fade-up">
          <div class="px-6 py-4 bg-gradient-to-r from-teal-600 to-indigo-600 text-white flex items-center justify-between shrink-0">
            <h3 class="font-display text-base font-bold" id="cbt2SoalModalTitle">
              <?= $editingSoal !== null ? 'Edit Butir Soal' : 'Tambah Butir Soal (5 Tipe AKM)' ?>
            </h3>
            <button type="button" onclick="cbt2CloseSoalModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <form method="post" action="index.php?menu=ujian-cbt-2-cbtbanksoal&bank_id=<?= $manageBankId ?>" class="p-4 sm:p-5 space-y-4 overflow-y-auto" id="cbt2SoalForm">
            <input type="hidden" name="cbt2_action" value="save_soal">
            <input type="hidden" name="bank_id" value="<?= $manageBankId ?>">
            <input type="hidden" name="id_soal" id="cbt2SoalIdInput" value="<?= (int)($editingSoal['id_soal'] ?? 0) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Soal</label>
                <select name="jenis" id="cbt2SoalJenisSelect" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
                  <?php $editJenis = (int)($editingSoal['jenis'] ?? 1); ?>
                  <option value="1"<?= $editJenis === 1 ? ' selected' : '' ?>>1. Pilihan Ganda</option>
                  <option value="2"<?= $editJenis === 2 ? ' selected' : '' ?>>2. Pilihan Ganda Kompleks (Multi Jawaban)</option>
                  <option value="3"<?= $editJenis === 3 ? ' selected' : '' ?>>3. Menjodohkan</option>
                  <option value="4"<?= $editJenis === 4 ? ' selected' : '' ?>>4. Isian Singkat</option>
                  <option value="5"<?= $editJenis === 5 ? ' selected' : '' ?>>5. Uraian / Esai</option>
                </select>
              </div>
              <div class="pb-1.5">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                  <input type="checkbox" name="tampilkan" id="cbt2SoalTampilCheck" value="1"<?= ((int)($editingSoal['tampilkan'] ?? 1) === 1) ? ' checked' : '' ?> class="rounded border-slate-300 text-teal-600">
                  <span>Tampilkan soal saat ujian</span>
                </label>
              </div>
            </div>

            <!-- Pertanyaan + Rumus Matematika -->
            <div class="space-y-1.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-slate-700">Pertanyaan / Stimulus Soal</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2SoalTextInput'), 'Pertanyaan Soal', 'cbt2SoalPreview')"
                        class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-semibold inline-flex items-center gap-1 cursor-pointer">
                  <span class="font-mono font-bold">&Sigma;</span> Sisipkan Rumus Matematika
                </button>
              </div>
              <textarea name="soal" id="cbt2SoalTextInput" rows="3" placeholder="Tuliskan pertanyaan atau gunakan tombol &Sigma; untuk rumus ($x^2 + y^2 = r^2$)..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"><?= e((string)($editingSoal['soal'] ?? '')) ?></textarea>
              <div id="cbt2SoalPreviewWrap" class="hidden px-3 py-2 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-[10px] font-semibold text-slate-500 mb-1">Pratinjau Equation</div>
                <div id="cbt2SoalPreview" class="text-sm text-slate-900 leading-relaxed whitespace-pre-line"></div>
              </div>
            </div>

            <!-- Gambar Stimulus Soal (Semua Kategori) -->
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="text-xs font-semibold text-slate-700">Gambar Soal (Opsional — Semua Kategori)</label>
                <div class="flex items-center gap-2">
                  <label class="px-2.5 py-1 rounded-lg bg-white hover:bg-teal-50 border border-slate-300 hover:border-teal-400 text-slate-700 hover:text-teal-700 text-[11px] font-semibold cursor-pointer">
                    Unggah Gambar
                    <input type="file" accept="image/*" class="hidden" onchange="cbt2HandleImageUpload(this, 'cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')">
                  </label>
                  <button type="button" id="cbt2SoalFileRemoveBtn" onclick="cbt2ClearImageField('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')" class="hidden px-2 py-1 rounded-lg text-[11px] font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                </div>
              </div>
              <input type="text" name="file" id="cbt2SoalFileInput" value="<?= e((string)($editingSoal['file'] ?? '')) ?>" placeholder="Atau tempel URL gambar (https://...) atau unggah file (maks. 3 MB)"
                     oninput="cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview')"
                     class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-teal-500 outline-none">
              <div id="cbt2SoalFilePreviewWrap" class="<?= !empty($editingSoal['file']) ? '' : 'hidden' ?>">
                <img id="cbt2SoalFilePreview" src="<?= e((string)($editingSoal['file'] ?? '')) ?>" alt="Pratinjau gambar soal" class="max-h-44 max-w-full rounded-lg border border-slate-200 object-contain bg-white">
              </div>
              <p id="cbt2ImgUploadErr" class="hidden text-[11px] text-rose-600 font-medium"></p>
            </div>

            <!-- Options A-E + Gambar + Rumus (Tersedia di Semua Kategori 1-5) -->
            <div id="cbt2ModalOpsiWrap" class="space-y-2">
              <div class="text-xs font-semibold text-slate-700" id="cbt2ModalOpsiLabel">Opsi Pilihan A–E &amp; Kunci Jawaban</div>
              <?php
                $curPgKey = $editJenis === 1 ? strtoupper(trim((string)($editingSoal['jawaban'] ?? 'A'))) : 'A';
                $curKompKeys = $editJenis === 2 ? (json_decode((string)($editingSoal['jawaban'] ?? '["A"]'), true) ?: ['A']) : ['A'];
                $curKompUpper = array_map(static fn($x): string => strtoupper(trim((string)$x)), is_array($curKompKeys) ? $curKompKeys : ['A']);
                foreach (['a', 'b', 'c', 'd', 'e'] as $ok):
                  $L = strtoupper($ok);
                  $optImgVal = (string)($editingSoal['file_' . $ok] ?? '');
              ?>
                <div class="p-2.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2">
                  <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    <input type="radio" name="jawaban_pg" value="<?= $L ?>" id="cbt2PgRadio<?= $L ?>" class="cbt2-pg-radio shrink-0"<?= $curPgKey === $L ? ' checked' : '' ?>>
                    <input type="checkbox" name="jawaban_kompleks[]" value="<?= $L ?>" id="cbt2KompCheck<?= $L ?>" class="cbt2-komp-check hidden shrink-0"<?= in_array($L, $curKompUpper, true) ? ' checked' : '' ?>>
                    <span class="w-6 text-xs font-mono font-bold shrink-0"><?= $L ?>.</span>
                    <input type="text" name="opsi_<?= $ok ?>" id="cbt2OpsiInput<?= $L ?>" value="<?= e((string)($editingSoal['opsi_' . $ok] ?? '')) ?>"
                           placeholder="Opsi <?= $L ?> (mendukung rumus $...$)"
                           oninput="cbt2UpdatePreview('cbt2OpsiInput<?= $L ?>', 'cbt2OpsiPreview<?= $L ?>', 'cbt2OpsiPreview<?= $L ?>Wrap')"
                           class="flex-1 min-w-[160px] px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-teal-500 outline-none">
                    <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2OpsiInput<?= $L ?>'), 'Opsi <?= $L ?>', 'cbt2OpsiPreview<?= $L ?>')"
                            class="px-2 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-semibold shrink-0 cursor-pointer" title="Sisipkan rumus ke Opsi <?= $L ?>">
                      &Sigma;
                    </button>
                    <label class="px-2 py-1.5 rounded-lg bg-white hover:bg-teal-50 border border-slate-300 hover:border-teal-400 text-slate-700 hover:text-teal-700 text-[11px] font-semibold shrink-0 cursor-pointer">
                      Gambar
                      <input type="file" accept="image/*" class="hidden" onchange="cbt2HandleImageUpload(this, 'cbt2OpsiFileInput<?= $L ?>', 'cbt2OpsiFileWrap<?= $L ?>', 'cbt2OpsiFilePreview<?= $L ?>')">
                    </label>
                    <input type="hidden" name="file_<?= $ok ?>" id="cbt2OpsiFileInput<?= $L ?>" value="<?= e($optImgVal) ?>">
                  </div>
                  <div id="cbt2OpsiPreview<?= $L ?>Wrap" class="hidden pl-6 px-2 py-1 rounded-lg bg-white border border-slate-200 text-xs text-slate-800">
                    <div id="cbt2OpsiPreview<?= $L ?>"></div>
                  </div>
                  <div id="cbt2OpsiFileWrap<?= $L ?>" class="<?= $optImgVal !== '' ? 'flex' : 'hidden' ?> items-center gap-2 pl-6">
                    <img id="cbt2OpsiFilePreview<?= $L ?>" src="<?= e($optImgVal) ?>" alt="Gambar opsi <?= $L ?>" class="max-h-24 rounded-lg border border-slate-200 object-contain bg-white">
                    <button type="button" onclick="cbt2ClearImageField('cbt2OpsiFileInput<?= $L ?>', 'cbt2OpsiFileWrap<?= $L ?>', 'cbt2OpsiFilePreview<?= $L ?>')" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Gambar</button>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Menjodohkan for Jenis 3 -->
            <div id="cbt2ModalJodohWrap" class="hidden p-3.5 bg-amber-50/60 border border-amber-200 rounded-xl space-y-2">
              <div class="text-xs font-semibold text-amber-900">Pasangan Pernyataan (Kiri &harr; Kanan)</div>
              <div id="cbt2JodohRows" class="space-y-2">
                <?php
                  $jRows = [['Pernyataan 1', 'Pasangan A'], ['Pernyataan 2', 'Pasangan B']];
                  if ($editingSoal !== null && $editJenis === 3) {
                      $jd = json_decode((string)($editingSoal['jawaban'] ?? '{}'), true);
                      if (is_array($jd) && is_array($jd['kiri'] ?? null) && count($jd['kiri']) > 0) {
                          $jRows = [];
                          $jMapEd = is_array($jd['jawaban'] ?? null) ? $jd['jawaban'] : [];
                          $kEd = $jd['kiri'];
                          $knEd = is_array($jd['kanan'] ?? null) ? $jd['kanan'] : [];
                          foreach ($kEd as $iK => $vK) {
                              $rIdx = (int)($jMapEd[(string)$iK][0] ?? $iK);
                              $jRows[] = [(string)$vK, (string)($knEd[$rIdx] ?? '')];
                          }
                      } elseif (is_array($jd) && is_array($jd['jawaban'] ?? null) && count($jd['jawaban']) > 0) {
                          $jRows = [];
                          foreach ($jd['jawaban'] as $kK => $vK) {
                              $jRows[] = [(string)$kK, is_array($vK) ? (string)($vK[0] ?? '') : (string)$vK];
                          }
                      }
                  }
                  foreach ($jRows as $jr):
                ?>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div class="flex items-center gap-1">
                      <input type="text" name="jodoh_left[]" value="<?= e($jr[0]) ?>" placeholder="Pernyataan Kiri" class="flex-1 min-w-0 px-2.5 py-1.5 text-xs bg-white border border-amber-200 rounded-lg">
                      <button type="button" onclick="cbt2OpenMathModal(this.previousElementSibling, 'Pernyataan Kiri', null)" class="px-2 py-1.5 rounded-lg bg-white border border-amber-200 text-indigo-700 text-[11px] font-bold cursor-pointer" title="Sisipkan rumus">&Sigma;</button>
                    </div>
                    <div class="flex items-center gap-1">
                      <input type="text" name="jodoh_right[]" value="<?= e($jr[1]) ?>" placeholder="Pasangan Kanan" class="flex-1 min-w-0 px-2.5 py-1.5 text-xs bg-white border border-amber-200 rounded-lg">
                      <button type="button" onclick="cbt2OpenMathModal(this.previousElementSibling, 'Pasangan Kanan', null)" class="px-2 py-1.5 rounded-lg bg-white border border-amber-200 text-indigo-700 text-[11px] font-bold cursor-pointer" title="Sisipkan rumus">&Sigma;</button>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <button type="button" id="cbt2AddJodohRowBtn" class="text-xs text-amber-800 hover:text-amber-950 font-semibold cursor-pointer">+ Tambah Baris Pasangan</button>
            </div>

            <!-- Isian Singkat / Esai for Jenis 4 & 5 -->
            <div id="cbt2ModalIsianWrap" class="hidden space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-slate-700">Kunci Jawaban Singkat (Auto-grade)</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2IsianInput'), 'Kunci Jawaban Singkat', 'cbt2IsianPreview')" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-semibold cursor-pointer">&Sigma; Rumus</button>
              </div>
              <input type="text" name="jawaban_isian" id="cbt2IsianInput" value="<?= $editJenis === 4 ? e((string)($editingSoal['jawaban'] ?? '')) : '' ?>" oninput="cbt2UpdatePreview('cbt2IsianInput', 'cbt2IsianPreview', 'cbt2IsianPreviewWrap')" placeholder="Tuliskan kunci jawaban singkat..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none">
              <div id="cbt2IsianPreviewWrap" class="hidden px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900"><div id="cbt2IsianPreview"></div></div>
            </div>

            <div id="cbt2ModalEsaiWrap" class="hidden space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <label class="block text-xs font-semibold text-slate-700">Pedoman Jawaban Esai</label>
                <button type="button" onclick="cbt2OpenMathModal(document.getElementById('cbt2EsaiInput'), 'Pedoman Jawaban Esai', 'cbt2EsaiPreview')" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-semibold cursor-pointer">&Sigma; Rumus</button>
              </div>
              <textarea name="jawaban_esai" id="cbt2EsaiInput" rows="2" oninput="cbt2UpdatePreview('cbt2EsaiInput', 'cbt2EsaiPreview', 'cbt2EsaiPreviewWrap')" placeholder="Tuliskan pedoman koreksi jawaban esai..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-teal-500 outline-none"><?= $editJenis === 5 ? e((string)($editingSoal['jawaban'] ?? '')) : '' ?></textarea>
              <div id="cbt2EsaiPreviewWrap" class="hidden px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900"><div id="cbt2EsaiPreview"></div></div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
              <button type="button" onclick="cbt2CloseSoalModal()" class="px-4 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
              <button type="submit" class="px-4 py-2 text-xs font-bold bg-gradient-to-r from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700 text-white rounded-xl shadow-sm cursor-pointer">Simpan Soal</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal Editor Rumus Matematika (KaTeX) -->
      <div id="cbt2MathModal" class="hidden fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-[2px] items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-xl w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
          <div class="px-5 py-3.5 bg-gradient-to-r from-indigo-600 to-teal-600 text-white flex items-center justify-between shrink-0">
            <div>
              <h4 class="font-display text-sm font-bold flex items-center gap-2"><span class="font-mono text-base">&Sigma;</span> Editor Rumus Matematika (Equation)</h4>
              <p class="text-[11px] text-indigo-100" id="cbt2MathTargetLabel">Target: Pertanyaan Soal</p>
            </div>
            <button type="button" onclick="cbt2CloseMathModal()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white cursor-pointer">
              <i data-lucide="x" class="w-4 h-4"></i>
            </button>
          </div>
          <div class="p-4 space-y-3 overflow-y-auto">
            <div class="space-y-1.5">
              <div class="text-[11px] font-semibold text-slate-600">Pilih Cepat Simbol &amp; Rumus:</div>
              <div class="flex flex-wrap gap-1.5" id="cbt2MathPresets"></div>
            </div>
            <div>
              <div class="flex items-center justify-between gap-2 mb-1">
                <label class="text-xs font-semibold text-slate-700">Kode Rumus (LaTeX)</label>
                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 cursor-pointer">
                  <input type="checkbox" id="cbt2MathDisplayToggle" class="rounded text-indigo-600">
                  <span>Mode baris penuh ($$...$$)</span>
                </label>
              </div>
              <textarea id="cbt2MathLatexInput" rows="2" placeholder="Contoh: \frac{-b \pm \sqrt{b^2 - 4ac}}{2a}" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-xl focus:border-indigo-500 outline-none"></textarea>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 min-h-[64px] flex items-center justify-center">
              <div id="cbt2MathLivePreview" class="text-base text-slate-900 overflow-x-auto max-w-full"></div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
              <button type="button" onclick="cbt2CloseMathModal()" class="px-3.5 py-2 text-xs font-medium border border-slate-200 hover:bg-slate-50 rounded-xl cursor-pointer">Batal</button>
              <button type="button" onclick="cbt2InsertMathFromModal()" class="px-4 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl cursor-pointer">Sisipkan ke Soal</button>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <script>
      (function () {
        var mathRegex = /\$\$([\s\S]+?)\$\$|\\\[([\s\S]+?)\\\]|\\\(([\s\S]+?)\\\)|\$([^\$\n]+?)\$/g;
        var mathDetectRegex = /\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$[^\$\n]+?\$/;

        function renderMathTextToFragment(text) {
          var frag = document.createDocumentFragment();
          var src = String(text || '');
          mathRegex.lastIndex = 0;
          var last = 0;
          var m;
          while ((m = mathRegex.exec(src)) !== null) {
            if (m.index > last) {
              frag.appendChild(document.createTextNode(src.slice(last, m.index)));
            }
            var isDisplay = m[1] !== undefined || m[2] !== undefined;
            var expr = (m[1] !== undefined ? m[1] : (m[2] !== undefined ? m[2] : (m[3] !== undefined ? m[3] : m[4]))) || '';
            if (window.katex && typeof window.katex.renderToString === 'function') {
              var el = document.createElement(isDisplay ? 'div' : 'span');
              el.className = isDisplay ? 'my-1 overflow-x-auto text-center' : 'inline-block align-middle';
              try {
                el.innerHTML = window.katex.renderToString(expr.trim(), {
                  displayMode: isDisplay,
                  throwOnError: false,
                  trust: false
                });
              } catch (e) {
                el.textContent = m[0];
              }
              frag.appendChild(el);
            } else {
              frag.appendChild(document.createTextNode(m[0]));
            }
            last = mathRegex.lastIndex;
          }
          if (last < src.length) {
            frag.appendChild(document.createTextNode(src.slice(last)));
          }
          return frag;
        }

        function renderMathInEl(root) {
          if (!root || !window.katex || typeof window.katex.renderToString !== 'function') return;
          var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
          var nodes = [];
          var n;
          while ((n = walker.nextNode())) {
            if (!n.nodeValue || !mathDetectRegex.test(n.nodeValue)) continue;
            var p = n.parentElement;
            if (p && (p.closest('.katex') || p.tagName === 'SCRIPT' || p.tagName === 'STYLE' || p.tagName === 'TEXTAREA')) continue;
            nodes.push(n);
          }
          nodes.forEach(function (tn) {
            var frag = renderMathTextToFragment(tn.nodeValue || '');
            if (tn.parentNode) tn.parentNode.replaceChild(frag, tn);
          });
        }

        function renderAllBankMath() {
          document.querySelectorAll('.cbt2-math-render').forEach(renderMathInEl);
        }
        renderAllBankMath();
        window.addEventListener('load', renderAllBankMath);

        window.cbt2UpdatePreview = function (inputId, previewId, wrapId) {
          var inp = document.getElementById(inputId);
          var prev = document.getElementById(previewId);
          var wrap = document.getElementById(wrapId);
          if (!inp || !prev || !wrap) return;
          var val = inp.value || '';
          var hasMath = mathDetectRegex.test(val);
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

        // Image upload & preview helpers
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
            if (wrap.id.indexOf('OpsiFileWrap') !== -1) wrap.classList.add('flex');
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
            if (errEl) { errEl.textContent = 'File harus berupa gambar (PNG, JPG, WebP, GIF).'; errEl.classList.remove('hidden'); }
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

        // Math Equation Modal
        var activeMathInput = null;
        var activeMathPreviewId = null;
        var mathPresets = [
          { label: 'Pecahan', tex: '\\frac{a}{b}' },
          { label: 'Pangkat', tex: 'x^{2}' },
          { label: 'Indeks', tex: 'x_{1}' },
          { label: 'Akar', tex: '\\sqrt{x}' },
          { label: 'Akar n', tex: '\\sqrt[3]{x}' },
          { label: 'Kuadratik', tex: '\\frac{-b \\pm \\sqrt{b^2-4ac}}{2a}' },
          { label: 'Sigma', tex: '\\sum_{i=1}^{n} i' },
          { label: 'Integral', tex: '\\int_{a}^{b} f(x)\\,dx' },
          { label: 'Limit', tex: '\\lim_{x \\to 0} \\frac{\\sin x}{x}' },
          { label: 'Pi / Sudut', tex: '\\pi, \\theta, \\alpha, \\beta' },
          { label: 'Perbandingan', tex: '\\le, \\ge, \\neq, \\approx' },
          { label: 'Kali / Bagi', tex: '\\times, \\div, \\pm' },
          { label: 'Matriks 2x2', tex: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}' },
          { label: 'Logaritma', tex: '\\log_{a}(b)' }
        ];
        var presetBox = document.getElementById('cbt2MathPresets');
        var mathLatexInput = document.getElementById('cbt2MathLatexInput');
        var mathLivePreview = document.getElementById('cbt2MathLivePreview');
        var mathDisplayToggle = document.getElementById('cbt2MathDisplayToggle');

        function refreshMathModalPreview() {
          if (!mathLivePreview || !mathLatexInput) return;
          var tex = mathLatexInput.value.trim();
          var isDisplay = !!(mathDisplayToggle && mathDisplayToggle.checked);
          if (!tex) {
            mathLivePreview.innerHTML = '<span class="text-xs text-slate-400">Ketik atau pilih rumus di atas...</span>';
            return;
          }
          if (window.katex && typeof window.katex.renderToString === 'function') {
            try {
              mathLivePreview.innerHTML = window.katex.renderToString(tex, {
                displayMode: isDisplay,
                throwOnError: false,
                trust: false
              });
              return;
            } catch (e) {}
          }
          mathLivePreview.textContent = (isDisplay ? '$$' : '$') + tex + (isDisplay ? '$$' : '$');
        }

        if (presetBox) {
          mathPresets.forEach(function (pr) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = pr.label;
            b.className = 'px-2 py-1 rounded-lg bg-slate-100 hover:bg-indigo-100 hover:text-indigo-800 text-slate-700 text-[11px] font-medium border border-slate-200 cursor-pointer';
            b.addEventListener('click', function () {
              if (!mathLatexInput) return;
              mathLatexInput.value = pr.tex;
              refreshMathModalPreview();
              mathLatexInput.focus();
            });
            presetBox.appendChild(b);
          });
        }
        if (mathLatexInput) mathLatexInput.addEventListener('input', refreshMathModalPreview);
        if (mathDisplayToggle) mathDisplayToggle.addEventListener('change', refreshMathModalPreview);

        window.cbt2OpenMathModal = function (targetInput, label, previewId) {
          activeMathInput = targetInput;
          activeMathPreviewId = previewId || null;
          var m = document.getElementById('cbt2MathModal');
          var lbl = document.getElementById('cbt2MathTargetLabel');
          if (lbl) lbl.textContent = 'Target: ' + (label || 'Teks Soal');
          if (mathLatexInput) mathLatexInput.value = '';
          if (mathDisplayToggle) mathDisplayToggle.checked = false;
          refreshMathModalPreview();
          if (m) {
            m.classList.remove('hidden');
            m.classList.add('flex');
          }
          setTimeout(function () { if (mathLatexInput) mathLatexInput.focus(); }, 60);
        };
        window.cbt2CloseMathModal = function () {
          var m = document.getElementById('cbt2MathModal');
          if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
          }
        };
        window.cbt2InsertMathFromModal = function () {
          var tex = mathLatexInput ? mathLatexInput.value.trim() : '';
          if (!tex || !activeMathInput) {
            window.cbt2CloseMathModal();
            return;
          }
          var isDisplay = !!(mathDisplayToggle && mathDisplayToggle.checked);
          var token = isDisplay ? ('$$' + tex + '$$') : ('$' + tex + '$');
          var cur = activeMathInput.value || '';
          var start = typeof activeMathInput.selectionStart === 'number' ? activeMathInput.selectionStart : cur.length;
          var end = typeof activeMathInput.selectionEnd === 'number' ? activeMathInput.selectionEnd : cur.length;
          activeMathInput.value = cur.slice(0, start) + token + cur.slice(end);
          activeMathInput.dispatchEvent(new Event('input', { bubbles: true }));
          if (activeMathPreviewId) {
            var wrapId = activeMathPreviewId + 'Wrap';
            window.cbt2UpdatePreview(activeMathInput.id, activeMathPreviewId, wrapId);
          }
          window.cbt2CloseMathModal();
        };

        var activeType = 0;
        var searchInput = document.getElementById('cbt2SoalSearchInput');
        var searchClear = document.getElementById('cbt2SoalSearchClear');
        var tabs = document.querySelectorAll('.cbt2-type-tab');
        var cards = document.querySelectorAll('.cbt2-soal-card');
        var visibleCountEl = document.getElementById('cbt2SoalVisibleCount');
        var noMatchEl = document.getElementById('cbt2SoalNoMatch');

        function applySoalFilters() {
          var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
          if (searchClear) searchClear.classList.toggle('hidden', q === '');
          var visible = 0;
          cards.forEach(function (card) {
            var j = Number(card.getAttribute('data-jenis') || 1);
            var hay = card.getAttribute('data-search') || '';
            var matchType = (activeType === 0 || j === activeType);
            var matchQuery = (!q || hay.indexOf(q) !== -1);
            var show = matchType && matchQuery;
            card.classList.toggle('hidden', !show);
            if (show) visible++;
          });
          if (visibleCountEl) visibleCountEl.textContent = String(visible);
          if (noMatchEl) noMatchEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
        }

        tabs.forEach(function (btn) {
          btn.addEventListener('click', function () {
            activeType = Number(btn.getAttribute('data-type') || 0);
            tabs.forEach(function (b) {
              var t = Number(b.getAttribute('data-type') || 0);
              var isSel = (t === activeType);
              var grad = b.getAttribute('data-active-grad') || '';
              var dot = b.querySelector('.cbt2-tab-dot');
              var dotColor = b.getAttribute('data-dot') || '';
              b.className = 'cbt2-type-tab px-3 py-1.5 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 cursor-pointer ' +
                (isSel
                  ? (t === 0 ? 'bg-slate-900 text-white shadow-sm' : ('bg-gradient-to-r ' + grad + ' text-white shadow-sm'))
                  : 'bg-slate-100 text-slate-700 hover:bg-slate-200');
              if (dot) {
                dot.className = 'cbt2-tab-dot w-2 h-2 rounded-full ' + (isSel ? 'bg-white' : dotColor);
              }
            });
            applySoalFilters();
          });
        });

        if (searchInput) searchInput.addEventListener('input', applySoalFilters);
        if (searchClear) {
          searchClear.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            applySoalFilters();
          });
        }

        var jenisSelect = document.getElementById('cbt2SoalJenisSelect');
        function syncModalJenisFields() {
          if (!jenisSelect) return;
          var v = Number(jenisSelect.value || 1);
          var opsiWrap = document.getElementById('cbt2ModalOpsiWrap');
          var opsiLabel = document.getElementById('cbt2ModalOpsiLabel');
          var jodohWrap = document.getElementById('cbt2ModalJodohWrap');
          var isianWrap = document.getElementById('cbt2ModalIsianWrap');
          var esaiWrap = document.getElementById('cbt2ModalEsaiWrap');
          // Opsi A-E + gambar tersedia untuk semua kategori 1-5
          if (opsiWrap) opsiWrap.classList.remove('hidden');
          if (opsiLabel) {
            if (v === 1) opsiLabel.textContent = 'Opsi Pilihan A–E & Kunci Jawaban (Pilih 1 Radio)';
            else if (v === 2) opsiLabel.textContent = 'Opsi Pilihan A–E & Jawaban Benar (Centang Minimal 1)';
            else opsiLabel.textContent = 'Opsi Pendukung A–E & Gambar (Opsional)';
          }
          document.querySelectorAll('.cbt2-pg-radio').forEach(function (el) {
            el.classList.toggle('hidden', v !== 1);
          });
          document.querySelectorAll('.cbt2-komp-check').forEach(function (el) {
            el.classList.toggle('hidden', v !== 2);
          });
          if (jodohWrap) jodohWrap.classList.toggle('hidden', v !== 3);
          if (isianWrap) isianWrap.classList.toggle('hidden', v !== 4);
          if (esaiWrap) esaiWrap.classList.toggle('hidden', v !== 5);
        }
        if (jenisSelect) {
          jenisSelect.addEventListener('change', syncModalJenisFields);
          syncModalJenisFields();
        }

        function createJodohRowEl(leftVal, rightVal) {
          var row = document.createElement('div');
          row.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2';
          function makeSide(name, val, ph, lbl) {
            var wrap = document.createElement('div');
            wrap.className = 'flex items-center gap-1';
            var inp = document.createElement('input');
            inp.type = 'text';
            inp.name = name;
            inp.value = val || '';
            inp.placeholder = ph;
            inp.className = 'flex-1 min-w-0 px-2.5 py-1.5 text-xs bg-white border border-amber-200 rounded-lg';
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'px-2 py-1.5 rounded-lg bg-white border border-amber-200 text-indigo-700 text-[11px] font-bold cursor-pointer';
            btn.title = 'Sisipkan rumus';
            btn.textContent = 'Σ';
            btn.addEventListener('click', function () {
              window.cbt2OpenMathModal(inp, lbl, null);
            });
            wrap.appendChild(inp);
            wrap.appendChild(btn);
            return wrap;
          }
          row.appendChild(makeSide('jodoh_left[]', leftVal, 'Pernyataan Kiri', 'Pernyataan Kiri'));
          row.appendChild(makeSide('jodoh_right[]', rightVal, 'Pasangan Kanan', 'Pasangan Kanan'));
          return row;
        }

        function setJodohRows(pairs) {
          var box = document.getElementById('cbt2JodohRows');
          if (!box) return;
          box.innerHTML = '';
          pairs.forEach(function (p) {
            box.appendChild(createJodohRowEl(p[0], p[1]));
          });
        }

        var addJodohBtn = document.getElementById('cbt2AddJodohRowBtn');
        if (addJodohBtn) {
          addJodohBtn.addEventListener('click', function () {
            var box = document.getElementById('cbt2JodohRows');
            if (!box) return;
            var n = box.children.length + 1;
            box.appendChild(createJodohRowEl('Pernyataan ' + n, 'Pasangan ' + n));
          });
        }

        function syncAllModalPreviews() {
          window.cbt2UpdatePreview('cbt2SoalTextInput', 'cbt2SoalPreview', 'cbt2SoalPreviewWrap');
          window.cbt2SyncImagePreview('cbt2SoalFileInput', 'cbt2SoalFilePreviewWrap', 'cbt2SoalFilePreview');
          ['A', 'B', 'C', 'D', 'E'].forEach(function (L) {
            window.cbt2UpdatePreview('cbt2OpsiInput' + L, 'cbt2OpsiPreview' + L, 'cbt2OpsiPreview' + L + 'Wrap');
            window.cbt2SyncImagePreview('cbt2OpsiFileInput' + L, 'cbt2OpsiFileWrap' + L, 'cbt2OpsiFilePreview' + L);
          });
          window.cbt2UpdatePreview('cbt2IsianInput', 'cbt2IsianPreview', 'cbt2IsianPreviewWrap');
          window.cbt2UpdatePreview('cbt2EsaiInput', 'cbt2EsaiPreview', 'cbt2EsaiPreviewWrap');
        }

        window.cbt2OpenSoalCreate = function () {
          var modal = document.getElementById('cbt2SoalModal');
          if (!modal) return;
          document.getElementById('cbt2SoalModalTitle').textContent = 'Tambah Butir Soal (5 Tipe AKM)';
          document.getElementById('cbt2SoalIdInput').value = '0';
          document.getElementById('cbt2SoalJenisSelect').value = '1';
          document.getElementById('cbt2SoalTampilCheck').checked = true;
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
          document.getElementById('cbt2IsianInput').value = '';
          document.getElementById('cbt2EsaiInput').value = '';
          syncModalJenisFields();
          syncAllModalPreviews();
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
          document.getElementById('cbt2SoalTampilCheck').checked = Number(data.tampilkan ?? 1) === 1;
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
          } else if (j === 4) {
            document.getElementById('cbt2IsianInput').value = data.jawaban || '';
          } else if (j === 5) {
            document.getElementById('cbt2EsaiInput').value = data.jawaban || '';
          }
          syncModalJenisFields();
          syncAllModalPreviews();
          modal.classList.remove('hidden');
          modal.classList.add('flex');
        };

        window.cbt2CloseSoalModal = function () {
          var modal = document.getElementById('cbt2SoalModal');
          if (!modal) return;
          modal.classList.add('hidden');
          modal.classList.remove('flex');
        };

        var createBtn = document.getElementById('cbt2OpenCreateSoalBtn');
        if (createBtn) createBtn.addEventListener('click', window.cbt2OpenSoalCreate);
        if (document.getElementById('cbt2SoalModal') && !document.getElementById('cbt2SoalModal').classList.contains('hidden')) {
          syncAllModalPreviews();
        }
      })();
    </script>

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
            <?= count($distinctMapelIds) ?> Mata Pelajaran · Kelola 5 Tipe Soal AKM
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
      <section class="bg-white border border-slate-200 rounded-xl p-5 text-center space-y-2 cbt2-fade-up">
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

      <section id="cbt2BankNoMatch" class="hidden bg-white border border-slate-200 rounded-xl p-5 text-center space-y-2">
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
                    <option value="0">-- Belum ada data Wali Kelas --</option>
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

    <script>
      (function () {
        var searchInput = document.getElementById('cbt2BankSearchInput');
        var searchClear = document.getElementById('cbt2BankSearchClear');
        var mapelSelect = document.getElementById('cbt2BankMapelFilter');
        var levelSelect = document.getElementById('cbt2BankLevelFilter');
        var statusSelect = document.getElementById('cbt2BankStatusFilter');
        var resetBtn = document.getElementById('cbt2BankFilterReset');
        var cards = document.querySelectorAll('.cbt2-bank-card');
        var countEl = document.getElementById('cbt2BankVisibleCount');
        var noMatchEl = document.getElementById('cbt2BankNoMatch');

        function applyBankFilters() {
          var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
          var mp = mapelSelect ? mapelSelect.value : 'all';
          var lv = levelSelect ? levelSelect.value : 'all';
          var st = statusSelect ? statusSelect.value : 'all';
          var hasFilter = (q !== '' || mp !== 'all' || lv !== 'all' || st !== 'all');
          if (searchClear) searchClear.classList.toggle('hidden', q === '');
          if (resetBtn) resetBtn.classList.toggle('hidden', !hasFilter);

          var visible = 0;
          cards.forEach(function (card) {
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
          if (countEl) countEl.textContent = String(visible);
          if (noMatchEl) noMatchEl.classList.toggle('hidden', visible > 0 || cards.length === 0);
        }

        [searchInput, mapelSelect, levelSelect, statusSelect].forEach(function (el) {
          if (el) el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applyBankFilters);
        });
        if (searchClear) {
          searchClear.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            applyBankFilters();
          });
        }
        if (resetBtn) {
          resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (mapelSelect) mapelSelect.value = 'all';
            if (levelSelect) levelSelect.value = 'all';
            if (statusSelect) statusSelect.value = 'all';
            applyBankFilters();
          });
        }

        // Target Kelas & Bobot modal helpers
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

        document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) {
          cb.addEventListener('change', syncKelasBadges);
        });
        document.querySelectorAll('.cbt2-bobot-input').forEach(function (inp) {
          inp.addEventListener('input', syncBobotTotal);
        });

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
          if (matched === 0) {
            cbs.forEach(function (cb) { cb.checked = true; });
          }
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
        if (btnLvl) {
          btnLvl.addEventListener('click', function () {
            if (levelInp) selectMatchingLevelClasses(levelInp.value);
          });
        }
        var btnAll = document.getElementById('cbt2SelectAllKelasBtn');
        if (btnAll) {
          btnAll.addEventListener('click', function () {
            document.querySelectorAll('.cbt2-bank-kelas-cb').forEach(function (cb) { cb.checked = true; });
            syncKelasBadges();
          });
        }
        var eqBtn = document.getElementById('cbt2BobotEqualizeBtn');
        if (eqBtn) {
          eqBtn.addEventListener('click', function () {
            document.querySelectorAll('.cbt2-bobot-input').forEach(function (inp) { inp.value = '20'; });
            syncBobotTotal();
          });
        }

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
          if (!modal) return;
          modal.classList.add('hidden');
          modal.classList.remove('flex');
        };

        var openCreateBankBtn = document.getElementById('cbt2OpenCreateBankBtn');
        if (openCreateBankBtn) openCreateBankBtn.addEventListener('click', window.cbt2OpenBankCreate);
      })();
    </script>
  <?php endif; ?>
</div>

<script>
  function cbt2ShowDeleteConfirm(btn) {
    var parent = btn.parentElement;
    if (!parent) return;
    btn.classList.add('hidden');
    var form = parent.querySelector('.cbt2-del-confirm');
    if (form) {
      form.classList.remove('hidden');
      form.classList.add('inline-flex');
    }
  }
  function cbt2CancelDeleteConfirm(btn) {
    var form = btn.closest('.cbt2-del-confirm');
    if (!form || !form.parentElement) return;
    form.classList.add('hidden');
    form.classList.remove('inline-flex');
    var trigger = form.parentElement.querySelector('.cbt2-del-trigger');
    if (trigger) trigger.classList.remove('hidden');
  }
  (function () {
    function tickClock() {
      var timeEl = document.getElementById('cbt2-live-clock-time');
      var dateEl = document.getElementById('cbt2-live-clock-date');
      if (!timeEl && !dateEl) return;
      var now = new Date();
      if (timeEl) {
        timeEl.textContent = now.toLocaleTimeString('id-ID', {
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
        });
      }
      if (dateEl) {
        dateEl.textContent = now.toLocaleDateString('id-ID', {
          weekday: 'long',
          day: 'numeric',
          month: 'long',
          year: 'numeric',
        });
      }
    }
    tickClock();
    setInterval(tickClock, 1000);
  })();
</script>
