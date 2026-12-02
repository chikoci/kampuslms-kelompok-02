<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Material;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionAndSeedingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Memastikan halaman detail mahasiswa tidak memicu lazy loading pada relasi courses.lecturer.
     */
    public function test_admin_can_view_enrolled_student_detail_without_lazy_loading(): void
    {
        Model::preventLazyLoading(true);

        $admin = User::factory()->create(['role' => 'admin']);
        $lecturer = User::factory()->lecturer()->create(['name' => 'Dr. Uji Eager Loading']);
        $student = User::factory()->student()->create(['name' => 'Mahasiswa Uji Detail']);

        $course = Course::factory()->create([
            'code' => 'EAGER101',
            'name' => 'Pemrograman Web Lanjut',
            'lecturer_id' => $lecturer->id,
            'status' => 'active',
        ]);
        $course->students()->attach($student->id, ['enrolled_at' => now()]);

        $response = $this->actingAs($admin)->get(route('users.show', $student));

        $response->assertOk()
            ->assertSee('Pemrograman Web Lanjut')
            ->assertSee('Dr. Uji Eager Loading');
    }

    /**
     * Memastikan DatabaseSeeder memenuhi batas minimal spesifikasi dan idempoten saat dijalankan ulang.
     */
    public function test_database_seeder_is_idempotent_and_meets_spec_minimums(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(1, User::where('role', 'admin')->count());
        $this->assertGreaterThanOrEqual(3, User::where('role', 'dosen')->count());
        $this->assertGreaterThanOrEqual(30, User::where('role', 'mahasiswa')->count());
        $this->assertEquals(5, Course::count());
        $this->assertEquals(15, Assignment::count());
        $this->assertGreaterThanOrEqual(100, Submission::count());

        $initialCounts = [
            'users' => User::count(),
            'courses' => Course::count(),
            'materials' => Material::count(),
            'assignments' => Assignment::count(),
            'submissions' => Submission::count(),
            'grades' => Grade::count(),
        ];

        // Simulasikan kata sandi akun demo sudah diganti di produksi
        $admin = User::where('email', 'admin@kampuslms.test')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('RahasiaProduksi2026!')])->save();

        // Jalankan ulang DatabaseSeeder seperti skenario deploy ulang kontainer
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals($initialCounts['users'], User::count());
        $this->assertEquals($initialCounts['courses'], Course::count());
        $this->assertEquals($initialCounts['materials'], Material::count());
        $this->assertEquals($initialCounts['assignments'], Assignment::count());
        $this->assertEquals($initialCounts['submissions'], Submission::count());
        $this->assertEquals($initialCounts['grades'], Grade::count());

        // Kata sandi produksi yang sudah diubah tidak boleh tertimpa kembali menjadi default
        $this->assertTrue(Hash::check('RahasiaProduksi2026!', $admin->fresh()->password));
    }
}
