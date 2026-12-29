<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Cluster;
use App\Models\ClusterThread;
use App\Models\CommunityFeedback;
use App\Models\MarketplaceItem;
use App\Models\Sitrep;
use App\Models\SparkNotification;
use App\Models\ThreadReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HumhubController extends Controller
{
    public function storeSitrep(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canPostSitrep()) {
            return response()->json(['message' => 'Peran Anda tidak memiliki izin menerbitkan SitRep.'], 403);
        }

        $data = $request->validate([
            'title' => 'required|string|max:190',
            'region' => 'required|string|max:120',
            'level' => 'required|in:Normal,Waspada,Siaga,Tanggap Darurat',
            'cluster' => 'nullable|string|max:100',
            'affected' => 'nullable|string|max:150',
            'summary' => 'required|string',
            'actions' => 'nullable|string',
        ]);

        $num = Sitrep::count() + 15;
        $code = 'SITREP-2027-' . str_pad((string) $num, 3, '0', STR_PAD_LEFT);

        $sitrep = Sitrep::create([
            'code' => $code,
            'title' => $data['title'],
            'region_name' => $data['region'],
            'level' => $data['level'],
            'cluster' => ($data['cluster'] ?? null) ?: 'Lintas Klaster',
            'affected' => ($data['affected'] ?? null) ?: '— (simulasi)',
            'author_name' => "{$user->name} ({$user->roleLabel()})",
            'summary' => $data['summary'],
            'actions' => ($data['actions'] ?? null) ?: 'Pemantauan dan kaji cepat lanjutan.',
            'created_by' => $user->id,
        ]);

        SparkNotification::create([
            'hub' => 'humhub',
            'title' => "SitRep Baru — {$code} ({$data['level']})",
            'description' => $data['title'],
            'is_read' => false,
        ]);

        AuditLog::record($user, 'HumHub', "Menerbitkan {$code}: {$data['title']}.");

        return response()->json(['ok' => true, 'code' => $code, 'id' => $sitrep->id], 201);
    }

    public function storeMarketplace(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if ($user->role === 'learner') {
            return response()->json(['message' => 'Hanya Admin, Staf, atau Mitra yang dapat memposting listing.'], 403);
        }

        $data = $request->validate([
            'type' => 'required|in:Permintaan,Penawaran',
            'urgency' => 'required|in:Tinggi,Sedang,Rendah',
            'title' => 'required|string|max:190',
            'category' => 'required|string|max:100',
            'qty' => 'required|string|max:100',
            'region' => 'required|string|max:150',
            'notes' => 'nullable|string',
        ]);

        $status = $user->canApproveMarket() ? 'Terbuka' : 'Menunggu Review';
        $item = MarketplaceItem::create([
            'type' => $data['type'],
            'urgency' => $data['urgency'],
            'title' => $data['title'],
            'category' => $data['category'],
            'qty' => $data['qty'],
            'region_name' => $data['region'],
            'owner_name' => "{$user->name} ({$user->roleLabel()})",
            'status' => $status,
            'notes' => ($data['notes'] ?? null) ?: 'Koordinasi dilakukan antar mitra di luar sistem transaksi.',
            'created_by' => $user->id,
        ]);

        AuditLog::record($user, 'HumHub', "Memposting listing pasar digital: {$item->title} ({$status}).");

        return response()->json(['ok' => true, 'id' => $item->id, 'status' => $status], 201);
    }

    public function approveMarketplace(Request $request, MarketplaceItem $item): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if (! $user->canApproveMarket()) {
            return response()->json(['message' => 'Tidak memiliki izin menyetujui listing.'], 403);
        }
        $item->update(['status' => 'Disetujui']);
        AuditLog::record($user, 'HumHub', "Menyetujui listing pasar digital: {$item->title}.");
        return response()->json(['ok' => true]);
    }

    public function matchMarketplace(Request $request, MarketplaceItem $item): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        if ($user->role === 'learner') {
            return response()->json(['message' => 'Tidak memiliki izin memperbarui status listing.'], 403);
        }
        $item->update(['status' => 'Tercocokkan']);
        AuditLog::record($user, 'HumHub', "Menandai listing pasar digital tercocokkan: {$item->title}.");
        return response()->json(['ok' => true]);
    }

    public function storeThread(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate([
            'cluster' => 'required|string',
            'title' => 'required|string|max:190',
            'body' => 'required|string',
        ]);

        $cluster = Cluster::where('name', $data['cluster'])->first() ?? Cluster::firstOrFail();
        $thread = ClusterThread::create([
            'cluster_id' => $cluster->id,
            'author_name' => "{$user->name} ({$user->roleLabel()})",
            'title' => $data['title'],
            'body' => $data['body'],
        ]);

        AuditLog::record($user, 'HumHub', "Membuka topik diskusi klaster: {$thread->title}.");

        return response()->json(['ok' => true, 'id' => $thread->id], 201);
    }

    public function storeReply(Request $request, ClusterThread $thread): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate(['body' => 'required|string']);

        ThreadReply::create([
            'thread_id' => $thread->id,
            'author_name' => "{$user->name} ({$user->roleLabel()})",
            'body' => $data['body'],
        ]);

        AuditLog::record($user, 'HumHub', "Membalas diskusi klaster: {$thread->title}.");

        return response()->json(['ok' => true], 201);
    }

    public function storeFeedback(Request $request): JsonResponse
    {
        $user = SparkApiController::currentUser($request);
        $data = $request->validate([
            'region' => 'required|string|max:150',
            'category' => 'required|string|max:64',
            'note' => 'required|string',
        ]);

        $fb = CommunityFeedback::create([
            'region_name' => $data['region'],
            'category' => $data['category'],
            'status' => 'Diterima',
            'note' => $data['note'],
            'source_label' => 'Laporan Komunitas (Anonim)',
        ]);

        AuditLog::record($user, 'HumHub', "Menerima umpan balik komunitas anonim baru ({$fb->category}).");

        return response()->json(['ok' => true, 'id' => $fb->id], 201);
    }
}
