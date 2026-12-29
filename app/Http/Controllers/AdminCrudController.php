<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CommunityFeedback;
use App\Models\Course;
use App\Models\HumhubTool;
use App\Models\MarketplaceItem;
use App\Models\ResourceItem;
use App\Models\Sitrep;
use App\Models\User;
use App\Models\Webinar;
use App\Services\AppSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminCrudController extends Controller
{
    private function ensureSiteAdmin(Request $request): User
    {
        $user = SparkApiController::currentUser($request);
        $site = AppSite::current($request);
        $allowed = $site === 'humhub' ? $user->canManageHumhub() : $user->canManagePrestasi();
        if (! $allowed) {
            abort(403, 'Akses ditolak. Fitur CRUD hanya untuk Administrator.');
        }
        return $user;
    }

    /* ===================== USERS CRUD (BOTH SITES) ===================== */
    public function listUsers(Request $request): JsonResponse
    {
        $this->ensureSiteAdmin($request);
        $users = User::orderBy('id')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'email' => $u->email,
            'role' => $u->role,
            'roleLabel' => $u->roleLabel(),
            'organization' => $u->organization ?? '',
            'initials' => $u->initials ?? 'US',
            'auth_provider' => $u->auth_provider ?? 'local',
            'allowed_hubs' => $u->allowedHubs(),
            'default_hub' => $u->default_hub ?? 'prestasi',
            'created_at' => $u->created_at?->format('d M Y') ?? '-',
        ])->values();

        return response()->json(['users' => $users]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $site = AppSite::current($request);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => 'required|string|max:64|alpha_dash|unique:users,username',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:6|max:100',
            'role' => 'required|in:admin,prestasi_admin,humhub_admin,key_user,partner,learner,public',
            'organization' => 'nullable|string|max:190',
            'allowed_hubs' => 'nullable|array',
            'allowed_hubs.*' => 'in:prestasi,humhub',
        ]);

        if ($data['role'] === 'admin' && $actor->role !== 'admin') {
            return response()->json(['message' => 'Hanya Super Admin yang dapat membuat akun Super Admin.'], 403);
        }

        $words = preg_split('/\s+/', trim($data['name']));
        $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? ($words[0][1] ?? 'S'), 0, 1));
        $allowedHubs = ! empty($data['allowed_hubs']) ? array_values($data['allowed_hubs']) : ['prestasi', 'humhub'];

        $user = User::create([
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'organization' => ($data['organization'] ?? null) ?: 'Pengguna Terdaftar',
            'initials' => $initials,
            'auth_provider' => 'local',
            'allowed_hubs' => $allowedHubs,
            'default_hub' => $allowedHubs[0] ?? $site,
        ]);

        AuditLog::record($actor, strtoupper($site), "Menambahkan pengguna baru: {$user->username} ({$user->roleLabel()}).");
        return response()->json(['ok' => true, 'id' => $user->id], 201);
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $site = AppSite::current($request);
        $target = User::findOrFail($id);

        if ($target->role === 'admin' && $actor->role !== 'admin') {
            return response()->json(['message' => 'Hanya Super Admin yang dapat mengubah akun Super Admin.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'username' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('users', 'username')->ignore($id)],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($id)],
            'password' => 'nullable|string|min:6|max:100',
            'role' => 'required|in:admin,prestasi_admin,humhub_admin,key_user,partner,learner,public',
            'organization' => 'nullable|string|max:190',
            'allowed_hubs' => 'nullable|array',
            'allowed_hubs.*' => 'in:prestasi,humhub',
        ]);

        if ($data['role'] === 'admin' && $actor->role !== 'admin') {
            return response()->json(['message' => 'Tidak diizinkan menaikkan peran ke Super Admin.'], 403);
        }

        $words = preg_split('/\s+/', trim($data['name']));
        $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? ($words[0][1] ?? 'S'), 0, 1));

        $update = [
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'organization' => ($data['organization'] ?? null) ?: $target->organization,
            'initials' => $initials,
        ];
        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }
        if (! empty($data['allowed_hubs'])) {
            $update['allowed_hubs'] = array_values($data['allowed_hubs']);
        }

        $target->update($update);
        AuditLog::record($actor, strtoupper($site), "Memperbarui pengguna: {$target->username} ({$target->roleLabel()}).");
        return response()->json(['ok' => true]);
    }

    public function deleteUser(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $site = AppSite::current($request);
        if ((int) $actor->id === $id) {
            return response()->json(['message' => 'Anda tidak dapat menghapus akun sendiri yang sedang aktif.'], 422);
        }
        $target = User::findOrFail($id);
        if ($target->role === 'admin' && $actor->role !== 'admin') {
            return response()->json(['message' => 'Hanya Super Admin yang dapat menghapus akun Super Admin.'], 403);
        }
        $uname = $target->username;
        $target->delete();
        AuditLog::record($actor, strtoupper($site), "Menghapus pengguna: {$uname}.");
        return response()->json(['ok' => true]);
    }

    /* ===================== PRESTASI CRUD ===================== */
    public function updateCourse(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $course = Course::findOrFail($id);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('courses', 'code')->ignore($id)],
            'title' => 'required|string|max:190',
            'category' => 'required|string|max:100',
            'level' => 'nullable|string|max:100',
            'duration' => 'nullable|string|max:60',
            'format' => 'nullable|string|max:100',
            'summary' => 'required|string',
        ]);
        $course->update([
            'code' => $data['code'],
            'title' => $data['title'],
            'category' => $data['category'],
            'level' => ($data['level'] ?? null) ?: $course->level,
            'duration' => ($data['duration'] ?? null) ?: $course->duration,
            'format' => ($data['format'] ?? null) ?: $course->format,
            'summary' => $data['summary'],
        ]);
        AuditLog::record($actor, 'PRESTASI', "Mengubah kursus: {$course->code} — {$course->title}.");
        return response()->json(['ok' => true]);
    }

    public function deleteCourse(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $course = Course::findOrFail($id);
        $label = "{$course->code} — {$course->title}";
        $course->delete();
        AuditLog::record($actor, 'PRESTASI', "Menghapus kursus: {$label}.");
        return response()->json(['ok' => true]);
    }

    public function storeWebinar(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'event_date' => 'required|string|max:64',
            'event_time' => 'required|string|max:64',
            'speaker' => 'required|string|max:160',
            'type' => 'required|in:Webinar Mendatang,Acara Virtual,Rekaman Tersedia',
            'capacity' => 'required|integer|min:1|max:5000',
            'description' => 'required|string',
        ]);
        $w = Webinar::create([
            'title' => $data['title'],
            'event_date' => $data['event_date'],
            'event_time' => $data['event_time'],
            'speaker' => $data['speaker'],
            'type' => $data['type'],
            'capacity' => $data['capacity'],
            'registered_count' => 0,
            'seats_label' => "0 / {$data['capacity']} terdaftar",
            'description' => $data['description'],
        ]);
        AuditLog::record($actor, 'PRESTASI', "Menambahkan webinar: {$w->title}.");
        return response()->json(['ok' => true, 'id' => $w->id], 201);
    }

    public function updateWebinar(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $w = Webinar::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'event_date' => 'required|string|max:64',
            'event_time' => 'required|string|max:64',
            'speaker' => 'required|string|max:160',
            'type' => 'required|in:Webinar Mendatang,Acara Virtual,Rekaman Tersedia',
            'capacity' => 'required|integer|min:1|max:5000',
            'description' => 'required|string',
        ]);
        $w->update(array_merge($data, [
            'seats_label' => "{$w->registered_count} / {$data['capacity']} terdaftar",
        ]));
        AuditLog::record($actor, 'PRESTASI', "Mengubah webinar: {$w->title}.");
        return response()->json(['ok' => true]);
    }

    public function deleteWebinar(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $w = Webinar::findOrFail($id);
        $title = $w->title;
        $w->delete();
        AuditLog::record($actor, 'PRESTASI', "Menghapus webinar: {$title}.");
        return response()->json(['ok' => true]);
    }

    public function storeResource(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'type' => 'required|in:Lessons Learned,Praktik Terbaik,Panduan',
            'topic' => 'required|string|max:100',
            'year' => 'required|string|max:8',
            'format' => 'required|string|max:64',
            'summary' => 'required|string',
        ]);
        $r = ResourceItem::create($data);
        AuditLog::record($actor, 'PRESTASI', "Menambahkan sumber daya: {$r->title}.");
        return response()->json(['ok' => true, 'id' => $r->id], 201);
    }

    public function updateResource(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $r = ResourceItem::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'type' => 'required|in:Lessons Learned,Praktik Terbaik,Panduan',
            'topic' => 'required|string|max:100',
            'year' => 'required|string|max:8',
            'format' => 'required|string|max:64',
            'summary' => 'required|string',
        ]);
        $r->update($data);
        AuditLog::record($actor, 'PRESTASI', "Mengubah sumber daya: {$r->title}.");
        return response()->json(['ok' => true]);
    }

    public function deleteResource(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $r = ResourceItem::findOrFail($id);
        $title = $r->title;
        $r->delete();
        AuditLog::record($actor, 'PRESTASI', "Menghapus sumber daya: {$title}.");
        return response()->json(['ok' => true]);
    }

    public function updateGameSession(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $s = DB::table('game_sessions')->where('id', $id)->first();
        if (! $s) {
            abort(404, 'Sesi game tidak ditemukan.');
        }
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'category' => 'required|string|max:64',
            'difficulty' => 'required|in:Mudah,Menengah,Menantang',
            'video_title' => 'required|string|max:160',
            'time_per_question' => 'required|integer|min:10|max:60',
            'xp_per_correct' => 'required|integer|min:5|max:200',
            'coin_reward' => 'required|integer|min:5|max:500',
            'description' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);
        DB::table('game_sessions')->where('id', $id)->update(array_merge($data, [
            'is_active' => $data['is_active'] ?? true,
            'updated_at' => now(),
        ]));
        AuditLog::record($actor, 'PRESTASI', "Mengubah sesi Video & Game: {$data['title']}.");
        return response()->json(['ok' => true]);
    }

    public function deleteGameSession(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $s = DB::table('game_sessions')->where('id', $id)->first();
        if (! $s) {
            abort(404, 'Sesi game tidak ditemukan.');
        }
        DB::table('game_sessions')->where('id', $id)->delete();
        AuditLog::record($actor, 'PRESTASI', "Menghapus sesi Video & Game: {$s->title}.");
        return response()->json(['ok' => true]);
    }

    public function storeReward(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'name' => 'required|string|max:140',
            'category' => 'required|string|max:64',
            'icon' => 'nullable|string|max:16',
            'cost_coins' => 'required|integer|min:1|max:10000',
            'stock' => 'required|integer|min:0|max:9999',
            'unlock_title' => 'nullable|string|max:80',
            'description' => 'required|string|max:500',
        ]);
        $id = DB::table('gamification_rewards')->insertGetId([
            'code' => 'RWD-' . strtoupper(Str::random(5)),
            'name' => $data['name'],
            'category' => $data['category'],
            'icon' => ($data['icon'] ?? null) ?: '🎁',
            'cost_coins' => $data['cost_coins'],
            'stock' => $data['stock'],
            'unlock_title' => ($data['unlock_title'] ?? null) ?: null,
            'description' => $data['description'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        AuditLog::record($actor, 'PRESTASI', "Menambahkan reward gamifikasi: {$data['name']}.");
        return response()->json(['ok' => true, 'id' => $id], 201);
    }

    public function updateReward(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'name' => 'required|string|max:140',
            'category' => 'required|string|max:64',
            'icon' => 'nullable|string|max:16',
            'cost_coins' => 'required|integer|min:1|max:10000',
            'stock' => 'required|integer|min:0|max:9999',
            'unlock_title' => 'nullable|string|max:80',
            'description' => 'required|string|max:500',
        ]);
        DB::table('gamification_rewards')->where('id', $id)->update([
            'name' => $data['name'],
            'category' => $data['category'],
            'icon' => ($data['icon'] ?? null) ?: '🎁',
            'cost_coins' => $data['cost_coins'],
            'stock' => $data['stock'],
            'unlock_title' => ($data['unlock_title'] ?? null) ?: null,
            'description' => $data['description'],
            'updated_at' => now(),
        ]);
        AuditLog::record($actor, 'PRESTASI', "Mengubah reward gamifikasi: {$data['name']}.");
        return response()->json(['ok' => true]);
    }

    public function deleteReward(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $r = DB::table('gamification_rewards')->where('id', $id)->first();
        if (! $r) {
            abort(404, 'Reward tidak ditemukan.');
        }
        DB::table('gamification_rewards')->where('id', $id)->delete();
        AuditLog::record($actor, 'PRESTASI', "Menghapus reward gamifikasi: {$r->name}.");
        return response()->json(['ok' => true]);
    }

    /* ===================== HUMHUB CRUD ===================== */
    public function updateSitrep(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $s = Sitrep::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'region_name' => 'required|string|max:120',
            'level' => 'required|in:Normal,Waspada,Siaga,Tanggap Darurat',
            'cluster' => 'nullable|string|max:100',
            'affected' => 'nullable|string|max:150',
            'summary' => 'required|string',
            'actions' => 'nullable|string',
        ]);
        $s->update([
            'title' => $data['title'],
            'region_name' => $data['region_name'],
            'level' => $data['level'],
            'cluster' => ($data['cluster'] ?? null) ?: 'Lintas Klaster',
            'affected' => ($data['affected'] ?? null) ?: '—',
            'summary' => $data['summary'],
            'actions' => ($data['actions'] ?? null) ?: 'Pemantauan lanjutan.',
        ]);
        AuditLog::record($actor, 'HumHub', "Mengubah SitRep {$s->code}: {$s->title}.");
        return response()->json(['ok' => true]);
    }

    public function deleteSitrep(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $s = Sitrep::findOrFail($id);
        $label = $s->code;
        $s->delete();
        AuditLog::record($actor, 'HumHub', "Menghapus SitRep: {$label}.");
        return response()->json(['ok' => true]);
    }

    public function updateMarketplace(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $m = MarketplaceItem::findOrFail($id);
        $data = $request->validate([
            'type' => 'required|in:Permintaan,Penawaran',
            'title' => 'required|string|max:190',
            'category' => 'required|string|max:100',
            'region_name' => 'required|string|max:150',
            'qty' => 'required|string|max:100',
            'urgency' => 'required|in:Tinggi,Sedang,Rendah',
            'status' => 'required|in:Terbuka,Disetujui,Menunggu Review,Tercocokkan',
            'notes' => 'nullable|string',
        ]);
        $m->update($data);
        AuditLog::record($actor, 'HumHub', "Mengubah listing pasar mitra: {$m->title}.");
        return response()->json(['ok' => true]);
    }

    public function deleteMarketplace(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $m = MarketplaceItem::findOrFail($id);
        $title = $m->title;
        $m->delete();
        AuditLog::record($actor, 'HumHub', "Menghapus listing pasar mitra: {$title}.");
        return response()->json(['ok' => true]);
    }

    public function storeTool(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'standard' => 'required|string|max:64',
            'category' => 'required|string|max:64',
            'version' => 'required|string|max:32',
            'format' => 'required|string|max:64',
            'description' => 'required|string',
        ]);
        $t = HumhubTool::create($data);
        AuditLog::record($actor, 'HumHub', "Menambahkan alat/standar: {$t->title}.");
        return response()->json(['ok' => true, 'id' => $t->id], 201);
    }

    public function updateTool(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $t = HumhubTool::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'standard' => 'required|string|max:64',
            'category' => 'required|string|max:64',
            'version' => 'required|string|max:32',
            'format' => 'required|string|max:64',
            'description' => 'required|string',
        ]);
        $t->update($data);
        AuditLog::record($actor, 'HumHub', "Mengubah alat/standar: {$t->title}.");
        return response()->json(['ok' => true]);
    }

    public function deleteTool(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $t = HumhubTool::findOrFail($id);
        $title = $t->title;
        $t->delete();
        AuditLog::record($actor, 'HumHub', "Menghapus alat/standar: {$title}.");
        return response()->json(['ok' => true]);
    }

    public function storeVendorAdmin(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'store_name' => 'required|string|max:120',
            'vendor_type' => 'required|string|max:64',
            'city' => 'required|string|max:100',
            'hub_code' => 'required|string|max:16',
            'logo_emoji' => 'nullable|string|max:16',
            'description' => 'nullable|string|max:500',
            'verified' => 'nullable|boolean',
            'is_official' => 'nullable|boolean',
        ]);
        $code = 'VND-' . str_pad((string) (DB::table('hh_vendors')->count() + 1), 3, '0', STR_PAD_LEFT) . '-' . rand(1, 9);
        $id = DB::table('hh_vendors')->insertGetId([
            'store_code' => $code,
            'store_name' => $data['store_name'],
            'slug' => Str::slug($data['store_name']) . '-' . rand(10, 99),
            'vendor_type' => $data['vendor_type'],
            'city' => $data['city'],
            'hub_code' => strtoupper($data['hub_code']),
            'logo_emoji' => ($data['logo_emoji'] ?? null) ?: '🏪',
            'description' => ($data['description'] ?? null) ?: 'Supplier / vendor resmi di HumHub.',
            'rating' => 5.00,
            'reviews_count' => 0,
            'response_time_label' => '± 10 menit',
            'verified' => (bool) ($data['verified'] ?? true),
            'is_official' => (bool) ($data['is_official'] ?? false),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        AuditLog::record($actor, 'HumHub', "Menambahkan vendor: {$data['store_name']}.");
        return response()->json(['ok' => true, 'id' => $id], 201);
    }

    public function updateVendorAdmin(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $v = DB::table('hh_vendors')->where('id', $id)->first();
        if (! $v) {
            abort(404, 'Vendor tidak ditemukan.');
        }
        $data = $request->validate([
            'store_name' => 'required|string|max:120',
            'vendor_type' => 'required|string|max:64',
            'city' => 'required|string|max:100',
            'hub_code' => 'required|string|max:16',
            'logo_emoji' => 'nullable|string|max:16',
            'description' => 'nullable|string|max:500',
            'verified' => 'nullable|boolean',
            'is_official' => 'nullable|boolean',
        ]);
        DB::table('hh_vendors')->where('id', $id)->update([
            'store_name' => $data['store_name'],
            'vendor_type' => $data['vendor_type'],
            'city' => $data['city'],
            'hub_code' => strtoupper($data['hub_code']),
            'logo_emoji' => ($data['logo_emoji'] ?? null) ?: $v->logo_emoji,
            'description' => $data['description'] ?? $v->description,
            'verified' => (bool) ($data['verified'] ?? $v->verified),
            'is_official' => (bool) ($data['is_official'] ?? $v->is_official),
            'updated_at' => now(),
        ]);
        DB::table('hh_economy_items')->where('vendor_id', $id)->update(['vendor_name' => $data['store_name']]);
        AuditLog::record($actor, 'HumHub', "Mengubah vendor: {$data['store_name']}.");
        return response()->json(['ok' => true]);
    }

    public function deleteVendorAdmin(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $v = DB::table('hh_vendors')->where('id', $id)->first();
        if (! $v) {
            abort(404, 'Vendor tidak ditemukan.');
        }
        DB::table('hh_vendors')->where('id', $id)->delete();
        AuditLog::record($actor, 'HumHub', "Menghapus vendor: {$v->store_name}.");
        return response()->json(['ok' => true]);
    }

    public function storeVoucher(Request $request): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'code' => 'required|string|max:32|unique:hh_vouchers,code',
            'title' => 'required|string|max:160',
            'discount_type' => 'required|in:percent,fixed,shipping',
            'discount_value' => 'required|integer|min:1',
            'min_spend_idr' => 'required|integer|min:0',
            'max_discount_idr' => 'required|integer|min:0',
        ]);
        $id = DB::table('hh_vouchers')->insertGetId([
            'code' => strtoupper($data['code']),
            'title' => $data['title'],
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_spend_idr' => $data['min_spend_idr'],
            'max_discount_idr' => $data['max_discount_idr'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        AuditLog::record($actor, 'HumHub', "Menambahkan voucher: " . strtoupper($data['code']) . ".");
        return response()->json(['ok' => true, 'id' => $id], 201);
    }

    public function updateVoucher(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('hh_vouchers', 'code')->ignore($id)],
            'title' => 'required|string|max:160',
            'discount_type' => 'required|in:percent,fixed,shipping',
            'discount_value' => 'required|integer|min:1',
            'min_spend_idr' => 'required|integer|min:0',
            'max_discount_idr' => 'required|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        DB::table('hh_vouchers')->where('id', $id)->update([
            'code' => strtoupper($data['code']),
            'title' => $data['title'],
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_spend_idr' => $data['min_spend_idr'],
            'max_discount_idr' => $data['max_discount_idr'],
            'is_active' => $data['is_active'] ?? true,
            'updated_at' => now(),
        ]);
        AuditLog::record($actor, 'HumHub', "Mengubah voucher: " . strtoupper($data['code']) . ".");
        return response()->json(['ok' => true]);
    }

    public function deleteVoucher(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $v = DB::table('hh_vouchers')->where('id', $id)->first();
        if (! $v) {
            abort(404, 'Voucher tidak ditemukan.');
        }
        DB::table('hh_vouchers')->where('id', $id)->delete();
        AuditLog::record($actor, 'HumHub', "Menghapus voucher: {$v->code}.");
        return response()->json(['ok' => true]);
    }

    public function updateFeedbackStatus(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $fb = CommunityFeedback::findOrFail($id);
        $status = $request->validate(['status' => 'required|in:Diterima,Ditindaklanjuti,Selesai'])['status'];
        $fb->update(['status' => $status]);
        AuditLog::record($actor, 'HumHub', "Status umpan balik #{$fb->id} diperbarui menjadi {$status}.");
        return response()->json(['ok' => true]);
    }

    public function deleteFeedback(Request $request, int $id): JsonResponse
    {
        $actor = $this->ensureSiteAdmin($request);
        $fb = CommunityFeedback::findOrFail($id);
        $fb->delete();
        AuditLog::record($actor, 'HumHub', "Menghapus umpan balik komunitas #{$id}.");
        return response()->json(['ok' => true]);
    }
}
