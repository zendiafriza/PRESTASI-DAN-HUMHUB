<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthUsersSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'username' => 'admin',
                'email' => 'admin@spark.local',
                'password' => 'SparkAdmin123!',
                'name' => 'Raka Pratama',
                'role' => 'admin',
                'organization' => 'Save the Children Indonesia — Super Admin',
                'initials' => 'RP',
                'allowed_hubs' => ['prestasi', 'humhub'],
                'default_hub' => 'prestasi',
            ],
            [
                'username' => 'prestasi',
                'email' => 'prestasi@spark.local',
                'password' => 'Prestasi123!',
                'name' => 'Dina Lestari',
                'role' => 'prestasi_admin',
                'organization' => 'Pengelola LMS PRESTASI & LSP',
                'initials' => 'DL',
                'allowed_hubs' => ['prestasi'],
                'default_hub' => 'prestasi',
            ],
            [
                'username' => 'humhub',
                'email' => 'humhub@spark.local',
                'password' => 'Humhub123!',
                'name' => 'Arman Wijaya',
                'role' => 'humhub_admin',
                'organization' => 'Koordinator Humanitarian Hub & ER',
                'initials' => 'AW',
                'allowed_hubs' => ['humhub'],
                'default_hub' => 'humhub',
            ],
            [
                'username' => 'staff',
                'email' => 'staff@spark.local',
                'password' => 'Staff123!',
                'name' => 'Nadia Kusuma',
                'role' => 'key_user',
                'organization' => 'Tim Operasi Program & Kemanusiaan SCIDN',
                'initials' => 'NK',
                'allowed_hubs' => ['prestasi', 'humhub'],
                'default_hub' => 'prestasi',
            ],
            [
                'username' => 'mitra',
                'email' => 'mitra@spark.local',
                'password' => 'Mitra123!',
                'name' => 'Budi Santoso',
                'role' => 'partner',
                'organization' => 'Yayasan Sahabat Anak Nusantara (Mitra Pelaksana)',
                'initials' => 'BS',
                'allowed_hubs' => ['prestasi', 'humhub'],
                'default_hub' => 'prestasi',
            ],
            [
                'username' => 'peserta',
                'email' => 'peserta@spark.local',
                'password' => 'Peserta123!',
                'name' => 'Siti Rahma',
                'role' => 'learner',
                'organization' => 'Relawan / Peserta (Akun Anonim)',
                'initials' => 'SR',
                'allowed_hubs' => ['prestasi', 'humhub'],
                'default_hub' => 'prestasi',
            ],
            [
                'username' => 'umum',
                'email' => 'umum@spark.local',
                'password' => 'Umum123!',
                'name' => 'Andi Wijaya',
                'role' => 'public',
                'organization' => 'Pengguna Umum / Publik',
                'initials' => 'AW',
                'allowed_hubs' => ['prestasi', 'humhub'],
                'default_hub' => 'prestasi',
            ],
        ];

        $csg = Course::where('code', 'PRS-CSG-101')->first();
        $eie = Course::where('code', 'PRS-EIE-201')->first();
        $csgMods = $csg ? $csg->modules()->pluck('id')->all() : [];
        $eieMods = $eie ? $eie->modules()->take(2)->pluck('id')->all() : [];

        $now = now();
        $domains = [
            'Safeguarding' => [3, 4],
            'GEDSI' => [2, 3],
            'SDM & Human Capital' => [2, 3],
            'Keuangan' => [2, 3],
            'Rantai Pasok' => [1, 2],
            'Tata Kelola' => [3, 4],
            'Mobilisasi Komunitas' => [3, 4],
            'Komunikasi & Branding' => [2, 3],
            'Advokasi & Kampanye' => [2, 3],
            'Penggalangan Dana' => [1, 2],
        ];

        foreach ($accounts as $acc) {
            $user = User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'username' => $acc['username'],
                    'password' => Hash::make($acc['password']),
                    'role' => $acc['role'],
                    'organization' => $acc['organization'],
                    'initials' => $acc['initials'],
                    'allowed_hubs' => $acc['allowed_hubs'],
                    'default_hub' => $acc['default_hub'],
                ]
            );

            if ($csg) {
                CourseEnrollment::firstOrCreate(
                    ['user_id' => $user->id, 'course_id' => $csg->id],
                    [
                        'completed_module_ids' => $csgMods,
                        'progress' => 100,
                        'quiz_score' => 95,
                        'quiz_passed' => true,
                        'certificate_number' => 'PRS/2027/PRS-CSG-101/00' . (140 + $user->id),
                        'bookmarked' => false,
                    ]
                );
            }
            if ($eie) {
                CourseEnrollment::firstOrCreate(
                    ['user_id' => $user->id, 'course_id' => $eie->id],
                    [
                        'completed_module_ids' => $eieMods,
                        'progress' => 50,
                        'quiz_passed' => false,
                        'bookmarked' => true,
                    ]
                );
            }

            foreach ($domains as $d => [$lvl, $mat]) {
                DB::table('competency_assessments')->updateOrInsert(
                    ['user_id' => $user->id, 'domain' => $d],
                    ['self_level' => $lvl, 'org_maturity' => $mat, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }
    }
}
