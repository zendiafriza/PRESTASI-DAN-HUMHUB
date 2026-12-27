<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\AppSite;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpansionApiController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);

        $response = ['site' => $site];

        if ($site === 'humhub') {
            $response['hhv15'] = [
                'units' => DB::table('response_units')->orderBy('id')->get()->map(function ($u) {
                    $u->activities = json_decode($u->activities, true) ?? [];
                    $u->modalities = json_decode($u->modalities, true) ?? [];
                    $u->indicators = json_decode($u->indicators, true) ?? [];
                    $u->ip_mix = json_decode($u->ip_mix, true) ?? [];
                    $u->ip_roles = json_decode($u->ip_roles, true) ?? [];
                    return $u;
                }),
                'hubs' => DB::table('hub_nodes')->orderBy('id')->get(),
                'signals' => DB::table('er_signals')->orderBy('id')->get(),
                'declarations' => DB::table('er_declarations')->orderByDesc('id')->get()->map(function ($d) {
                    $d->units = json_decode($d->units, true) ?? [];
                    $d->readiness_checks = json_decode($d->readiness_checks, true) ?? [];
                    return $d;
                }),
                'economyItems' => DB::table('hh_economy_items')->orderBy('id')->get(),
            ];
        } else {
            $response['prestasiv5'] = [
                'competencies' => DB::table('competency_assessments')->where('user_id', $user->id)->orderBy('id')->get(),
                'orgCerts' => DB::table('org_certifications')->orderByDesc('is_current_org')->orderBy('id')->get()->map(function ($o) {
                    $o->docs_uploaded = json_decode($o->docs_uploaded, true) ?? [];
                    return $o;
                }),
                'lspSchemes' => DB::table('lsp_schemes')->orderBy('id')->get(),
                'expertPool' => DB::table('expert_pool')->orderBy('id')->get()->map(function ($e) {
                    $e->competencies = json_decode($e->competencies, true) ?? [];
                    return $e;
                }),
                'jobs' => DB::table('spark_jobs')->orderBy('id')->get()->map(function ($j) {
                    $j->required_domains = json_decode($j->required_domains, true) ?? [];
                    return $j;
                }),
                'mitraPrograms' => DB::table('mitra_programs')->orderBy('id')->get(),
            ];
            $response['gamification'] = GamificationService::payload($user);
        }

        return response()->json($response);
    }

    /* ============ HUMHUB v15 ACTIONS ============ */
    public function updateUnitHybrid(Request $request, string $code): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canManageHumhub()) {
            return response()->json(['message' => 'Hanya Koordinator HumHub atau Super Admin yang dapat mengubah porsi hybrid.'], 403);
        }
        $data = $request->validate([
            'self_pct' => 'required|integer|min:60|max:75',
            'status' => 'nullable|in:Aktif,Siaga,Demobilisasi',
        ]);
        $update = ['self_pct' => $data['self_pct'], 'updated_at' => now()];
        if (! empty($data['status'])) {
            $update['status'] = $data['status'];
        }
        DB::table('response_units')->where('code', $code)->update($update);
        AuditLog::record($user, 'HumHub', "Memperbarui model hybrid Unit {$code}: {$data['self_pct']}% langsung.");
        return response()->json(['ok' => true]);
    }

    public function triageSignal(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canManageHumhub() && $user->role !== 'key_user') {
            return response()->json(['message' => 'Hanya Koordinator HumHub, Staf Utama, atau Super Admin yang dapat melakukan triage ER.'], 403);
        }
        $sig = DB::table('er_signals')->where('id', $id)->first();
        if (! $sig) {
            return response()->json(['message' => 'Notifikasi tidak ditemukan'], 404);
        }
        $action = $request->validate(['action' => 'required|in:alert,declare,skip'])['action'];

        if ($action === 'skip') {
            DB::table('er_signals')->where('id', $id)->update(['status' => 'Diabaikan', 'updated_at' => now()]);
            AuditLog::record($user, 'HumHub', "Mengabaikan notifikasi {$sig->code}.");
        } elseif ($action === 'alert') {
            DB::table('er_signals')->where('id', $id)->update(['status' => 'Alert Terbit', 'updated_at' => now()]);
            AuditLog::record($user, 'HumHub', "Menerbitkan Alert untuk {$sig->code} ({$sig->hazard}, {$sig->province}).");
        } else {
            DB::table('er_signals')->where('id', $id)->update(['status' => 'Deklarasi ER', 'updated_at' => now()]);
            $erCode = 'ER-2026-' . str_pad((string) (DB::table('er_declarations')->count() + 2), 3, '0', STR_PAD_LEFT);
            DB::table('er_declarations')->insert([
                'code' => $erCode,
                'signal_code' => $sig->code,
                'province' => $sig->province,
                'hazard' => $sig->hazard,
                'scale' => 'Penuh',
                'partner_pct' => 35,
                'partner_hubs' => 2,
                'day_zero' => now()->toDateString(),
                'units' => json_encode(['KES', 'WASH', 'PDD', 'PA', 'KLS', 'MEAL']),
                'readiness_checks' => json_encode(['kode_hub' => true, 'day_zero' => true, 'jna_bnpb' => false, 'kontak' => true, 'mitra_porsi' => true, 'due_diligence' => false, 'keamanan' => false, 'vendor_harga' => false, 'kurs_usd' => true]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            AuditLog::record($user, 'HumHub', "Mendeklarasikan {$erCode} (26 minggu) dari {$sig->code}.");
        }
        return response()->json(['ok' => true]);
    }

    public function toggleErCheck(Request $request, int $id): JsonResponse
    {
        $er = DB::table('er_declarations')->where('id', $id)->first();
        if (! $er) {
            return response()->json(['message' => 'ER tidak ditemukan'], 404);
        }
        $key = $request->validate(['key' => 'required|string'])['key'];
        $checks = json_decode($er->readiness_checks, true) ?? [];
        $checks[$key] = ! ($checks[$key] ?? false);
        DB::table('er_declarations')->where('id', $id)->update([
            'readiness_checks' => json_encode($checks),
            'updated_at' => now(),
        ]);
        return response()->json(['ok' => true, 'checks' => $checks]);
    }

    /* ============ PRESTASI v5 ACTIONS ============ */
    public function updateCompetency(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate([
            'domain' => 'required|string|max:100',
            'self_level' => 'nullable|integer|min:1|max:4',
            'org_maturity' => 'nullable|integer|min:1|max:5',
        ]);
        $row = DB::table('competency_assessments')->where('user_id', $user->id)->where('domain', $data['domain'])->first();
        $update = ['updated_at' => now()];
        if (isset($data['self_level'])) {
            $update['self_level'] = $data['self_level'];
        }
        if (isset($data['org_maturity'])) {
            $update['org_maturity'] = $data['org_maturity'];
        }
        if ($row) {
            DB::table('competency_assessments')->where('id', $row->id)->update($update);
        } else {
            DB::table('competency_assessments')->insert(array_merge([
                'user_id' => $user->id, 'domain' => $data['domain'], 'self_level' => 2, 'org_maturity' => 3, 'created_at' => now(),
            ], $update));
        }
        $award = GamificationService::award($user, 15, 5, 'competency', "Memperbarui asesmen kompetensi: {$data['domain']}", 'competency');
        return response()->json(['ok' => true, 'award' => $award]);
    }

    public function toggleOrgDoc(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $org = DB::table('org_certifications')->where('id', $id)->first();
        if (! $org) {
            return response()->json(['message' => 'Organisasi tidak ditemukan'], 404);
        }
        $idx = (int) $request->validate(['index' => 'required|integer|min:0|max:5'])['index'];
        $docs = json_decode($org->docs_uploaded, true) ?? [false, false, false, false, false, false];
        $docs[$idx] = ! ($docs[$idx] ?? false);
        $allDone = ! in_array(false, $docs, true);
        DB::table('org_certifications')->where('id', $id)->update([
            'docs_uploaded' => json_encode($docs),
            'step' => $allDone && $org->step < 3 ? 3 : $org->step,
            'note' => $allDone ? 'Semua dokumen lengkap! Siap visitasi asesor.' : 'Lengkapi dokumen tersisa untuk visitasi asesor.',
            'updated_at' => now(),
        ]);
        AuditLog::record($user, 'PRESTASI', "Memperbarui dokumen sertifikasi organisasi ({$org->org_name}).");
        $award = $docs[$idx] ? GamificationService::award($user, 35, 15, 'org_doc', 'Mengunggah dokumen sertifikasi organisasi') : null;
        return response()->json(['ok' => true, 'award' => $award]);
    }

    public function registerLsp(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $s = DB::table('lsp_schemes')->where('id', $id)->first();
        if (! $s) {
            return response()->json(['message' => 'Skema tidak ditemukan'], 404);
        }
        DB::table('lsp_schemes')->where('id', $id)->update(['status' => 'Terdaftar Uji', 'updated_at' => now()]);
        AuditLog::record($user, 'PRESTASI', "Mendaftar uji kompetensi LSP: {$s->title}.");
        $award = GamificationService::award($user, 45, 15, 'lsp', "Mendaftar uji kompetensi LSP: {$s->title}");
        return response()->json(['ok' => true, 'award' => $award]);
    }

    public function toggleInviteExpert(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $ex = DB::table('expert_pool')->where('id', $id)->first();
        if (! $ex) {
            return response()->json(['message' => 'Profil tidak ditemukan'], 404);
        }
        $next = ! (bool) $ex->invited;
        DB::table('expert_pool')->where('id', $id)->update(['invited' => $next, 'updated_at' => now()]);
        AuditLog::record($user, 'PRESTASI', ($next ? 'Mengundang' : 'Membatalkan undangan') . " pakar {$ex->code}.");
        return response()->json(['ok' => true, 'invited' => $next]);
    }

    public function applyJob(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $j = DB::table('spark_jobs')->where('id', $id)->first();
        if (! $j) {
            return response()->json(['message' => 'Lowongan tidak ditemukan'], 404);
        }
        $applying = ! $j->my_status;
        DB::table('spark_jobs')->where('id', $id)->update([
            'my_status' => $applying ? 'Dilamar' : null,
            'applicants_count' => $applying ? $j->applicants_count + 1 : max(0, $j->applicants_count - 1),
            'updated_at' => now(),
        ]);
        AuditLog::record($user, 'PRESTASI', ($applying ? 'Melamar' : 'Menarik lamaran') . " posisi {$j->title}.");
        $award = $applying ? GamificationService::award($user, 30, 10, 'job', "Melamar posisi: {$j->title}") : null;
        return response()->json(['ok' => true, 'applied' => $applying, 'award' => $award]);
    }

    public function applyMitraProgram(Request $request, int $id): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $p = DB::table('mitra_programs')->where('id', $id)->first();
        if (! $p) {
            return response()->json(['message' => 'Program tidak ditemukan'], 404);
        }
        $next = ! (bool) $p->applied;
        DB::table('mitra_programs')->where('id', $id)->update([
            'applied' => $next,
            'awarded' => $next ? min($p->quota, $p->awarded + 1) : max(0, $p->awarded - 1),
            'updated_at' => now(),
        ]);
        AuditLog::record($user, 'PRESTASI', ($next ? 'Mengajukan' : 'Membatalkan pengajuan') . " program mitra: {$p->title}.");
        $award = $next ? GamificationService::award($user, 30, 10, 'mitra', "Mengajukan program mitra: {$p->title}") : null;
        return response()->json(['ok' => true, 'award' => $award]);
    }
}
