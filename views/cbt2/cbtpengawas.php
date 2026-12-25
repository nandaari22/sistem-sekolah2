<?php
declare(strict_types=1);

/**
 * Modul: Atur Pengawas Ruang Ujian (Sinkron dengan CbtSetupViews.tsx)
 * File: views/cbt2/cbtpengawas.php
 */

if (!is_array($cbt2Db['cbt_pengawas'] ?? null)) {
    $cbt2Db['cbt_pengawas'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cbt2IsAdmin) {
    $action = (string)($_POST['cbt2_action'] ?? '');
    if ($action === 'save_pengawas_jadwal') {
        $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
        $rawGurus = is_array($_POST['id_guru'] ?? null) ? $_POST['id_guru'] : [];
        $guruIds = array_values(array_unique(array_filter(array_map('intval', $rawGurus), static fn(int $v): bool => $v > 0)));
        if ($idJadwal > 0) {
            $idPw = $idJadwal . '-1-1';
            $item = [
                'id_pengawas' => $idPw,
                'id_jadwal' => $idJadwal,
                'id_tp' => (int)($cbt2ActiveTp['id_tp'] ?? 3),
                'id_smt' => (int)($cbt2ActiveSmt['id_smt'] ?? 1),
                'id_ruang' => 1,
                'id_sesi' => 1,
                'id_guru' => $guruIds,
            ];
            $found = false;
            foreach ($cbt2Db['cbt_pengawas'] as &$pw) {
                if ((int)($pw['id_jadwal'] ?? 0) === $idJadwal) {
                    $pw['id_guru'] = $guruIds;
                    $pw['id_tp'] = $item['id_tp'];
                    $pw['id_smt'] = $item['id_smt'];
                    $found = true;
                    break;
                }
            }
            unset($pw);
            if (!$found) {
                $cbt2Db['cbt_pengawas'][] = $item;
            }
            cbt2SaveDb($cbt2Db);
            $cbt2FlashMsg = 'Pengawas ujian berhasil diperbarui.';
        }
    }
}

$jadwalList = array_values($cbt2Db['cbt_jadwal'] ?? []);
$guruList = array_values($cbt2Db['master_guru'] ?? []);
$pengawasByJadwal = [];
foreach (($cbt2Db['cbt_pengawas'] ?? []) as $pw) {
    $jid = (int)($pw['id_jadwal'] ?? 0);
    if ($jid <= 0) continue;
    $rawG = $pw['id_guru'] ?? [];
    $gids = is_array($rawG)
        ? array_map('intval', $rawG)
        : array_map('intval', array_filter(array_map('trim', explode(',', (string)$rawG))));
    $pengawasByJadwal[$jid] = array_values(array_unique(array_merge($pengawasByJadwal[$jid] ?? [], $gids)));
}

$cardTopBars = [
    'from-indigo-500 via-blue-500 to-cyan-500',
    'from-violet-500 via-purple-500 to-fuchsia-500',
    'from-emerald-500 via-teal-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-rose-500',
];
$heroRight = '<div class="flex items-center gap-2 shrink-0">'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . count($jadwalList) . '</div>'
    . '<div class="text-[10px] text-indigo-100">Jadwal</div>'
    . '</div>'
    . '<div class="rounded-xl bg-white/15 border border-white/25 px-3 py-1.5 text-center min-w-[74px]">'
    . '<div class="text-base font-extrabold tabular-nums">' . count($guruList) . '</div>'
    . '<div class="text-[10px] text-indigo-100">Guru</div>'
    . '</div>'
    . '</div>';
?>
<div class="space-y-3">
  <?= cbt2RenderHero(
      'Atur Pengawas Ruang Ujian',
      'Tentukan guru pengawas yang bertugas memantau setiap jadwal pelaksanaan ujian CBT 2.',
      'Data Ujian · Penugasan Pengawas',
      'from-slate-800 via-indigo-800 to-violet-700',
      $heroRight,
      'shield'
  ) ?>
  <?= cbt2RenderFlash($cbt2FlashMsg, $cbt2FlashType) ?>

  <?php if (count($jadwalList) === 0): ?>
    <?= cbt2RenderEmptyState('Belum ada jadwal ujian', 'Buat jadwal ujian terlebih dahulu agar dapat menugaskan pengawas.', 'shield') ?>
  <?php else: ?>
    <div class="grid grid-cols-1 gap-3 cbt2-fade-up">
      <?php foreach ($jadwalList as $idx => $j):
        $jid = (int)($j['id_jadwal'] ?? 0);
        $bank = $cbt2BankMap[(string)($j['id_bank'] ?? '')] ?? [];
        $mapel = $cbt2MapelMap[(string)($bank['bank_mapel_id'] ?? '')] ?? [];
        $assignedIds = $pengawasByJadwal[$jid] ?? [];
        $bar = $cardTopBars[$idx % count($cardTopBars)];
      ?>
        <section class="bg-white border border-slate-200 hover:border-indigo-300 rounded-xl overflow-hidden shadow-xs transition-colors">
          <div class="h-1 w-full bg-gradient-to-r <?= e($bar) ?>"></div>
          <form method="post" class="p-3 sm:p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <input type="hidden" name="cbt2_action" value="save_pengawas_jadwal">
            <input type="hidden" name="id_jadwal" value="<?= $jid ?>">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-x-2 text-[11px] text-slate-500 tabular-nums">
                <span class="font-mono font-bold text-indigo-700"><?= e((string)($bank['bank_kode'] ?? '-')) ?></span>
                <span aria-hidden="true">·</span>
                <span><?= e((string)($j['tgl_mulai'] ?? '-')) ?> s/d <?= e((string)($j['tgl_selesai'] ?? '-')) ?></span>
                <span aria-hidden="true">·</span>
                <span class="font-semibold text-emerald-700"><?= count($assignedIds) ?> pengawas</span>
              </div>
              <div class="text-sm font-bold text-slate-900 mt-0.5 truncate">
                <?= e((string)($mapel['nama_mapel'] ?? $bank['bank_nama'] ?? ('Jadwal #' . $jid))) ?>
              </div>
            </div>
            <div class="flex flex-wrap gap-1.5">
              <?php foreach ($guruList as $g):
                $gid = (int)($g['id_guru'] ?? 0);
                $checked = in_array($gid, $assignedIds, true);
              ?>
                <label class="flex items-center gap-1.5 text-xs border px-2.5 py-1.5 rounded-lg cursor-pointer transition-colors <?= $checked ? 'bg-indigo-50 border-indigo-300 text-indigo-900 font-semibold' : 'bg-slate-50/70 border-slate-200 text-slate-700 hover:bg-slate-100' ?>">
                  <input type="checkbox" name="id_guru[]" value="<?= $gid ?>"<?= $checked ? ' checked' : '' ?><?= $cbt2IsAdmin ? ' onchange="this.form.submit()"' : ' disabled' ?>>
                  <i data-lucide="users" class="w-3 h-3 text-slate-400"></i>
                  <span><?= e((string)($g['nama_guru'] ?? '-')) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </form>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
