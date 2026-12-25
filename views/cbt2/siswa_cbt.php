<?php
declare(strict_types=1);

/**
 * Modul: Portal Ujian CBT Siswa (Full Exam Runner PHP 8.0)
 * File: views/cbt2/siswa_cbt.php
 */

$today = date('Y-m-d');
$idSiswaInt = (int)($cbt2CurrentSiswa['id_siswa'] ?? 0);
$liveJadwal = array_values(array_filter(
    $cbt2Db['cbt_jadwal'] ?? [],
    static function (array $j) use ($today, $cbt2BankMap, $cbt2CurrentKelasId): bool {
        if (!cbt2IsJadwalBerlangsung($j, $today)) {
            return false;
        }
        if ($cbt2CurrentKelasId !== '') {
            $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
            $kelasIds = cbt2ExtractBankKelasIds($bank);
            return count($kelasIds) === 0 || in_array($cbt2CurrentKelasId, $kelasIds, true);
        }
        return true;
    }
));

$durasiByJadwal = [];
foreach (($cbt2Db['cbt_durasi_siswa'] ?? []) as $d) {
    if ($idSiswaInt > 0 && (int)($d['id_siswa'] ?? 0) === $idSiswaInt) {
        $durasiByJadwal[(int)($d['id_jadwal'] ?? 0)] = $d;
    }
}
$nilaiByJadwal = [];
foreach (($cbt2Db['cbt_nilai'] ?? []) as $n) {
    if ($idSiswaInt > 0 && (int)($n['id_siswa'] ?? 0) === $idSiswaInt) {
        $nilaiByJadwal[(int)($n['id_jadwal'] ?? 0)] = $n;
    }
}

$selectedId = (int)($_GET['jadwal'] ?? 0);
$selectedJadwal = null;
foreach ($liveJadwal as $j) {
    if ((int)($j['id_jadwal'] ?? 0) === $selectedId) {
        $selectedJadwal = $j;
        break;
    }
}

$hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$nowDateLabel = ($hariIndo[(int)date('w')] ?? 'Hari') . ', ' . date('j') . ' ' . ($bulanIndo[(int)date('n')] ?? '') . ' ' . date('Y');

$heroRightHtml = $selectedJadwal === null
    ? '<a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all">'
        . '<i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>'
        . '<span>Sinkronkan Jadwal</span></a>'
    : '<a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-3.5 py-2 text-xs font-bold text-teal-800 bg-white hover:bg-teal-50 rounded-lg shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all">'
        . '<i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>'
        . '<span>Daftar Ujian</span></a>';

$cardGradients = [
    'from-teal-500 via-emerald-500 to-cyan-500',
    'from-indigo-500 via-violet-500 to-purple-500',
    'from-sky-500 via-blue-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
];
?>
<div class="space-y-3" id="cbt2ExamPageRoot">
  <?= cbt2RenderHero(
      'Jadwal Ujian CBT Berlangsung',
      'Kelas ' . $cbt2CurrentKelasName . ' · ' . count($liveJadwal) . ' jadwal ujian aktif tersedia saat ini.',
      $nowDateLabel . ' · Tersinkron Real-time',
      'from-teal-600 via-cyan-600 to-indigo-600',
      $heroRightHtml,
      'sparkles'
  ) ?>

  <?php if ($selectedJadwal !== null):
    $bank = $cbt2BankMap[(string)($selectedJadwal['id_bank'] ?? '')] ?? [];
    $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
    $jenis = $cbt2JenisMap[(string)($selectedJadwal['id_jenis'] ?? '')] ?? [];
    $useToken = (int)($selectedJadwal['token'] ?? 0) === 1;
    $existingDur = $durasiByJadwal[$selectedId] ?? null;
    $existingNilai = $nilaiByJadwal[$selectedId] ?? null;
    $isDone = $existingDur !== null && (int)($existingDur['status'] ?? 0) === 2 && (int)($selectedJadwal['ulang'] ?? 0) === 0;
    $isResuming = $existingDur !== null && (int)($existingDur['status'] ?? 0) === 1;
    $totalButir = (int)($bank['tampil_pg'] ?? 0)
        + (int)($bank['tampil_kompleks'] ?? 0)
        + (int)($bank['tampil_jodohkan'] ?? 0)
        + (int)($bank['tampil_isian'] ?? 0)
        + (int)($bank['tampil_esai'] ?? 0);
  ?>
    <section id="cbt2ConfirmBox" class="bg-white border border-slate-200 rounded-xl overflow-hidden max-w-md mx-auto shadow-sm cbt2-fade-up">
      <div class="h-1 bg-gradient-to-r from-teal-500 via-emerald-500 to-cyan-500"></div>
      <div class="px-4 py-3.5 space-y-3">
        <h3 class="font-display text-lg font-bold text-slate-900 text-center">Konfirmasi Tes</h3>
        <dl class="divide-y divide-slate-100 text-xs">
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Peserta</dt>
            <dd class="font-semibold text-slate-900 text-right"><?= e((string)($cbt2CurrentSiswa['nama'] ?? $user['name'] ?? '-')) ?></dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Mata Pelajaran</dt>
            <dd class="font-semibold text-slate-900 text-right"><?= e((string)($mapel['nama_mapel'] ?? $bank['bank_kode'] ?? 'Ujian')) ?></dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Jenis Ujian</dt>
            <dd class="font-semibold text-teal-700 text-right"><?= e((string)($jenis['nama_jenis'] ?? '-')) ?></dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Durasi Ujian</dt>
            <dd class="font-mono tabular-nums text-slate-900"><?= (int)($selectedJadwal['durasi_ujian'] ?? 60) ?> Menit</dd>
          </div>
          <div class="py-2 flex justify-between gap-2">
            <dt class="text-slate-500">Jumlah Soal</dt>
            <dd class="font-mono tabular-nums text-slate-900"><?= $totalButir ?> Butir</dd>
          </div>
        </dl>

        <?php if ($isDone): ?>
          <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs text-emerald-900 space-y-2 text-center">
            <div class="font-bold text-sm">Ujian Ini Telah Anda Selesaikan</div>
            <?php if (!empty($existingDur['auto_finish_reason'])): ?>
              <p class="text-rose-700"><?= e((string)$existingDur['auto_finish_reason']) ?></p>
            <?php endif; ?>
            <?php if ($existingNilai !== null && (int)($selectedJadwal['hasil_tampil'] ?? 0) === 1): ?>
              <div class="text-base font-bold text-emerald-800 tabular-nums">Nilai Akhir: <?= number_format(cbt2TotalScore($existingNilai), 2) ?></div>
            <?php endif; ?>
            <div class="pt-1">
              <a href="index.php?menu=ujian-cbt-2-siswa-nilai" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Lihat Nilai &amp; Hasil</a>
            </div>
          </div>
        <?php else: ?>
          <?php if ($useToken): ?>
            <div>
              <label for="cbt2TokenInput" class="flex items-center gap-1.5 text-xs font-medium text-slate-700 mb-1">
                <i data-lucide="key-round" class="w-3.5 h-3.5 text-teal-700"></i> Token Ujian
              </label>
              <input type="text" id="cbt2TokenInput" maxlength="10" placeholder="Masukkan 6 karakter token" class="w-full px-3 py-2 font-mono text-sm uppercase text-center tracking-widest border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
          <?php endif; ?>

          <div class="px-3 py-2.5 bg-amber-50 border border-amber-200 text-amber-900 text-[11px] rounded-lg leading-relaxed">
            <strong>Perhatian:</strong> Setelah ujian dimulai, ujian otomatis dianggap <strong>selesai</strong> jika pindah browser/tab baru atau membuka layar HP terbagi 2 (split-screen). Jika HP sleep, batas waktu maksimal hanya <strong>2 menit</strong>.
          </div>

          <div id="cbt2StartError" class="hidden px-3 py-2 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg"></div>

          <div class="flex gap-2 pt-1">
            <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="flex-1 py-2 text-xs font-medium text-center text-slate-700 border border-slate-200 hover:bg-slate-50 rounded-lg">Batal</a>
            <button type="button" id="cbt2StartBtn" class="flex-1 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white rounded-lg cursor-pointer transition-colors">
              <?= $isResuming ? 'Lanjutkan Ujian' : 'Mulai Ujian' ?>
            </button>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Active Exam Runner -->
    <div id="cbt2RunnerBox" class="hidden space-y-3">
      <div id="cbt2GuardBanner" class="hidden bg-amber-50 border border-amber-300 text-amber-900 rounded-xl px-3.5 py-2.5 text-xs font-medium items-center justify-between gap-2">
        <div class="flex items-start gap-2">
          <i data-lucide="shield-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
          <span id="cbt2GuardBannerText"></span>
        </div>
        <button type="button" id="cbt2GuardClose" class="p-0.5 text-amber-700 hover:text-amber-900 font-bold cursor-pointer">&times;</button>
      </div>

      <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-col gap-0.5">
          <div class="flex items-center gap-2">
            <span id="cbt2SoalCounter" class="px-2.5 py-0.5 bg-teal-700 text-white font-mono text-xs font-bold rounded-md tabular-nums">Soal 1 / 1</span>
            <span id="cbt2JenisBadge" class="px-2 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-semibold rounded-md">PG</span>
            <span id="cbt2BankTitle" class="text-xs font-semibold text-slate-900"><?= e((string)($bank['bank_nama'] ?? $mapel['nama_mapel'] ?? 'Ujian')) ?></span>
          </div>
          <div class="text-[11px] text-slate-500">
            Proteksi Ujian Aktif: Jangan pindah browser/tab baru, jangan split-screen (layar HP 2), batas HP sleep maks 2 menit.
          </div>
        </div>
        <div class="flex items-center gap-2">
          <div class="flex items-center gap-1 border border-slate-200 rounded-lg p-1">
            <button type="button" id="cbt2FontDown" class="p-1 text-slate-600 hover:bg-slate-100 rounded cursor-pointer" aria-label="Perkecil teks">
              <i data-lucide="zoom-out" class="w-3.5 h-3.5"></i>
            </button>
            <button type="button" id="cbt2FontUp" class="p-1 text-slate-600 hover:bg-slate-100 rounded cursor-pointer" aria-label="Perbesar teks">
              <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i>
            </button>
          </div>
          <div class="px-2.5 py-1.5 bg-red-50 border border-red-200 text-red-700 rounded-lg flex items-center gap-1.5 font-mono text-xs font-bold tabular-nums">
            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
            <span id="cbt2TimerText">00:00</span>
          </div>
          <button type="button" id="cbt2ToggleNavBtn" class="px-2.5 py-1.5 border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-medium inline-flex items-center gap-1.5 cursor-pointer">
            <i data-lucide="grid" class="w-3.5 h-3.5"></i>
            <span id="cbt2ProgressBadge">Daftar Soal</span>
          </button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
        <div id="cbt2QuestionCol" class="lg:col-span-8 bg-white border border-slate-200 rounded-xl p-4 space-y-4">
          <div id="cbt2QuestionStem" class="text-slate-900 leading-relaxed select-none prose prose-sm max-w-none"></div>
          <div id="cbt2AnswerArea" class="space-y-2.5"></div>

          <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <button type="button" id="cbt2PrevBtn" class="px-4 py-2 text-xs font-semibold border border-slate-300 rounded-lg disabled:opacity-40 inline-flex items-center gap-1.5 cursor-pointer">
              <i data-lucide="arrow-left" class="w-4 h-4"></i> Soal Sebelumnya
            </button>
            <label class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-300 text-slate-700 inline-flex items-center gap-1.5 cursor-pointer select-none">
              <input type="checkbox" id="cbt2RaguCheck" class="rounded border-amber-400 text-amber-600">
              <i data-lucide="flag" class="w-3.5 h-3.5 text-amber-600"></i> Tandai Ragu-ragu
            </label>
            <div class="flex items-center gap-2">
              <button type="button" id="cbt2NextBtn" class="px-4 py-2 text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
                Soal Berikutnya <i data-lucide="arrow-right" class="w-4 h-4"></i>
              </button>
              <button type="button" id="cbt2FinishBtn" class="px-4 py-2 text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg inline-flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Selesai Ujian
              </button>
            </div>
          </div>
        </div>

        <aside id="cbt2NavPanel" class="lg:col-span-4 bg-white border border-slate-200 rounded-xl p-3.5 space-y-3">
          <div class="flex items-center justify-between">
            <div class="text-xs font-semibold text-slate-900">Navigasi Nomor Soal</div>
            <span id="cbt2ProgressLabel" class="text-[11px] font-mono font-semibold text-slate-500 tabular-nums">0 / 0</span>
          </div>
          <div id="cbt2NavGrid" class="grid grid-cols-5 gap-1.5"></div>
          <div class="pt-2 border-t border-slate-100 grid grid-cols-3 gap-1.5 text-[10px] text-slate-600">
            <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-teal-700 inline-block"></span> Terjawab</div>
            <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-300 inline-block"></span> Ragu</div>
            <div class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-slate-200 inline-block"></span> Kosong</div>
          </div>
          <button type="button" id="cbt2FinishSidebarBtn" class="w-full py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg cursor-pointer">
            Kumpulkan &amp; Selesai Ujian
          </button>
        </aside>
      </div>
    </div>

    <!-- In-UI Confirm Finish Modal (replaces window.confirm) -->
    <div id="cbt2FinishConfirmModal" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-[2px] items-center justify-center p-4">
      <div class="bg-white rounded-2xl border border-slate-200 max-w-sm w-full overflow-hidden shadow-xl">
        <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
        <div class="p-4 space-y-3">
          <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
              <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div>
              <h4 class="font-display text-sm font-bold text-slate-900">Akhiri &amp; Kumpulkan Ujian?</h4>
              <p class="text-xs text-slate-600 mt-1 leading-relaxed" id="cbt2FinishConfirmStats">
                Semua jawaban yang telah Anda pilih akan dikirimkan ke server.
              </p>
            </div>
          </div>
          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="cbt2FinishCancelBtn" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Kembali Mengerjakan</button>
            <button type="button" id="cbt2FinishConfirmBtn" class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl cursor-pointer">Ya, Selesai Ujian</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Finished Summary Box -->
    <div id="cbt2FinishedBox" class="hidden bg-white border border-emerald-200 rounded-xl overflow-hidden max-w-xl mx-auto shadow-sm">
      <div class="h-1 bg-gradient-to-r from-emerald-500 via-teal-500 to-cyan-500"></div>
      <div class="p-6 text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 mx-auto flex items-center justify-center">
          <i data-lucide="check-circle-2" class="w-7 h-7"></i>
        </div>
        <h3 class="text-lg font-bold text-slate-900" id="cbt2FinishTitle">Ujian Selesai</h3>
        <p class="text-xs text-slate-600" id="cbt2FinishSubtitle">Terima kasih telah mengerjakan ujian dengan jujur.</p>
        <div id="cbt2FinishScoreWrap" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 py-3 px-4 inline-block">
          <div class="text-[11px] font-semibold uppercase text-emerald-700">Nilai Akhir Anda</div>
          <div class="text-2xl font-extrabold text-emerald-800 tabular-nums" id="cbt2FinishScoreVal">0</div>
        </div>
        <div class="pt-2 flex flex-wrap justify-center gap-2">
          <a href="index.php?menu=ujian-cbt-2-siswa-cbt" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Daftar Ujian</a>
          <a href="index.php?menu=ujian-cbt-2-siswa-nilai" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Lihat Nilai &amp; Hasil</a>
        </div>
      </div>
    </div>

    <script>
      (function () {
        var btn = document.getElementById('cbt2StartBtn');
        if (!btn) return;

        var jadwalId = <?= (int)$selectedId ?>;
        var siswaId = <?= (int)$idSiswaInt ?>;
        var tabId = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        var activeExam = null;
        var items = [];
        var curIdx = 0;
        var fontScale = 1.0;
        var timerHandle = null;
        var elapsedSec = 0;
        var remainingSec = 0;
        var started = false;
        var hiddenAt = null;
        var baselineW = window.innerWidth;
        var navVisible = true;

        var confirmBox = document.getElementById('cbt2ConfirmBox');
        var runnerBox = document.getElementById('cbt2RunnerBox');
        var finishedBox = document.getElementById('cbt2FinishedBox');
        var finishModal = document.getElementById('cbt2FinishConfirmModal');
        var startErr = document.getElementById('cbt2StartError');
        var guardBanner = document.getElementById('cbt2GuardBanner');
        var navPanel = document.getElementById('cbt2NavPanel');
        var questionCol = document.getElementById('cbt2QuestionCol');

        function jenisLabel(j) {
          if (j === 1) return 'Pilihan Ganda';
          if (j === 2) return 'PG Kompleks';
          if (j === 3) return 'Menjodohkan';
          if (j === 4) return 'Isian Singkat';
          if (j === 5) return 'Uraian / Esai';
          return 'Soal';
        }

        function formatClock(sec) {
          var s = Math.max(0, Math.floor(sec));
          var h = Math.floor(s / 3600);
          var m = Math.floor((s % 3600) / 60);
          var r = s % 60;
          var pad = function (n) { return String(n).padStart(2, '0'); };
          return h > 0 ? pad(h) + ':' + pad(m) + ':' + pad(r) : pad(m) + ':' + pad(r);
        }

        function formatLama(sec) {
          var s = Math.max(0, Math.floor(sec));
          var h = Math.floor(s / 3600);
          var m = Math.floor((s % 3600) / 60);
          var r = s % 60;
          var pad = function (n) { return String(n).padStart(2, '0'); };
          return pad(h) + ':' + pad(m) + ':' + pad(r);
        }

        function apiCall(action, payload) {
          return fetch('api.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CBT2-Tab-Id': tabId
            },
            body: JSON.stringify(payload)
          }).then(function (res) {
            return res.json().then(function (data) {
              if (!res.ok) {
                var err = new Error((data && data.error) ? data.error : 'Terjadi kesalahan server.');
                err.payload = data;
                err.status = res.status;
                throw err;
              }
              return data;
            });
          });
        }

        function isAnswered(it) {
          if (!it || !it.jawaban_siswa) return false;
          var v = String(it.jawaban_siswa).trim();
          return v !== '' && v !== '[]' && v !== '{}';
        }

        function saveAnswer(it, extra) {
          return apiCall('cbt2_exam_answer', Object.assign({
            id_soal_siswa: it.id_soal_siswa,
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            jawaban_siswa: it.jawaban_siswa,
            jawaban_alias: it.jawaban_alias || '',
            soal_end: it.soal_end || 0,
            lama_ujian: formatLama(elapsedSec)
          }, extra || {})).catch(function (err) {
            if (err && err.payload && err.payload.autoFinished) {
              handleExamEnded({
                reason: err.message,
                nilai: err.payload.nilai || null
              });
            }
          });
        }

        function renderNav() {
          var grid = document.getElementById('cbt2NavGrid');
          var prog = document.getElementById('cbt2ProgressLabel');
          var badge = document.getElementById('cbt2ProgressBadge');
          var answered = items.filter(isAnswered).length;
          prog.textContent = answered + ' / ' + items.length + ' terjawab';
          if (badge) badge.textContent = 'Daftar Soal (' + answered + '/' + items.length + ')';
          grid.innerHTML = '';
          items.forEach(function (it, idx) {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = String(idx + 1);
            var cls = 'h-10 rounded-lg font-mono text-xs font-bold border cursor-pointer ';
            if (idx === curIdx) {
              cls += 'ring-2 ring-teal-700 border-teal-700 bg-teal-50 text-teal-900';
            } else if (Number(it.soal_end) === 1) {
              cls += 'bg-amber-100 border-amber-400 text-amber-900';
            } else if (isAnswered(it)) {
              cls += 'bg-teal-700 border-teal-700 text-white';
            } else {
              cls += 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50';
            }
            b.className = cls;
            b.addEventListener('click', function () {
              curIdx = idx;
              renderQuestion();
            });
            grid.appendChild(b);
          });
        }

        function isSafeImgSrc(src) {
          if (!src || typeof src !== 'string') return false;
          var s = src.trim();
          return /^data:image\/(png|jpe?g|gif|webp|bmp|svg\+xml);base64,/i.test(s)
            || /^https?:\/\//i.test(s)
            || s.charAt(0) === '/';
        }

        function cbt2RenderMathTextToFragment(text) {
          var frag = document.createDocumentFragment();
          var src = String(text || '');
          var re = /\$\$([\s\S]+?)\$\$|\\\[([\s\S]+?)\\\]|\\\(([\s\S]+?)\\\)|\$([^\$\n]+?)\$/g;
          var last = 0;
          var m;
          while ((m = re.exec(src)) !== null) {
            if (m.index > last) {
              frag.appendChild(document.createTextNode(src.slice(last, m.index)));
            }
            var isDisplay = m[1] !== undefined || m[2] !== undefined;
            var expr = (m[1] !== undefined ? m[1] : (m[2] !== undefined ? m[2] : (m[3] !== undefined ? m[3] : m[4]))) || '';
            if (window.katex && typeof window.katex.renderToString === 'function') {
              var span = document.createElement(isDisplay ? 'div' : 'span');
              span.className = isDisplay ? 'my-1.5 overflow-x-auto text-center' : 'inline-block align-middle';
              try {
                span.innerHTML = window.katex.renderToString(expr.trim(), {
                  displayMode: isDisplay,
                  throwOnError: false,
                  trust: false
                });
              } catch (e) {
                span.textContent = m[0];
              }
              frag.appendChild(span);
            } else {
              frag.appendChild(document.createTextNode(m[0]));
            }
            last = re.lastIndex;
          }
          if (last < src.length) {
            frag.appendChild(document.createTextNode(src.slice(last)));
          }
          return frag;
        }

        function cbt2RenderMathInEl(root) {
          if (!root || !window.katex || typeof window.katex.renderToString !== 'function') return;
          var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
          var nodes = [];
          var n;
          while ((n = walker.nextNode())) {
            if (!n.nodeValue || !/[\$\\]/.test(n.nodeValue)) continue;
            var p = n.parentElement;
            if (p && (p.closest('.katex') || p.tagName === 'SCRIPT' || p.tagName === 'STYLE' || p.tagName === 'TEXTAREA' || p.tagName === 'OPTION')) continue;
            nodes.push(n);
          }
          nodes.forEach(function (tn) {
            var val = tn.nodeValue || '';
            if (!/\$\$[\s\S]+?\$\$|\\\[[\s\S]+?\\\]|\\\([\s\S]+?\\\)|\$[^\$\n]+?\$/.test(val)) return;
            var frag = cbt2RenderMathTextToFragment(val);
            if (tn.parentNode) tn.parentNode.replaceChild(frag, tn);
          });
        }

        function renderQuestion() {
          if (!items.length) return;
          var it = items[curIdx];
          document.getElementById('cbt2SoalCounter').textContent = 'Soal ' + (curIdx + 1) + ' / ' + items.length;
          document.getElementById('cbt2JenisBadge').textContent = jenisLabel(Number(it.jenis_soal));
          var stem = document.getElementById('cbt2QuestionStem');
          stem.style.fontSize = Math.round(fontScale * 14) + 'px';
          stem.innerHTML = it.soal_html || '<em class="text-slate-400">(Teks soal kosong)</em>';
          if (isSafeImgSrc(it.file)) {
            var stemImgWrap = document.createElement('div');
            stemImgWrap.className = 'mt-3';
            var stemImg = document.createElement('img');
            stemImg.src = String(it.file).trim();
            stemImg.alt = 'Gambar soal';
            stemImg.className = 'max-h-72 max-w-full rounded-xl border border-slate-200 object-contain bg-slate-50';
            stemImgWrap.appendChild(stemImg);
            stem.appendChild(stemImgWrap);
          }

          var ragu = document.getElementById('cbt2RaguCheck');
          ragu.checked = Number(it.soal_end) === 1;

          document.getElementById('cbt2PrevBtn').disabled = curIdx === 0;
          document.getElementById('cbt2NextBtn').classList.toggle('hidden', curIdx >= items.length - 1);

          var area = document.getElementById('cbt2AnswerArea');
          area.innerHTML = '';
          area.style.fontSize = Math.round(fontScale * 13) + 'px';

          var allOpts = [
            { key: 'A', alias: it.opsi_alias_a || 'A', text: it.opsi_a || '', image: it.file_a || '' },
            { key: 'B', alias: it.opsi_alias_b || 'B', text: it.opsi_b || '', image: it.file_b || '' },
            { key: 'C', alias: it.opsi_alias_c || 'C', text: it.opsi_c || '', image: it.file_c || '' },
            { key: 'D', alias: it.opsi_alias_d || 'D', text: it.opsi_d || '', image: it.file_d || '' },
            { key: 'E', alias: it.opsi_alias_e || 'E', text: it.opsi_e || '', image: it.file_e || '' }
          ].filter(function (o) {
            return (o.text && String(o.text).trim() !== '') || isSafeImgSrc(o.image);
          });

          var jType = Number(it.jenis_soal || 1);
          if (jType === 1) {
            allOpts.forEach(function (o, optIdx) {
              var displayLetter = String.fromCharCode(65 + optIdx);
              var active = String(it.jawaban_siswa || '').toUpperCase() === o.key;
              var lbl = document.createElement('label');
              lbl.className = 'w-full text-left p-3.5 rounded-lg border flex items-start gap-3 transition-colors cursor-pointer ' + (active ? 'border-teal-700 bg-teal-50 text-teal-950 font-medium' : 'border-slate-200 hover:bg-slate-50 text-slate-800');
              var radio = document.createElement('input');
              radio.type = 'radio';
              radio.name = 'cbt2_pg_' + it.id_soal_siswa;
              radio.value = o.key;
              radio.checked = active;
              radio.className = 'sr-only';
              radio.addEventListener('change', function () {
                it.jawaban_siswa = o.key;
                it.jawaban_alias = displayLetter;
                renderQuestion();
                saveAnswer(it);
              });
              var badge = document.createElement('span');
              badge.className = 'w-7 h-7 rounded-full flex items-center justify-center font-mono text-xs font-bold shrink-0 ' + (active ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700');
              badge.textContent = displayLetter;
              var body = document.createElement('div');
              body.className = 'min-w-0 flex-1 space-y-2';
              if (o.text && String(o.text).trim() !== '') {
                var txt = document.createElement('div');
                txt.className = 'text-sm leading-relaxed';
                txt.innerHTML = o.text;
                body.appendChild(txt);
              }
              if (isSafeImgSrc(o.image)) {
                var oImg = document.createElement('img');
                oImg.src = String(o.image).trim();
                oImg.alt = 'Gambar opsi ' + displayLetter;
                oImg.className = 'max-h-40 max-w-full rounded-lg border border-slate-200 object-contain bg-white';
                body.appendChild(oImg);
              }
              lbl.appendChild(radio);
              lbl.appendChild(badge);
              lbl.appendChild(body);
              area.appendChild(lbl);
            });
          } else if (jType === 2) {
            var selectedArr = [];
            try { selectedArr = JSON.parse(it.jawaban_siswa || '[]'); } catch (e) { selectedArr = []; }
            if (!Array.isArray(selectedArr)) selectedArr = [];
            allOpts.forEach(function (o) {
              var checked = selectedArr.indexOf(o.key) >= 0;
              var lbl = document.createElement('label');
              lbl.className = 'w-full p-3.5 rounded-lg border flex items-start gap-3 cursor-pointer ' + (checked ? 'border-teal-700 bg-teal-50' : 'border-slate-200 hover:bg-slate-50');
              var cb = document.createElement('input');
              cb.type = 'checkbox';
              cb.checked = checked;
              cb.className = 'rounded text-teal-700 mt-1 shrink-0';
              cb.addEventListener('change', function () {
                var next = selectedArr.slice();
                if (cb.checked && next.indexOf(o.key) < 0) next.push(o.key);
                if (!cb.checked) next = next.filter(function (x) { return x !== o.key; });
                it.jawaban_siswa = JSON.stringify(next);
                renderQuestion();
                saveAnswer(it);
              });
              var body = document.createElement('div');
              body.className = 'min-w-0 flex-1 space-y-2';
              var txt = document.createElement('div');
              txt.className = 'text-sm text-slate-800 leading-relaxed';
              txt.innerHTML = '<strong>' + o.key + '.</strong> ' + (o.text || '');
              body.appendChild(txt);
              if (isSafeImgSrc(o.image)) {
                var oImg2 = document.createElement('img');
                oImg2.src = String(o.image).trim();
                oImg2.alt = 'Gambar opsi ' + o.key;
                oImg2.className = 'max-h-40 max-w-full rounded-lg border border-slate-200 object-contain bg-white';
                body.appendChild(oImg2);
              }
              lbl.appendChild(cb);
              lbl.appendChild(body);
              area.appendChild(lbl);
            });
          } else {
            if (allOpts.length > 0) {
              var refGrid = document.createElement('div');
              refGrid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2 pb-2';
              allOpts.forEach(function (o) {
                var card = document.createElement('div');
                card.className = 'p-2.5 rounded-lg border border-slate-200 bg-slate-50/80 flex items-start gap-2.5 text-xs text-slate-700';
                var badge = document.createElement('span');
                badge.className = 'w-6 h-6 rounded-md bg-white border border-slate-200 flex items-center justify-center font-mono font-bold text-slate-600 shrink-0';
                badge.textContent = o.key;
                var body = document.createElement('div');
                body.className = 'min-w-0 flex-1 space-y-1.5';
                if (o.text && String(o.text).trim() !== '') {
                  var tx = document.createElement('div');
                  tx.className = 'leading-relaxed';
                  tx.innerHTML = o.text;
                  body.appendChild(tx);
                }
                if (isSafeImgSrc(o.image)) {
                  var im = document.createElement('img');
                  im.src = String(o.image).trim();
                  im.alt = 'Gambar opsi ' + o.key;
                  im.className = 'max-h-32 max-w-full rounded-lg border border-slate-200 object-contain bg-white';
                  body.appendChild(im);
                }
                card.appendChild(badge);
                card.appendChild(body);
                refGrid.appendChild(card);
              });
              area.appendChild(refGrid);
            }

            if (jType === 3) {
              var jod = it.jodohkan_data || { jawaban: {} };
              var kiriList = Array.isArray(jod.kiri) ? jod.kiri : [];
              var kananList = Array.isArray(jod.kanan) ? jod.kanan : [];
              var rowsMap = jod.jawaban || {};
              var actualMap = {};
              try { actualMap = JSON.parse(it.jawaban_siswa || '{}'); } catch (e) { actualMap = {}; }
              if (!actualMap || typeof actualMap !== 'object') actualMap = {};

              if (kiriList.length > 0 && kananList.length > 0) {
                kiriList.forEach(function (kLabel, kIdx) {
                  var rkKey = String(kIdx);
                  var rowDiv = document.createElement('div');
                  rowDiv.className = 'p-3 border border-slate-200 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3';
                  var leftSpan = document.createElement('div');
                  leftSpan.className = 'text-sm font-medium text-slate-900 min-w-0 flex-1';
                  leftSpan.appendChild(document.createTextNode((kIdx + 1) + '. '));
                  leftSpan.appendChild(cbt2RenderMathTextToFragment(String(kLabel || '')));
                  var sel = document.createElement('select');
                  sel.className = 'px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white';
                  var optEmpty = document.createElement('option');
                  optEmpty.value = '';
                  optEmpty.textContent = '-- Pilih Pasangan --';
                  sel.appendChild(optEmpty);
                  kananList.forEach(function (rLabel, rIdx) {
                    var opt = document.createElement('option');
                    opt.value = String(rIdx);
                    opt.textContent = String(rLabel || '');
                    sel.appendChild(opt);
                  });
                  var curVal = Array.isArray(actualMap[rkKey]) && actualMap[rkKey].length ? String(actualMap[rkKey][0]) : '';
                  sel.value = curVal;
                  sel.addEventListener('change', function () {
                    if (sel.value !== '') {
                      actualMap[rkKey] = [sel.value];
                    } else {
                      delete actualMap[rkKey];
                    }
                    it.jawaban_siswa = JSON.stringify(actualMap);
                    renderNav();
                    saveAnswer(it);
                  });
                  rowDiv.appendChild(leftSpan);
                  rowDiv.appendChild(sel);
                  area.appendChild(rowDiv);
                });
              } else {
                var rowKeys = Object.keys(rowsMap);
                var allRightOpts = [];
                rowKeys.forEach(function (rk) {
                  (rowsMap[rk] || []).forEach(function (rv) {
                    if (allRightOpts.indexOf(rv) < 0) allRightOpts.push(rv);
                  });
                });
                if (rowKeys.length === 0) {
                  var emptyMsg = document.createElement('div');
                  emptyMsg.className = 'text-xs text-slate-500';
                  emptyMsg.textContent = 'Data pasangan menjodohkan belum tersedia.';
                  area.appendChild(emptyMsg);
                } else {
                  rowKeys.forEach(function (rk, rIdx) {
                    var rowDiv = document.createElement('div');
                    rowDiv.className = 'p-3 border border-slate-200 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3';
                    var leftSpan = document.createElement('div');
                    leftSpan.className = 'text-sm font-medium text-slate-900 min-w-0 flex-1';
                    leftSpan.appendChild(document.createTextNode((rIdx + 1) + '. '));
                    leftSpan.appendChild(cbt2RenderMathTextToFragment(rk));
                    var sel = document.createElement('select');
                    sel.className = 'px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white';
                    var optEmpty = document.createElement('option');
                    optEmpty.value = '';
                    optEmpty.textContent = '-- Pilih Pasangan --';
                    sel.appendChild(optEmpty);
                    allRightOpts.forEach(function (ro) {
                      var opt = document.createElement('option');
                      opt.value = ro;
                      opt.textContent = ro;
                      sel.appendChild(opt);
                    });
                    var curVal = Array.isArray(actualMap[rk]) && actualMap[rk].length ? actualMap[rk][0] : '';
                    sel.value = curVal;
                    sel.addEventListener('change', function () {
                      if (sel.value) {
                        actualMap[rk] = [sel.value];
                      } else {
                        delete actualMap[rk];
                      }
                      it.jawaban_siswa = JSON.stringify(actualMap);
                      renderNav();
                      saveAnswer(it);
                    });
                    rowDiv.appendChild(leftSpan);
                    rowDiv.appendChild(sel);
                    area.appendChild(rowDiv);
                  });
                }
              }
            } else if (jType === 4) {
              var inp = document.createElement('input');
              inp.type = 'text';
              inp.value = it.jawaban_siswa || '';
              inp.placeholder = 'Tulis jawaban singkat di sini...';
              inp.className = 'w-full max-w-md px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:outline-none';
              inp.addEventListener('input', function () {
                it.jawaban_siswa = inp.value;
              });
              inp.addEventListener('change', function () {
                renderNav();
                saveAnswer(it);
              });
              area.appendChild(inp);
            } else {
              var ta = document.createElement('textarea');
              ta.rows = 5;
              ta.value = it.jawaban_siswa || '';
              ta.placeholder = 'Tuliskan langkah penyelesaian dan jawaban uraian Anda...';
              ta.className = 'w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:outline-none';
              ta.addEventListener('input', function () {
                it.jawaban_siswa = ta.value;
              });
              ta.addEventListener('change', function () {
                renderNav();
                saveAnswer(it);
              });
              area.appendChild(ta);
            }
          }

          renderNav();
          cbt2RenderMathInEl(stem);
          cbt2RenderMathInEl(area);
        }

        function closeFinishConfirm() {
          finishModal.classList.add('hidden');
          finishModal.classList.remove('flex');
        }

        function handleExamEnded(info) {
          started = false;
          closeFinishConfirm();
          if (timerHandle) {
            clearInterval(timerHandle);
            timerHandle = null;
          }
          runnerBox.classList.add('hidden');
          confirmBox.classList.add('hidden');
          finishedBox.classList.remove('hidden');

          var title = document.getElementById('cbt2FinishTitle');
          var sub = document.getElementById('cbt2FinishSubtitle');
          var scoreWrap = document.getElementById('cbt2FinishScoreWrap');
          var scoreVal = document.getElementById('cbt2FinishScoreVal');
          if (info && info.reason) {
            title.textContent = 'Ujian Berakhir Otomatis';
            sub.textContent = info.reason;
          } else {
            title.textContent = 'Ujian Berhasil Diselesaikan';
            sub.textContent = 'Seluruh jawaban Anda telah tersimpan ke server.';
          }
          if (activeExam && Number(activeExam.jadwal.hasil_tampil) === 1 && info && info.total_nilai !== undefined) {
            scoreWrap.classList.remove('hidden');
            scoreVal.textContent = Number(info.total_nilai || 0).toFixed(2);
          }
        }

        function submitFinishExam(reason) {
          if (!started && !reason) return;
          started = false;
          return apiCall('cbt2_exam_finish', {
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            lama_ujian: formatLama(elapsedSec),
            reason: reason || ''
          }).then(function (data) {
            handleExamEnded(data);
          }).catch(function () {
            handleExamEnded({ reason: reason || '' });
          });
        }

        function requestFinishConfirm() {
          if (!started) return;
          var answered = items.filter(isAnswered).length;
          var statsEl = document.getElementById('cbt2FinishConfirmStats');
          if (statsEl) {
            statsEl.textContent = 'Anda telah menjawab ' + answered + ' dari ' + items.length + ' soal. Pastikan semua jawaban sudah terisi sebelum mengakhiri ujian.';
          }
          finishModal.classList.remove('hidden');
          finishModal.classList.add('flex');
        }

        document.getElementById('cbt2PrevBtn').addEventListener('click', function () {
          if (curIdx > 0) { curIdx--; renderQuestion(); }
        });
        document.getElementById('cbt2NextBtn').addEventListener('click', function () {
          if (curIdx < items.length - 1) { curIdx++; renderQuestion(); }
        });
        document.getElementById('cbt2RaguCheck').addEventListener('change', function (e) {
          if (!items.length) return;
          items[curIdx].soal_end = e.target.checked ? 1 : 0;
          renderNav();
          saveAnswer(items[curIdx]);
        });
        document.getElementById('cbt2FontDown').addEventListener('click', function () {
          fontScale = Math.max(0.85, fontScale - 0.1);
          renderQuestion();
        });
        document.getElementById('cbt2FontUp').addEventListener('click', function () {
          fontScale = Math.min(1.4, fontScale + 0.1);
          renderQuestion();
        });
        document.getElementById('cbt2ToggleNavBtn').addEventListener('click', function () {
          navVisible = !navVisible;
          navPanel.classList.toggle('hidden', !navVisible);
          questionCol.className = (navVisible ? 'lg:col-span-8' : 'lg:col-span-12') + ' bg-white border border-slate-200 rounded-xl p-4 space-y-4';
        });
        document.getElementById('cbt2FinishBtn').addEventListener('click', requestFinishConfirm);
        document.getElementById('cbt2FinishSidebarBtn').addEventListener('click', requestFinishConfirm);
        document.getElementById('cbt2FinishCancelBtn').addEventListener('click', closeFinishConfirm);
        document.getElementById('cbt2FinishConfirmBtn').addEventListener('click', function () {
          submitFinishExam('');
        });
        document.getElementById('cbt2GuardClose').addEventListener('click', function () {
          guardBanner.classList.add('hidden');
          guardBanner.classList.remove('flex');
        });

        btn.addEventListener('click', function () {
          startErr.classList.add('hidden');
          btn.disabled = true;
          var oldText = btn.textContent;
          btn.textContent = 'Memuat Soal Ujian...';
          var tokInput = document.getElementById('cbt2TokenInput');
          var tokenVal = tokInput ? tokInput.value.trim() : '';

          apiCall('cbt2_exam_start', {
            id_siswa: siswaId,
            id_jadwal: jadwalId,
            token: tokenVal
          }).then(function (data) {
            activeExam = data;
            items = Array.isArray(data.items) ? data.items : [];
            if (items.length === 0) {
              throw new Error('Belum ada butir soal aktif di bank soal ujian ini.');
            }
            curIdx = 0;
            started = true;
            baselineW = window.innerWidth;
            var totalMins = Number(data.jadwal.durasi_ujian || 60);
            remainingSec = Math.max(60, totalMins * 60);
            if (data.durasi && data.durasi.lama_ujian) {
              var parts = String(data.durasi.lama_ujian).split(':').map(Number);
              if (parts.length === 3) {
                elapsedSec = (parts[0] * 3600) + (parts[1] * 60) + parts[2];
                remainingSec = Math.max(60, remainingSec - elapsedSec);
              }
            }
            confirmBox.classList.add('hidden');
            runnerBox.classList.remove('hidden');
            renderQuestion();

            document.getElementById('cbt2TimerText').textContent = formatClock(remainingSec);
            timerHandle = setInterval(function () {
              if (!started) return;
              elapsedSec++;
              remainingSec--;
              document.getElementById('cbt2TimerText').textContent = formatClock(remainingSec);
              if (remainingSec <= 0) {
                submitFinishExam('Waktu ujian telah habis.');
              }
            }, 1000);
          }).catch(function (err) {
            btn.disabled = false;
            btn.textContent = oldText;
            startErr.classList.remove('hidden');
            startErr.textContent = err && err.message ? err.message : 'Gagal memulai ujian.';
          });
        });

        document.addEventListener('visibilitychange', function () {
          if (!started) return;
          if (document.hidden) {
            hiddenAt = Date.now();
            apiCall('cbt2_exam_sleep', {
              id_siswa: siswaId,
              id_jadwal: jadwalId,
              hidden_since_ms: hiddenAt
            }).catch(function () {});
          } else if (hiddenAt !== null) {
            var elapsed = Date.now() - hiddenAt;
            hiddenAt = null;
            apiCall('cbt2_exam_sleep', {
              id_siswa: siswaId,
              id_jadwal: jadwalId,
              hidden_since_ms: null
            }).then(function (res) {
              if (res && res.autoFinished) {
                handleExamEnded(res);
              } else if (elapsed > 1500) {
                submitFinishExam('Terdeteksi meninggalkan halaman atau berpindah tab/browser.');
              }
            }).catch(function () {});
          }
        });

        window.addEventListener('resize', function () {
          if (!started) return;
          if (baselineW > 0 && window.innerWidth < baselineW * 0.72) {
            submitFinishExam('Terdeteksi mode layar terbagi (split-screen).');
          }
        });
      })();
    </script>
  <?php else: ?>
    <section class="space-y-3 cbt2-fade-up">
      <?php if (count($liveJadwal) === 0): ?>
        <div class="bg-white border border-dashed border-slate-200 rounded-xl p-4 text-center space-y-2">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-500 to-indigo-500 text-white flex items-center justify-center mx-auto shadow-sm">
            <i data-lucide="calendar" class="w-5 h-5"></i>
          </div>
          <div class="font-display text-sm font-bold text-slate-900">Belum Ada Jadwal Ujian Berlangsung</div>
          <p class="text-xs text-slate-500">Belum ada Jadwal Ujian CBT Berlangsung untuk kelas <?= e($cbt2CurrentKelasName) ?> saat ini.</p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <?php foreach ($liveJadwal as $idx => $j):
            $jid = (int)($j['id_jadwal'] ?? 0);
            $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
            $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
            $jenis = $cbt2JenisMap[(string)($j['id_jenis'] ?? '')] ?? [];
            $dur = $durasiByJadwal[$jid] ?? null;
            $done = $dur !== null && (int)($dur['status'] ?? 0) === 2 && (int)($j['ulang'] ?? 0) === 0;
            $totalQ = (int)($bank['tampil_pg'] ?? 0)
                + (int)($bank['tampil_kompleks'] ?? 0)
                + (int)($bank['tampil_jodohkan'] ?? 0)
                + (int)($bank['tampil_isian'] ?? 0)
                + (int)($bank['tampil_esai'] ?? 0);
            $stripGrad = $cardGradients[$idx % count($cardGradients)];
            $staggerCls = 'cbt2-stagger-' . min(4, $idx + 1);
          ?>
            <article class="group bg-white border border-slate-200/90 hover:border-teal-300 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between cbt2-fade-up <?= $staggerCls ?>">
              <div>
                <div class="h-1 w-full bg-gradient-to-r <?= $stripGrad ?>"></div>
                <div class="p-3 sm:p-3.5 space-y-2.5">
                  <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                      <span class="w-11 h-11 rounded-xl bg-gradient-to-br <?= $stripGrad ?> text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                      </span>
                      <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 tabular-nums">
                          <span class="font-bold text-teal-700"><?= e((string)($jenis['nama_jenis'] ?? 'Ujian')) ?></span>
                          <span aria-hidden="true">·</span>
                          <span class="inline-flex items-center gap-1 font-semibold text-emerald-700">
                            <i data-lucide="calendar-check" class="w-3 h-3"></i>
                            Berlangsung Saat Ini
                          </span>
                        </div>
                        <h3 class="font-display text-base font-bold text-slate-900 mt-0.5 truncate"><?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? 'Mata Pelajaran')) ?></h3>
                        <p class="text-xs text-slate-600 truncate"><?= e((string)($bank['bank_nama'] ?? $bank['bank_kode'] ?? '-')) ?></p>
                      </div>
                    </div>
                    <div class="text-right shrink-0 tabular-nums">
                      <div class="font-mono text-sm font-bold text-teal-700"><?= (int)($j['durasi_ujian'] ?? 60) ?> mnt</div>
                      <div class="text-[11px] text-slate-500"><?= $totalQ ?> Soal</div>
                    </div>
                  </div>

                  <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
                    <span class="inline-flex items-center gap-1.5 font-medium">
                      <i data-lucide="clock" class="w-3.5 h-3.5 text-teal-600"></i>
                      <?= e(cbt2FormatDateId((string)($j['tgl_mulai'] ?? ''))) ?> s/d <?= e(cbt2FormatDateId((string)($j['tgl_selesai'] ?? ''))) ?>
                    </span>
                    <span class="inline-flex items-center gap-1 font-semibold text-slate-700">
                      <i data-lucide="key-round" class="w-3.5 h-3.5 text-amber-600"></i>
                      <?= (int)($j['token'] ?? 0) === 1 ? 'Memerlukan Token' : 'Tanpa Token' ?>
                    </span>
                  </div>
                </div>
              </div>

              <div class="px-3.5 sm:px-4 pb-3.5">
                <?php if ($done): ?>
                  <div class="px-3 py-2 bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl text-center space-y-0.5">
                    <div>Ujian Sudah Diselesaikan (<?= e((string)($dur['lama_ujian'] ?? '-')) ?>)</div>
                    <?php if (!empty($dur['auto_finish_reason'])): ?>
                      <div class="text-[11px] text-rose-700"><?= e((string)$dur['auto_finish_reason']) ?></div>
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <a href="index.php?menu=ujian-cbt-2-siswa-cbt&jadwal=<?= $jid ?>" class="w-full py-2 bg-gradient-to-r <?= $stripGrad ?> hover:opacity-95 text-white text-xs font-bold rounded-xl shadow-sm flex items-center justify-center gap-1.5 transition-all">
                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                    <span><?= ($dur !== null && (int)($dur['status'] ?? 0) === 1) ? 'Lanjutkan Ujian' : 'Kerjakan Ujian' ?></span>
                  </a>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
