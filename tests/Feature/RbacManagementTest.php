<?php

namespace Tests\Feature;

use App\Models\HostLiveSession;
use App\Models\HostShift;
use App\Models\Karyawan;
use App\Models\MasterPlatform;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\KategoriSopSeeder;
use Database\Seeders\RoleAndAdminSeeder;
use Database\Seeders\SopMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndAdminSeeder::class);
    }

    public function test_super_admin_can_access_users_roles_and_permissions(): void
    {
        $superAdmin = User::where('email', 'superadmin@tweely.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('users.index'))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('roles.index'))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('permissions.index'))
            ->assertOk();
    }

    public function test_super_admin_can_create_user_role_and_assign_permissions(): void
    {
        $superAdmin = User::where('email', 'superadmin@tweely.id')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->post(route('roles.store'), ['name' => 'Supervisor'])
            ->assertRedirect(route('roles.index'));

        $role = Role::findByName('Supervisor', 'web');

        $this->put(route('roles.permissions.update', $role), [
            'permissions' => ['dashboard.view', 'users.view'],
        ])->assertRedirect(route('roles.permissions', $role));

        $this->assertTrue($role->hasPermissionTo('users.view'));
        $this->assertFalse($role->hasPermissionTo('roles.manage'));

        $this->post(route('users.store'), [
            'name' => 'Budi Supervisor',
            'email' => 'budi.spv@tweely.id',
            'password' => 'password123',
            'roles' => ['Supervisor'],
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'budi.spv@tweely.id')->firstOrFail();
        $this->assertTrue($created->hasRole('Supervisor'));

        $this->actingAs($created)
            ->get(route('users.index'))
            ->assertOk();

        $this->actingAs($created)
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    public function test_karyawan_user_is_generated_from_karyawan_and_affiliated(): void
    {
        $this->seed(KategoriSopSeeder::class);
        $superAdmin = User::where('email', 'superadmin@tweely.id')->firstOrFail();
        $this->actingAs($superAdmin);

        $this->post(route('users.store'), [
            'name' => 'Tanpa Karyawan',
            'email' => 'tanpa@tweely.id',
            'password' => 'password123',
            'roles' => ['Karyawan'],
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'tanpa@tweely.id']);

        $karyawan = Karyawan::create([
            'nik' => 'TWL-099',
            'nama_lengkap' => 'Siti Host',
            'email' => 'siti.host@tweely.id',
            'kategori_kerja' => 'host_live',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);

        $this->post(route('karyawan.generate-user', $karyawan))
            ->assertSessionHas('success');

        $karyawan->refresh();
        $this->assertNotNull($karyawan->user_id);
        $this->assertTrue($karyawan->user->hasRole('Host Live'));
        $this->assertSame($karyawan->id, $karyawan->user->karyawan->id);

        // Super Admin Login As Host Live -> redirect ke mobile.dashboard & bisa leave kembali
        $this->post(route('users.login-as', $karyawan->user))
            ->assertRedirect(route('mobile.dashboard'));

        $this->assertAuthenticatedAs($karyawan->user);

        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('users.index'));

        $this->assertAuthenticatedAs($superAdmin);
    }

    public function test_host_live_platform_master_and_two_step_checkin_checkout(): void
    {
        $this->seed([KategoriSopSeeder::class, SopMasterSeeder::class]);
        $superAdmin = User::where('email', 'superadmin@tweely.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('platforms.store'), [
                'kode' => 'lazada',
                'nama' => 'Lazada Live',
                'urutan' => 3,
                'is_aktif' => 1,
            ])
            ->assertRedirect(route('platforms.index'));

        $this->assertDatabaseHas('master_platforms', ['kode' => 'lazada', 'nama' => 'Lazada Live']);

        $karyawan = Karyawan::create([
            'nik' => 'TWL-HL-99',
            'nama_lengkap' => 'Nadia Live',
            'kategori_kerja' => 'hl',
            'status_karyawan' => 'Tetap',
            'is_aktif' => true,
        ]);
        $this->actingAs($superAdmin)->post(route('karyawan.generate-user', $karyawan));
        $hostUser = $karyawan->fresh()->user;

        $shift = HostShift::orderBy('shift_ke')->firstOrFail();

        $this->actingAs($hostUser)
            ->get(route('host-shifts.index'))
            ->assertForbidden();

        $this->actingAs($hostUser)
            ->get(route('payroll.index'))
            ->assertForbidden();

        // > 1 jam sebelum Shift 1 (05:00) -> ditolak
        Carbon::setTestNow(now()->setTime(3, 30));
        $this->actingAs($hostUser)
            ->post(route('mobile.presensi.live.checkin'), [
                'platform' => 'lazada',
                'host_shift_id' => $shift->id,
            ])
            ->assertSessionHas('error');

        // > 2 jam setelah Shift 1 selesai (08:00) -> ditolak
        Carbon::setTestNow(now()->setTime(10, 30));
        $this->actingAs($hostUser)
            ->post(route('mobile.presensi.live.checkin'), [
                'platform' => 'lazada',
                'host_shift_id' => $shift->id,
            ])
            ->assertSessionHas('error');

        // Dalam jendela aktif (05:05) -> berhasil
        Carbon::setTestNow(now()->setTime(5, 5));
        $this->actingAs($hostUser)
            ->post(route('mobile.presensi.live.checkin'), [
                'platform' => 'lazada',
                'host_shift_id' => $shift->id,
            ])
            ->assertSessionHas('success');

        $session = HostLiveSession::where('karyawan_id', $karyawan->id)->firstOrFail();
        $this->assertNull($session->jam_checkout);

        Carbon::setTestNow(now()->setTime(8, 5));
        $this->actingAs($hostUser)
            ->post(route('mobile.presensi.live.checkout', $session), [
                'status_selesai' => 'penuh',
                'durasi_menit_aktual' => 180,
                'qty_terjual' => 12,
                'tap_layar' => 26000,
            ])
            ->assertSessionHas('success');

        Carbon::setTestNow();

        $session->refresh();
        $this->assertNotNull($session->jam_checkout);
        $this->assertSame((int) $shift->upah_default, (int) $session->upah_terhitung);
        $this->assertDatabaseHas('host_live_reports', [
            'host_live_session_id' => $session->id,
            'platform' => 'lazada',
            'qty_terjual' => 12,
        ]);
    }

    public function test_role_access_matches_permissions_across_users(): void
    {
        $hrd = User::where('email', 'hrd@tweely.id')->firstOrFail();

        // HRD bisa akses dashboard, payroll, karyawan, roles.index (roles.view), tapi ditolak di roles.manage & permissions.index
        $this->actingAs($hrd)->get(route('dashboard'))->assertOk();
        $this->actingAs($hrd)->get(route('payroll.index'))->assertOk();
        $this->actingAs($hrd)->get(route('roles.index'))->assertOk();
        $this->actingAs($hrd)->get(route('permissions.index'))->assertForbidden();
        $this->actingAs($hrd)->post(route('roles.store'), ['name' => 'BlockedRole'])->assertForbidden();

        // Leader bisa akses operasional & kpi penilaian, tapi ditolak di payroll & master karyawan
        $leader = User::factory()->create();
        $leader->assignRole('Leader');
        $this->actingAs($leader)->get(route('dashboard'))->assertOk();
        $this->actingAs($leader)->get(route('host-live.sesi'))->assertOk();
        $this->actingAs($leader)->get(route('payroll.index'))->assertForbidden();
        $this->actingAs($leader)->get(route('karyawan.index'))->assertForbidden();
    }
}
