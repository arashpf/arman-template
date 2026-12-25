<?php
namespace Tests\Feature;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\SettingsSeeder;
class Fix108CommentApprovalTest extends TestCase {
 use RefreshDatabase;
 public function test_comment_waits_for_approval_then_shows_with_reply(): void {
  $this->seed(SettingsSeeder::class);
  $p = Product::create(['title'=>'سنگ شکن BNSA','slug'=>'sang-shekan-bnsa','is_published'=>true]);
  $this->post(route('comments.store',['product','sang-shekan-bnsa']),['name'=>'علی','body'=>'نظر تست'])
    ->assertRedirect()->assertSessionHas('success','نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.');
  $c = Comment::first();
  $this->assertSame('pending',$c->status);
  $this->assertSame($p->site_id,$c->site_id);
  // Not visible on the product page before approval.
  $this->get('/products/sang-shekan-bnsa')->assertOk()->assertDontSee('نظر تست');
  // Customer/builder approves it in the panel, then replies under it.
  $c->update(['status'=>'approved']);
  Comment::create(['site_id'=>$p->site_id,'parent_id'=>$c->id,'commentable_type'=>Product::class,'commentable_id'=>$p->id,'name'=>'میهن','body'=>'پاسخ فروشگاه','status'=>'approved']);
  $this->get('/products/sang-shekan-bnsa')->assertOk()->assertSee('نظر تست')->assertSee('پاسخ فروشگاه');
  // A rejected comment never shows.
  $this->post(route('comments.store',['product','sang-shekan-bnsa']),['name'=>'رضا','body'=>'نظر ردشده']);
  Comment::where('body','نظر ردشده')->update(['status'=>'rejected']);
  $this->get('/products/sang-shekan-bnsa')->assertOk()->assertDontSee('نظر ردشده');
 }
}
