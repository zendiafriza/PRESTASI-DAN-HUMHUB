<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseOrganizerService
{
    /**
     * Whitelisted orphan relationships: [child_table, child_fk, parent_table, parent_pk, label]
     */
    private const ORPHAN_CHECKS = [
        ['course_enrollments', 'user_id', 'users', 'id', 'Pendaftaran kursus tanpa akun pengguna'],
        ['course_enrollments', 'course_id', 'courses', 'id', 'Pendaftaran kursus tanpa kursus'],
        ['course_modules', 'course_id', 'courses', 'id', 'Modul kursus tanpa kursus'],
        ['quiz_questions', 'course_id', 'courses', 'id', 'Soal kuis tanpa kursus'],
        ['webinar_registrations', 'webinar_id', 'webinars', 'id', 'Pendaftaran webinar tanpa webinar'],
        ['webinar_registrations', 'user_id', 'users', 'id', 'Pendaftaran webinar tanpa akun pengguna'],
        ['thread_replies', 'thread_id', 'cluster_threads', 'id', 'Balasan thread tanpa topik'],
        ['hh_cart_items', 'user_id', 'users', 'id', 'Item keranjang tanpa akun pengguna'],
        ['hh_cart_items', 'product_id', 'hh_economy_items', 'id', 'Item keranjang tanpa produk'],
        ['hh_order_items', 'order_id', 'hh_orders', 'id', 'Detail pesanan tanpa order induk'],
        ['hh_product_reviews', 'product_id', 'hh_economy_items', 'id', 'Ulasan tanpa produk'],
        ['user_badges', 'user_id', 'users', 'id', 'Lencana pengguna tanpa akun'],
        ['user_quests', 'user_id', 'users', 'id', 'Misi pengguna tanpa akun'],
        ['user_rewards', 'user_id', 'users', 'id', 'Reward pengguna tanpa akun'],
        ['game_questions', 'session_id', 'game_sessions', 'id', 'Soal game tanpa sesi'],
        ['game_attempts', 'session_id', 'game_sessions', 'id', 'Riwayat game tanpa sesi'],
    ];

    /**
     * Whitelisted safe text normalization rules: [table, column, mode]
     * mode: 'trim_collapse' | 'lower' | 'upper'
     */
    private const NORMALIZE_RULES = [
        ['users', 'name', 'trim_collapse'],
        ['users', 'email', 'lower'],
        ['users', 'username', 'lower'],
        ['users', 'organization', 'trim_collapse'],
        ['courses', 'title', 'trim_collapse'],
        ['courses', 'code', 'upper'],
        ['webinars', 'title', 'trim_collapse'],
        ['resources', 'title', 'trim_collapse'],
        ['sitreps', 'title', 'trim_collapse'],
        ['sitreps', 'region_name', 'trim_collapse'],
        ['marketplace_items', 'title', 'trim_collapse'],
        ['hh_vendors', 'store_name', 'trim_collapse'],
        ['hh_vendors', 'hub_code', 'upper'],
        ['hh_vendors', 'city', 'trim_collapse'],
        ['hh_vouchers', 'code', 'upper'],
        ['hh_vouchers', 'title', 'trim_collapse'],
        ['hh_economy_items', 'name', 'trim_collapse'],
        ['humhub_tools', 'title', 'trim_collapse'],
    ];

    public const ALLOWED_ACTIONS = [
        'clean_all_safe',
        'prune_sessions',
        'deduplicate_notifications',
        'prune_read_notifications',
        'remove_orphans',
        'normalize_text',
        'prune_old_audit',
        'optimize_tables',
    ];

    public function healthReport(): array
    {
        $dbName = DB::getDatabaseName();
        $tableStats = $this->getTableStats($dbName);

        $totalRows = array_sum(array_column($tableStats, 'rows'));
        $totalBytes = array_sum(array_column($tableStats, 'size_bytes'));
        $totalOverhead = array_sum(array_column($tableStats, 'overhead_bytes'));

        // Count actionable hygiene issues
        $expiredSessions = $this->countExpiredSessions();
        $duplicateNotifs = $this->countDuplicateNotifications();
        $readNotifs = $this->countReadNotifications();
        $orphanBreakdown = $this->findOrphans();
        $orphanTotal = array_sum(array_column($orphanBreakdown, 'count'));
        $normalizeCount = $this->countUnnormalizedText();
        $oldAuditCount = $this->countOldAuditLogs(30);
        $fragmentedTables = count(array_filter($tableStats, fn ($t) => $t['overhead_bytes'] > 0));

        $issues = [
            [
                'action' => 'prune_sessions',
                'title' => 'Sesi Login Kedaluwarsa',
                'count' => $expiredSessions,
                'severity' => $expiredSessions > 20 ? 'warning' : ($expiredSessions > 0 ? 'info' : 'ok'),
                'safe' => true,
                'description' => 'Sesi lama di tabel `sessions` yang sudah melewati masa aktif.',
            ],
            [
                'action' => 'deduplicate_notifications',
                'title' => 'Notifikasi Duplikat',
                'count' => $duplicateNotifs,
                'severity' => $duplicateNotifs > 0 ? 'warning' : 'ok',
                'safe' => true,
                'description' => 'Notifikasi identik (hub, judul, deskripsi sama) yang berulang.',
            ],
            [
                'action' => 'remove_orphans',
                'title' => 'Data Yatim (Orphan Rows)',
                'count' => $orphanTotal,
                'severity' => $orphanTotal > 0 ? 'warning' : 'ok',
                'safe' => true,
                'description' => $orphanTotal > 0
                    ? implode(', ', array_map(fn ($o) => "{$o['table']} ({$o['count']})", $orphanBreakdown))
                    : 'Semua relasi antar tabel konsisten.',
            ],
            [
                'action' => 'normalize_text',
                'title' => 'Format Teks Belum Rapi',
                'count' => $normalizeCount,
                'severity' => $normalizeCount > 0 ? 'info' : 'ok',
                'safe' => true,
                'description' => 'Spasi ganda/berlebih, huruf kapital kode voucher/hub, atau email/username.',
            ],
            [
                'action' => 'optimize_tables',
                'title' => 'Optimasi & Defragmentasi Tabel',
                'count' => $fragmentedTables,
                'severity' => $fragmentedTables > 0 ? 'info' : 'ok',
                'safe' => true,
                'description' => 'Menjalankan OPTIMIZE & ANALYZE TABLE untuk merapikan indeks dan ruang kosong.',
            ],
            [
                'action' => 'prune_read_notifications',
                'title' => 'Notifikasi Sudah Dibaca',
                'count' => $readNotifs,
                'severity' => $readNotifs > 30 ? 'info' : 'ok',
                'safe' => false,
                'description' => 'Opsional: hapus notifikasi yang sudah ditandai dibaca agar tabel tetap ringan.',
            ],
            [
                'action' => 'prune_old_audit',
                'title' => 'Log Audit > 30 Hari',
                'count' => $oldAuditCount,
                'severity' => $oldAuditCount > 200 ? 'info' : 'ok',
                'safe' => false,
                'description' => 'Opsional: arsip/hapus log audit lebih dari 30 hari (log terbaru tetap aman).',
            ],
        ];

        // Calculate clean health score (0-100)
        $penalty = 0;
        if ($expiredSessions > 0) $penalty += min(15, (int) ceil($expiredSessions / 5));
        if ($duplicateNotifs > 0) $penalty += min(20, $duplicateNotifs * 4);
        if ($orphanTotal > 0) $penalty += min(25, $orphanTotal * 5);
        if ($normalizeCount > 0) $penalty += min(15, $normalizeCount * 2);
        if ($fragmentedTables > 0) $penalty += min(10, $fragmentedTables * 2);
        if ($readNotifs > 50) $penalty += 5;
        if ($oldAuditCount > 500) $penalty += 5;
        $score = max(10, 100 - $penalty);

        $statusLabel = $score >= 90 ? 'Sangat Rapi' : ($score >= 70 ? 'Cukup Baik' : 'Perlu Dirapikan');

        $logs = [];
        if (Schema::hasTable('ai_db_maintenance_logs')) {
            $logs = DB::table('ai_db_maintenance_logs as l')
                ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
                ->select('l.id', 'l.site', 'l.action', 'l.affected_rows', 'l.summary', 'l.created_at', 'u.username')
                ->orderByDesc('l.id')
                ->limit(10)
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'site' => $r->site,
                    'action' => $r->action,
                    'affected_rows' => (int) $r->affected_rows,
                    'summary' => $r->summary,
                    'by' => $r->username ?? 'system',
                    'at' => $r->created_at ? date('d M Y H:i', strtotime($r->created_at)) : '-',
                ])
                ->all();
        }

        return [
            'database' => $dbName,
            'score' => $score,
            'status' => $statusLabel,
            'totals' => [
                'tables' => count($tableStats),
                'rows' => $totalRows,
                'size_kb' => round($totalBytes / 1024, 1),
                'overhead_kb' => round($totalOverhead / 1024, 1),
                'safe_fixable' => $expiredSessions + $duplicateNotifs + $orphanTotal + $normalizeCount,
            ],
            'issues' => $issues,
            'tables' => array_slice($tableStats, 0, 20),
            'logs' => $logs,
            'checked_at' => now()->format('d M Y H:i:s'),
        ];
    }

    public function executeCleanup(string $action, User $actor, string $site, array $options = []): array
    {
        if (! in_array($action, self::ALLOWED_ACTIONS, true)) {
            throw new \InvalidArgumentException("Aksi perawatan database tidak diizinkan: {$action}");
        }

        $details = [];
        $affected = 0;

        switch ($action) {
            case 'prune_sessions':
                $affected = $this->pruneExpiredSessions();
                $summary = "Menghapus {$affected} sesi kedaluwarsa dari tabel sessions.";
                $details['prune_sessions'] = $affected;
                break;

            case 'deduplicate_notifications':
                $affected = $this->deduplicateNotifications();
                $summary = "Menghapus {$affected} notifikasi duplikat.";
                $details['deduplicate_notifications'] = $affected;
                break;

            case 'prune_read_notifications':
                $affected = $this->pruneReadNotifications();
                $summary = "Menghapus {$affected} notifikasi yang sudah dibaca.";
                $details['prune_read_notifications'] = $affected;
                break;

            case 'remove_orphans':
                $res = $this->removeOrphans();
                $affected = $res['total'];
                $details['orphans'] = $res['breakdown'];
                $summary = "Membersihkan {$affected} baris yatim (orphan rows) lintas tabel.";
                break;

            case 'normalize_text':
                $res = $this->normalizeText();
                $affected = $res['total'];
                $details['normalize'] = $res['breakdown'];
                $summary = "Merapikan format teks/kapital/spasi pada {$affected} baris.";
                break;

            case 'prune_old_audit':
                $days = max(7, min(365, (int) ($options['days'] ?? 30)));
                $affected = $this->pruneOldAuditLogs($days);
                $summary = "Menghapus {$affected} log audit lebih dari {$days} hari.";
                $details['days'] = $days;
                $details['deleted'] = $affected;
                break;

            case 'optimize_tables':
                $tablesCount = $this->optimizeTables();
                $affected = $tablesCount;
                $summary = "Mengoptimasi & menganalisis {$tablesCount} tabel pada database.";
                $details['tables_optimized'] = $tablesCount;
                break;

            case 'clean_all_safe':
            default:
                $s = $this->pruneExpiredSessions();
                $d = $this->deduplicateNotifications();
                $o = $this->removeOrphans();
                $n = $this->normalizeText();
                $t = $this->optimizeTables();
                $affected = $s + $d + $o['total'] + $n['total'];
                $details = [
                    'prune_sessions' => $s,
                    'deduplicate_notifications' => $d,
                    'remove_orphans' => $o['total'],
                    'normalize_text' => $n['total'],
                    'tables_optimized' => $t,
                ];
                $summary = "Pembersihan aman selesai: {$s} sesi kedaluwarsa, {$d} notifikasi duplikat, {$o['total']} orphan rows, {$n['total']} teks dirapikan, dan {$t} tabel dioptimasi.";
                break;
        }

        if (Schema::hasTable('ai_db_maintenance_logs')) {
            DB::table('ai_db_maintenance_logs')->insert([
                'user_id' => $actor->id,
                'site' => $site,
                'action' => $action,
                'affected_rows' => max(0, $affected),
                'summary' => $summary,
                'details_json' => json_encode($details),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        AuditLog::record($actor, strtoupper($site), "[AI DB Organizer] {$summary}");

        return [
            'ok' => true,
            'action' => $action,
            'affected_rows' => $affected,
            'summary' => $summary,
            'details' => $details,
            'health' => $this->healthReport(),
        ];
    }

    private function getTableStats(string $dbName): array
    {
        try {
            $rows = DB::select(
                'SELECT TABLE_NAME as name, COALESCE(TABLE_ROWS, 0) as row_count, COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) as size_bytes, COALESCE(DATA_FREE, 0) as overhead_bytes FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? ORDER BY (COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0)) DESC, TABLE_ROWS DESC',
                [$dbName]
            );
            return array_map(fn ($r) => [
                'name' => $r->name,
                'rows' => (int) $r->row_count,
                'size_bytes' => (int) $r->size_bytes,
                'size_kb' => round(((int) $r->size_bytes) / 1024, 1),
                'overhead_bytes' => (int) $r->overhead_bytes,
            ], $rows);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function countExpiredSessions(): int
    {
        if (! Schema::hasTable('sessions')) return 0;
        $lifetimeSec = max(60, ((int) config('session.lifetime', 120)) * 60);
        $cutoff = time() - $lifetimeSec;
        return (int) DB::table('sessions')->where('last_activity', '<', $cutoff)->count();
    }

    private function pruneExpiredSessions(): int
    {
        if (! Schema::hasTable('sessions')) return 0;
        $lifetimeSec = max(60, ((int) config('session.lifetime', 120)) * 60);
        $cutoff = time() - $lifetimeSec;
        return (int) DB::table('sessions')->where('last_activity', '<', $cutoff)->delete();
    }

    private function countDuplicateNotifications(): int
    {
        if (! Schema::hasTable('notifications')) return 0;
        $groups = DB::table('notifications')
            ->select(DB::raw('COUNT(*) - 1 AS dup_count'))
            ->groupBy('hub', 'title', 'description')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        return (int) $groups->sum('dup_count');
    }

    private function deduplicateNotifications(): int
    {
        if (! Schema::hasTable('notifications')) return 0;
        $keepIds = DB::table('notifications')
            ->select(DB::raw('MAX(id) as keep_id'))
            ->groupBy('hub', 'title', 'description')
            ->pluck('keep_id')
            ->all();
        if (empty($keepIds)) return 0;
        return (int) DB::table('notifications')->whereNotIn('id', $keepIds)->delete();
    }

    private function countReadNotifications(): int
    {
        if (! Schema::hasTable('notifications')) return 0;
        return (int) DB::table('notifications')->where('is_read', true)->count();
    }

    private function pruneReadNotifications(): int
    {
        if (! Schema::hasTable('notifications')) return 0;
        return (int) DB::table('notifications')->where('is_read', true)->delete();
    }

    private function findOrphans(): array
    {
        $found = [];
        foreach (self::ORPHAN_CHECKS as [$child, $fk, $parent, $pk, $label]) {
            if (! Schema::hasTable($child) || ! Schema::hasTable($parent)) continue;
            if (! Schema::hasColumn($child, $fk) || ! Schema::hasColumn($parent, $pk)) continue;
            $cnt = (int) DB::table($child)
                ->whereNotNull($fk)
                ->whereNotExists(function ($q) use ($child, $fk, $parent, $pk) {
                    $q->select(DB::raw(1))
                        ->from($parent)
                        ->whereColumn("{$parent}.{$pk}", "{$child}.{$fk}");
                })
                ->count();
            if ($cnt > 0) {
                $found[] = ['table' => $child, 'fk' => $fk, 'count' => $cnt, 'label' => $label];
            }
        }
        return $found;
    }

    private function removeOrphans(): array
    {
        $total = 0;
        $breakdown = [];
        foreach (self::ORPHAN_CHECKS as [$child, $fk, $parent, $pk]) {
            if (! Schema::hasTable($child) || ! Schema::hasTable($parent)) continue;
            if (! Schema::hasColumn($child, $fk) || ! Schema::hasColumn($parent, $pk)) continue;
            $deleted = (int) DB::table($child)
                ->whereNotNull($fk)
                ->whereNotExists(function ($q) use ($child, $fk, $parent, $pk) {
                    $q->select(DB::raw(1))
                        ->from($parent)
                        ->whereColumn("{$parent}.{$pk}", "{$child}.{$fk}");
                })
                ->delete();
            if ($deleted > 0) {
                $total += $deleted;
                $breakdown[$child] = ($breakdown[$child] ?? 0) + $deleted;
            }
        }
        return ['total' => $total, 'breakdown' => $breakdown];
    }

    private function normalizeValue(string $val, string $mode): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $val) ?? $val);
        return match ($mode) {
            'lower' => mb_strtolower($clean),
            'upper' => mb_strtoupper($clean),
            default => $clean,
        };
    }

    private function countUnnormalizedText(): int
    {
        $count = 0;
        foreach (self::NORMALIZE_RULES as [$table, $col, $mode]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $col)) continue;
            $rows = DB::table($table)->select('id', $col)->whereNotNull($col)->get();
            foreach ($rows as $row) {
                $orig = (string) $row->{$col};
                if ($orig !== '' && $orig !== $this->normalizeValue($orig, $mode)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function normalizeText(): array
    {
        $total = 0;
        $breakdown = [];
        foreach (self::NORMALIZE_RULES as [$table, $col, $mode]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $col)) continue;
            $rows = DB::table($table)->select('id', $col)->whereNotNull($col)->get();
            foreach ($rows as $row) {
                $orig = (string) $row->{$col};
                if ($orig === '') continue;
                $fixed = $this->normalizeValue($orig, $mode);
                if ($fixed !== $orig) {
                    // Guard unique columns (email/username/code) against collisions
                    if (in_array($col, ['email', 'username', 'code'], true)) {
                        $exists = DB::table($table)->where($col, $fixed)->where('id', '!=', $row->id)->exists();
                        if ($exists) continue;
                    }
                    DB::table($table)->where('id', $row->id)->update([$col => $fixed]);
                    $total++;
                    $breakdown["{$table}.{$col}"] = ($breakdown["{$table}.{$col}"] ?? 0) + 1;
                }
            }
        }
        return ['total' => $total, 'breakdown' => $breakdown];
    }

    private function countOldAuditLogs(int $days): int
    {
        if (! Schema::hasTable('audit_logs')) return 0;
        return (int) DB::table('audit_logs')->where('created_at', '<', now()->subDays($days))->count();
    }

    private function pruneOldAuditLogs(int $days): int
    {
        if (! Schema::hasTable('audit_logs')) return 0;
        return (int) DB::table('audit_logs')->where('created_at', '<', now()->subDays($days))->delete();
    }

    private function optimizeTables(): int
    {
        $dbName = DB::getDatabaseName();
        $stats = $this->getTableStats($dbName);
        $count = 0;
        foreach ($stats as $t) {
            $safeName = preg_replace('/[^a-zA-Z0-9_]/', '', $t['name']);
            if ($safeName === '') continue;
            try {
                DB::statement("OPTIMIZE TABLE `{$safeName}`");
                $count++;
            } catch (\Throwable $e) {
                // Skip views / unsupported engines gracefully
            }
        }
        return $count;
    }
}
