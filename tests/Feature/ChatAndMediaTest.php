<?php

namespace Tests\Feature;

use App\Mail\Websitemail;
use App\Models\Message;
use App\Models\MessageComment;
use App\Support\ImageOptimizer;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\CreatesTravelData;
use Tests\TestCase;

class ChatAndMediaTest extends TestCase
{
    use DatabaseTransactions, CreatesTravelData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Mail::fake();
    }

    public function test_chat_messages_are_polled_and_sent_as_json_on_both_sides()
    {
        $user = $this->makeUser(['name' => 'Rina']);
        $message = Message::forceCreate(['user_id' => $user->id]);
        $admin = $this->makeAdmin(['lihat.message.pengguna', 'buka.message.penggguna']);

        // pengguna mengirim pesan lewat fetch -> JSON, teks di-escape
        $this->actingAs($user, 'web')
            ->postJson(route('user_message_submit'), ['comment' => "Halo <b>admin</b>\nbaris dua"])
            ->assertOk()
            ->assertJsonPath('messages.0.mine', true)
            ->assertJsonPath('messages.0.html', "Halo &lt;b&gt;admin&lt;/b&gt;<br />\nbaris dua");
        $first = MessageComment::where('message_id', $message->id)->latest('id')->firstOrFail();
        Mail::assertQueued(Websitemail::class, fn ($m) => $m->hasTo($admin->email) && str_contains($m->body, route('admin_message_detail', $message->id)));

        // pesan kedua dalam 15 menit tidak mengirim email lagi
        $this->postJson(route('user_message_submit'), ['comment' => 'Tambahan'])->assertOk();
        $this->assertSame(1, collect(Mail::queued(Websitemail::class))->filter(fn ($m) => $m->hasTo($admin->email))->count());

        // admin membuka obrolan (nama pengguna benar walau id pesan != id pengguna) & membalas
        $this->actingAs($admin, 'admin')->get(route('admin_message_detail', $message->id))->assertOk()->assertSee('Obrolan dengan Rina');
        $this->postJson(route('admin_message_submit', $message->id), ['comment' => 'Siap dibantu'])
            ->assertOk()->assertJsonPath('messages.0.mine', true);
        $this->getJson(route('admin_message_poll', [$message->id, 'after' => $first->id]))
            ->assertOk()->assertJsonCount(2, 'messages');

        // polling pengguna hanya mengembalikan pesan setelah id tertentu
        $this->actingAs($user, 'web')->getJson(route('user_message_poll', ['after' => $first->id]))
            ->assertOk()->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.1.mine', false)
            ->assertJsonPath('messages.1.html', 'Siap dibantu');

        // pengguna lain tidak melihat obrolan ini
        $this->actingAs($this->makeUser(), 'web')->getJson(route('user_message_poll'))->assertJsonCount(0, 'messages');

        // admin tanpa izin tidak bisa polling
        $this->actingAs($this->makeAdmin(['lihat.dashboard']), 'admin')->getJson(route('admin_message_poll', $message->id))->assertForbidden();
    }

    public function test_chat_rejects_empty_and_too_long_messages()
    {
        $user = $this->makeUser();
        Message::forceCreate(['user_id' => $user->id]);

        $this->actingAs($user, 'web')->postJson(route('user_message_submit'), ['comment' => ''])->assertStatus(422);
        $this->postJson(route('user_message_submit'), ['comment' => str_repeat('a', 2001)])->assertStatus(422);
    }

    public function test_image_optimizer_resizes_large_jpeg_and_skips_gif()
    {
        $dir = storage_path('framework/testing/img-' . uniqid());
        @mkdir($dir, 0777, true);

        $jpg = $dir . '/big.jpg';
        $im = imagecreatetruecolor(3200, 1600);
        for ($x = 0; $x < 3200; $x += 40) {
            imagefilledrectangle($im, $x, 0, $x + 20, 1600, imagecolorallocate($im, $x % 255, 120, 200));
        }
        imagejpeg($im, $jpg, 100);
        imagedestroy($im);
        $before = filesize($jpg);

        $result = ImageOptimizer::optimize($jpg);
        clearstatcache();
        [$w, $h] = getimagesize($jpg);
        $this->assertTrue($result['changed']);
        $this->assertSame([2000, 1000], [$w, $h]);
        $this->assertLessThan($before, filesize($jpg));

        // dry-run tidak mengubah file
        $copy = $dir . '/copy.jpg';
        $im = imagecreatetruecolor(2600, 1300);
        imagejpeg($im, $copy, 100);
        imagedestroy($im);
        ImageOptimizer::optimize($copy, dryRun: true);
        clearstatcache();
        $this->assertSame(2600, getimagesize($copy)[0]);

        $gif = $dir . '/anim.gif';
        $im = imagecreatetruecolor(2600, 100);
        imagegif($im, $gif);
        imagedestroy($im);
        $this->assertNull(ImageOptimizer::optimize($gif));
        $this->assertNull(ImageOptimizer::optimize($dir . '/missing.jpg'));

        array_map('unlink', glob($dir . '/*'));
        rmdir($dir);
    }

    public function test_images_optimize_command_runs()
    {
        $this->artisan('images:optimize', ['--dir' => 'tidak-ada'])->assertFailed();
    }
}
